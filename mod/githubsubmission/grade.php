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
 * Grade a single student.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->libdir . '/gradelib.php');

use mod_githubsubmission\form\grade_form;
use mod_githubsubmission\local\github_links;
use mod_githubsubmission\local\submissions;
use mod_githubsubmission\local\ui;

$id = required_param('id', PARAM_INT);
$userid = required_param('userid', PARAM_INT);

list($course, $cm) = get_course_and_cm_from_cmid($id, 'githubsubmission');
$instance = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);

$student = core_user::get_user($userid, '*', MUST_EXIST);
$gradingurl = new moodle_url('/mod/githubsubmission/grading.php', ['id' => $cm->id]);
if ((int)$instance->grade === 0) {
    redirect($gradingurl, get_string('gradingdisabled', 'githubsubmission'), null, \core\output\notification::NOTIFY_INFO);
}
if (!is_enrolled($context, $student, 'mod/githubsubmission:submit')) {
    throw new moodle_exception('error:notastudent', 'githubsubmission', $gradingurl);
}
$submission = submissions::get((int)$instance->id, $userid);

$PAGE->set_url('/mod/githubsubmission/grade.php', ['id' => $cm->id, 'userid' => $userid]);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->navbar->add(get_string('submissions', 'githubsubmission'), $gradingurl);
$PAGE->navbar->add(fullname($student));

$scaleitems = null;
if ((int)$instance->grade < 0) {
    $scale = $DB->get_record('scale', ['id' => -(int)$instance->grade], '*', MUST_EXIST);
    $scaleitems = make_menu_from_list($scale->scale);
}

$grades = grade_get_grades($course->id, 'mod', 'githubsubmission', $instance->id, $userid);
$gradeinfo = !empty($grades->items) ? ($grades->items[0]->grades[$userid] ?? null) : null;
$current = ($gradeinfo && $gradeinfo->grade !== null) ? (float)$gradeinfo->grade : null;

$mform = new grade_form(null, [
    'cmid' => $cm->id,
    'userid' => $userid,
    'maxgrade' => (int)$instance->grade,
    'scaleitems' => $scaleitems,
]);
if ($scaleitems !== null) {
    $mform->set_data(['grade' => $current === null ? grade_form::NO_GRADE : (int)$current]);
} else {
    $mform->set_data(['grade' => $current === null ? '' : format_float($current, 2, true, true)]);
}

if ($mform->is_cancelled()) {
    redirect($gradingurl);
}
if ($data = $mform->get_data()) {
    githubsubmission_grade_item_update($instance, (object)[
        'userid' => $userid,
        'rawgrade' => $mform->get_rawgrade($data),
        'usermodified' => $USER->id,
        'dategraded' => time(),
        'datesubmitted' => $submission ? submissions::last_submitted($submission) : null,
    ]);
    redirect($gradingurl, get_string('gradesaved', 'githubsubmission'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('gradesubmission', 'githubsubmission') . ': ' . s(fullname($student)));

if ($submission) {
    echo ui::submission_details($instance, $submission);

    $actions = [
        html_writer::link(new moodle_url('/mod/githubsubmission/repository_viewer.php',
            ['id' => $cm->id, 'userid' => $userid]), get_string('viewsubmission', 'githubsubmission'),
            ['class' => 'btn btn-secondary']),
        html_writer::link(new moodle_url('/mod/githubsubmission/download_repo.php',
            ['id' => $cm->id, 'userid' => $userid, 'sesskey' => sesskey()]), get_string('downloadrepo', 'githubsubmission'),
            ['class' => 'btn btn-secondary']),
    ];
    $codespaces = github_links::codespaces($submission->repositoryowner, $submission->repositoryname,
        $submission->branch);
    if ($codespaces) {
        $actions[] = html_writer::link($codespaces, get_string('openincodespaces', 'githubsubmission'),
            ['class' => 'btn btn-secondary', 'target' => '_blank', 'rel' => 'noopener noreferrer']);
    }
    echo html_writer::div(implode(' ', $actions), 'githubsubmission-actions my-3');
} else {
    echo $OUTPUT->notification(get_string('notsubmitted', 'githubsubmission'), 'info');
}

if ($gradeinfo && (!empty($gradeinfo->locked) || !empty($gradeinfo->overridden))) {
    echo $OUTPUT->notification(get_string('gradelockedoroverridden', 'githubsubmission'), 'warning');
}

echo $OUTPUT->heading(get_string('grade', 'githubsubmission'), 4);
$mform->display();

echo $OUTPUT->footer();
