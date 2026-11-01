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
 * Download a submitted repository (full history, checked out at the submitted commit) as a ZIP.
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
$userid = required_param('userid', PARAM_INT);

list($course, $cm) = get_course_and_cm_from_cmid($id, 'githubsubmission');
$instance = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);
// Cloning is expensive: do not let a cross-site request trigger it.
require_sesskey();

$student = core_user::get_user($userid, '*', MUST_EXIST);
$submission = submissions::get_required((int)$instance->id, $userid);
$returnurl = new moodle_url('/mod/githubsubmission/grading.php', ['id' => $cm->id]);

$archiver = new repository_archiver();
if (!$archiver->is_available()) {
    throw new moodle_exception('error:gitnotavailable', 'githubsubmission', $returnurl);
}
$token = token_manager::get_valid_token($userid);
if (!$token) {
    throw new moodle_exception('error:studentneedsrelink', 'githubsubmission', $returnurl, s(fullname($student)));
}

// Cloning can take a while: do not block the teacher's other tabs.
\core\session\manager::write_close();
core_php_time_limit::raise(600);

$name = clean_filename(implode('-', array_filter([
    format_string($instance->name, true, ['context' => $context]),
    fullname($student),
    $submission->repositoryname,
    $submission->commitsha ? substr($submission->commitsha, 0, 7) : null,
])));
$workdir = make_request_directory();
$repodir = $workdir . '/repo/' . $name;
make_writable_directory($workdir . '/repo');

try {
    $archiver->clone_submission($submission, $token->accesstoken, $repodir);
    $archiver->zip_directory($workdir . '/repo', $workdir . '/' . $name . '.zip');
} catch (moodle_exception $e) {
    if ($e->module !== 'mod_githubsubmission') {
        throw $e;
    }
    // Same message, with a link back to the submissions list.
    throw new moodle_exception($e->errorcode, 'githubsubmission', $returnurl);
}

send_temp_file($workdir . '/' . $name . '.zip', $name . '.zip');
