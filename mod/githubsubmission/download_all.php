<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Download all submissions as a single ZIP archive
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;

$id = required_param('id', PARAM_INT); // Course module ID

$cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);

// Get all enrolled students with submissions
$enrolledusers = get_enrolled_users($context, 'mod/githubsubmission:submit');
$submissions = array();

foreach ($enrolledusers as $user) {
    $submission = $DB->get_record('githubsubmission_subs', array(
        'githubsubmission' => $githubsubmission->id,
        'userid' => $user->id
    ));
    if ($submission) {
        $submission->user = $user;
        $submissions[] = $submission;
    }
}

if (empty($submissions)) {
    print_error('No submissions to download');
}

// Create temporary directory for all repositories
$tempdir = make_temp_directory('githubsubmission');
$batchid = md5($githubsubmission->id . time());
$batchdir = $tempdir . '/' . $batchid;
$zipfile = $tempdir . '/' . $batchid . '.zip';

// Ensure clean state
if (file_exists($batchdir)) {
    fulldelete($batchdir);
}
if (file_exists($zipfile)) {
    unlink($zipfile);
}

// Create batch directory
mkdir($batchdir, 0777, true);

// Progress tracking
$totalcount = count($submissions);
$successcount = 0;
$failedcount = 0;

// Clone each repository
foreach ($submissions as $submission) {
    $user = $submission->user;

    // Ensure student's token is valid (this will refresh it if expired)
    if (!token_manager::ensure_valid_token($user->id)) {
        debugging("Skipping {$user->id}: no valid GitHub token or refresh failed", DEBUG_DEVELOPER);
        $failedcount++;
        continue;
    }

    // Get student's token (now guaranteed to be valid/refreshed)
    $tokenrecord = token_manager::get_token($user->id);
    if (!$tokenrecord) {
        debugging("Skipping {$user->id}: token not found after validation", DEBUG_DEVELOPER);
        $failedcount++;
        continue;
    }

    // Create student directory with sanitized name
    $studentname = strtolower(str_replace(' ', '_', fullname($user)));
    $activityname = strtolower(str_replace(' ', '_', $githubsubmission->name));
    $studentdir = $batchdir . '/' . $activityname . '-' . $studentname;

    // Clone URL with authentication token
    $cloneurl = 'https://' . $tokenrecord->accesstoken . '@github.com/' .
        $submission->repositoryowner . '/' . $submission->repositoryname . '.git';

    // Clone the repository
    $gitclone = "git clone --branch " . escapeshellarg($submission->branch) . " " .
        escapeshellarg($cloneurl) . " " . escapeshellarg($studentdir) . " 2>&1";

    exec($gitclone, $output, $returncode);

    if ($returncode !== 0 || !file_exists($studentdir)) {
        debugging("Failed to clone repository for {$user->id}: " . implode("\n", $output), DEBUG_DEVELOPER);
        $failedcount++;
        continue;
    }

    // Optionally remove .git directory to save space (uncomment if needed)
    // $gitdir = $studentdir . '/.git';
    // if (file_exists($gitdir)) {
    //     fulldelete($gitdir);
    // }

    $successcount++;
}

if ($successcount === 0) {
    // Cleanup
    if (file_exists($batchdir)) {
        fulldelete($batchdir);
    }
    print_error('Failed to clone any repositories');
}

// Create ZIP archive
$zip = new ZipArchive();
if ($zip->open($zipfile, ZipArchive::CREATE) !== true) {
    fulldelete($batchdir);
    print_error('Failed to create ZIP archive');
}

// Add all files from batch directory
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($batchdir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($files as $file) {
    $filepath = $file->getPathname();
    $relativepath = substr($filepath, strlen($batchdir) + 1);

    if ($file->isDir()) {
        $zip->addEmptyDir($relativepath);
    } else {
        $zip->addFile($filepath, $relativepath);
    }
}

$zip->close();

// Cleanup cloned repositories
fulldelete($batchdir);

// Send ZIP file to browser
if (file_exists($zipfile)) {
    $activityname = strtolower(str_replace(' ', '_', $githubsubmission->name));
    $filename = $activityname . '-all-submissions.zip';

    // Send headers
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($zipfile));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    // Output file
    readfile($zipfile);

    // Cleanup ZIP file
    unlink($zipfile);
    exit;
} else {
    print_error('ZIP file not found');
}
