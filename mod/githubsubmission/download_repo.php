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
 * Download repository as ZIP with .git folder using student's token
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;

$id = required_param('id', PARAM_INT); // Course module ID
$userid = required_param('userid', PARAM_INT); // Student user ID

$cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);
$student = $DB->get_record('user', array('id' => $userid), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);

// Get submission
$submission = $DB->get_record('githubsubmission_subs', array(
    'githubsubmission' => $githubsubmission->id,
    'userid' => $userid
));

if (!$submission) {
    print_error('No submission found for this user');
}

// Ensure student's token is valid (this will refresh it if expired)
if (!token_manager::ensure_valid_token($userid)) {
    print_error(get_string('error:studenttokennotfound', 'githubsubmission'));
}

// Get student's token (now guaranteed to be valid/refreshed)
$tokenrecord = token_manager::get_token($userid);
if (!$tokenrecord) {
    print_error(get_string('error:studenttokennotfound', 'githubsubmission'));
}

// Create temporary directory for cloning
$tempdir = make_temp_directory('githubsubmission');
$repoid = md5($submission->repositoryurl . $userid . time());
$clonedir = $tempdir . '/' . $repoid;
$zipfile = $tempdir . '/' . $repoid . '.zip';

// Ensure clean state
if (file_exists($clonedir)) {
    fulldelete($clonedir);
}
if (file_exists($zipfile)) {
    unlink($zipfile);
}

// Clone URL with authentication token
$cloneurl = 'https://' . $tokenrecord->accesstoken . '@github.com/' .
    $submission->repositoryowner . '/' . $submission->repositoryname . '.git';

// Clone the repository
$gitclone = "git clone --branch " . escapeshellarg($submission->branch) . " " .
    escapeshellarg($cloneurl) . " " . escapeshellarg($clonedir) . " 2>&1";

exec($gitclone, $output, $returncode);

if ($returncode !== 0 || !file_exists($clonedir)) {
    // Cleanup
    if (file_exists($clonedir)) {
        fulldelete($clonedir);
    }
    debugging('Git clone failed: ' . implode("\n", $output), DEBUG_DEVELOPER);
    print_error('Failed to clone repository');
}

// Create ZIP archive with .git folder
$zip = new ZipArchive();
if ($zip->open($zipfile, ZipArchive::CREATE) !== true) {
    fulldelete($clonedir);
    print_error('Failed to create ZIP archive');
}

// Add all files including .git
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($clonedir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($files as $file) {
    $filepath = $file->getPathname();
    $relativepath = substr($filepath, strlen($clonedir) + 1);

    if ($file->isDir()) {
        $zip->addEmptyDir($relativepath);
    } else {
        $zip->addFile($filepath, $relativepath);
    }
}

$zip->close();

// Cleanup cloned repository
fulldelete($clonedir);

// Send ZIP file to browser
if (file_exists($zipfile)) {
    // Build filename with support for [[student]] and [[type]] placeholders
    $studentname = strtolower(str_replace(' ', '_', fullname($student)));
    $activityname = strtolower(str_replace(' ', '_', $githubsubmission->name));

    $filename = $activityname . '-' . $studentname . '-' . $submission->repositoryname . '.zip';

    // Support for [[student]] and [[type]] placeholders (if needed in future configs)
    $filename = str_replace('[[student]]', $studentname, $filename);
    $filename = str_replace('[[type]]', $activityname, $filename);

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
