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
 * Download every submitted repository of the activity as a single ZIP.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;
use mod_githubsubmission\local\repository_archiver;
use mod_githubsubmission\local\submissions;

$id = required_param('id', PARAM_INT);

list($course, $cm) = get_course_and_cm_from_cmid($id, 'githubsubmission');
$instance = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);
// Cloning is expensive: do not let a cross-site request trigger it.
require_sesskey();

$returnurl = new moodle_url('/mod/githubsubmission/grading.php', ['id' => $cm->id]);
$archiver = new repository_archiver();
if (!$archiver->is_available()) {
    throw new moodle_exception('error:gitnotavailable', 'githubsubmission', $returnurl);
}

$users = get_enrolled_users($context, 'mod/githubsubmission:submit', 0, 'u.*', 'u.lastname, u.firstname', 0, 0, true);
$submissions = array_intersect_key(submissions::get_all((int)$instance->id), $users);
if (!$submissions) {
    throw new moodle_exception('nosubmissions', 'githubsubmission', $returnurl);
}

\core\session\manager::write_close();
core_php_time_limit::raise(0);
raise_memory_limit(MEMORY_EXTRA);

$activityname = clean_filename(format_string($instance->name, true, ['context' => $context]));
$workdir = make_request_directory();
$rootdir = $workdir . '/' . $activityname;
make_writable_directory($rootdir);

$report = [];
$succeeded = 0;
foreach ($submissions as $userid => $submission) {
    $user = $users[$userid];
    // The user id keeps folder names unique when two students share a name.
    $folder = clean_filename(fullname($user) . '-' . $userid);
    $line = $folder . ' | ' . $submission->repositoryowner . '/' . $submission->repositoryname .
        '@' . $submission->branch . ' | ' . ($submission->commitsha ?: '-') . ' | ';

    $token = token_manager::get_valid_token((int)$userid);
    if (!$token) {
        $report[] = $line . 'FAILED: ' . get_string('githubunlinked', 'githubsubmission');
        continue;
    }
    try {
        $pinned = $archiver->clone_submission($submission, $token->accesstoken, $rootdir . '/' . $folder);
        $report[] = $line . ($pinned ? 'OK' : 'OK (branch head: submitted commit not found)');
        $succeeded++;
    } catch (moodle_exception $e) {
        $reason = $e->module === 'mod_githubsubmission' ? get_string($e->errorcode, 'githubsubmission') : $e->getMessage();
        $report[] = $line . 'FAILED: ' . $reason;
    }
}

if (!$succeeded) {
    throw new moodle_exception('error:clonefailed', 'githubsubmission', $returnurl);
}

file_put_contents($rootdir . '/_summary.txt', implode("\n", $report) . "\n");
$zipfile = $workdir . '/' . $activityname . '.zip';
$archiver->zip_directory($workdir . '/' . $activityname, $zipfile);
send_temp_file($zipfile, $activityname . '-all-submissions.zip');
