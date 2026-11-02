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
 * Repository viewer (files and history of a submission).
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;
use mod_githubsubmission\local\repository_browser;
use mod_githubsubmission\local\submissions;
use mod_githubsubmission\local\ui;

$id = required_param('id', PARAM_INT);
$userid = required_param('userid', PARAM_INT);
$tab = optional_param('tab', 'files', PARAM_ALPHA);
$path = repository_browser::normalise_path(optional_param('path', '', PARAM_RAW_TRIMMED));
$ref = optional_param('ref', '', PARAM_RAW_TRIMMED);

list($course, $cm) = get_course_and_cm_from_cmid($id, 'githubsubmission');
$instance = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);

$student = core_user::get_user($userid, '*', MUST_EXIST);
$submission = submissions::get_required((int)$instance->id, $userid);
$tab = in_array($tab, ['files', 'history'], true) ? $tab : ($tab === 'git' ? 'history' : 'files');

$baseurl = new moodle_url('/mod/githubsubmission/repository_viewer.php', ['id' => $cm->id, 'userid' => $userid]);
$gradingurl = new moodle_url('/mod/githubsubmission/grading.php', ['id' => $cm->id]);

$PAGE->set_url(new moodle_url($baseurl, ['tab' => $tab, 'path' => $path, 'ref' => $ref]));
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->navbar->add(get_string('submissions', 'githubsubmission'), $gradingurl);
$PAGE->navbar->add(fullname($student));

$api = token_manager::get_api_for_user($userid);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('repositoryviewer', 'githubsubmission') . ': ' . s(fullname($student)));

if (!$api) {
    echo $OUTPUT->notification(get_string('error:studentneedsrelink', 'githubsubmission', s(fullname($student))), 'error');
    echo $OUTPUT->single_button($gradingurl, get_string('back'), 'get');
    echo $OUTPUT->footer();
    exit;
}

$browser = new repository_browser($api, $submission, $baseurl, $ref);
$accesserror = $browser->check_access();
if ($accesserror === 'error:clone:tokenrejected') {
    // The validation cache said the token was fine: re-check now (refreshes or discards it) and retry once.
    $token = token_manager::get_valid_token($userid, true);
    if ($token) {
        $browser = new repository_browser(new \local_githubauth\github_api($token->accesstoken), $submission, $baseurl, $ref);
        $accesserror = $browser->check_access();
    }
}

echo html_writer::div(ui::submission_details($instance, $submission, $baseurl), 'githubsubmission-viewer-header');

if ($accesserror !== null) {
    $message = $accesserror === 'error:clone:tokenrejected'
        ? get_string('error:studentneedsrelink', 'githubsubmission', s(fullname($student)))
        : get_string($accesserror, 'githubsubmission');
    echo $OUTPUT->notification($message, 'error');
    echo ui::access_note();
    echo $OUTPUT->single_button($gradingurl, get_string('back'), 'get');
    echo $OUTPUT->footer();
    exit;
}

if ($browser->is_private()) {
    echo html_writer::div(ui::badge(get_string('private', 'githubsubmission'), 'info') . ' ' . ui::access_note(),
        'githubsubmission-private');
}

echo $browser->render_ref_selector($tab);

echo $OUTPUT->tabtree([
    new tabobject('files', $browser->url(['tab' => 'files']), get_string('files')),
    new tabobject('history', $browser->url(['tab' => 'history']), get_string('githistory', 'githubsubmission')),
], $tab);

echo html_writer::div($tab === 'history' ? $browser->render_history() : $browser->render_files($path),
    'githubsubmission-viewer-content');

echo html_writer::div($OUTPUT->single_button($gradingurl, get_string('back'), 'get'), 'mt-3');

echo $OUTPUT->footer();
