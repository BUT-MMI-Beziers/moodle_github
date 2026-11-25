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
 * Repository submission page.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;
use mod_githubsubmission\form\submit_form;
use mod_githubsubmission\local\submission_window;
use mod_githubsubmission\local\submissions;

$id = required_param('id', PARAM_INT);

list($course, $cm) = get_course_and_cm_from_cmid($id, 'githubsubmission');
$instance = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:submit', $context);

$viewurl = new moodle_url('/mod/githubsubmission/view.php', ['id' => $cm->id]);
$PAGE->set_url('/mod/githubsubmission/submit.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Enforced here and not only on the view page: the dates must hold for direct requests too.
if (!submission_window::is_open($instance)) {
    redirect($viewurl, get_string('submissionsclosed', 'githubsubmission'), null, \core\output\notification::NOTIFY_ERROR);
}

$api = token_manager::get_api_for_user((int)$USER->id);
if (!$api) {
    $linkurl = new moodle_url('/local/githubauth/link.php', ['returnurl' => $PAGE->url->out_as_local_url(false)]);
    redirect($linkurl, get_string('githubnotlinked', 'githubsubmission'), null,
        \core\output\notification::NOTIFY_WARNING);
}

$repos = $api->get_user_repositories();
$repositories = [];
foreach ((array)$repos as $repo) {
    if (!empty($repo->full_name)) {
        $repositories[(string)$repo->full_name] = $repo->full_name . ' (' .
            get_string(!empty($repo->private) ? 'private' : 'public', 'githubsubmission') . ')';
    }
}

$submission = submissions::get((int)$instance->id, (int)$USER->id);
$mform = new submit_form(null, [
    'cmid' => $cm->id,
    'api' => $api,
    'repositories' => $repositories,
    'submission' => $submission,
    'installurl' => \local_githubauth\github_api::get_installation_url(),
]);

if ($mform->is_cancelled()) {
    redirect($viewurl);
}
if ($mform->get_data() && ($resolved = $mform->get_resolved())) {
    submissions::save($instance, $cm, $course, (int)$USER->id, $resolved->owner, $resolved->repo,
        $resolved->branch, $resolved->sha);
    redirect($viewurl, get_string('submissionsaved', 'githubsubmission'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submitrepository', 'githubsubmission'));

if ($repos === false) {
    echo $OUTPUT->notification(get_string('error:cannotlistrepositories', 'githubsubmission'), 'error');
} else if (empty($repositories)) {
    $installurl = \local_githubauth\github_api::get_installation_url();
    $helpurl = $installurl !== null ? s($installurl) : (new moodle_url('/local/githubauth/link.php'))->out();
    echo $OUTPUT->notification(get_string('norepositorieshelp', 'githubsubmission', $helpurl), 'warning');
}

if (!empty($instance->duedate) && time() > $instance->duedate) {
    echo $OUTPUT->notification(get_string('latesubmissionwarning', 'githubsubmission'), 'warning');
}

$mform->display();

echo $OUTPUT->footer();
