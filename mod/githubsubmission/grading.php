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
 * Submissions list for teachers.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->libdir . '/gradelib.php');

use local_githubauth\token_manager;
use mod_githubsubmission\local\submissions;
use mod_githubsubmission\local\ui;

$id = required_param('id', PARAM_INT);

list($course, $cm) = get_course_and_cm_from_cmid($id, 'githubsubmission');
$instance = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);

$PAGE->set_url('/mod/githubsubmission/grading.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$users = get_enrolled_users($context, 'mod/githubsubmission:submit', 0, 'u.*', 'u.lastname, u.firstname', 0, 0, true);
$allsubmissions = submissions::get_all((int)$instance->id);
$userids = array_map('intval', array_keys($users));
$linked = array_flip(token_manager::filter_linked_users($userids));
$gradingenabled = (int)$instance->grade !== 0;

$grades = [];
if ($gradingenabled && $userids) {
    $gradeinfo = grade_get_grades($course->id, 'mod', 'githubsubmission', $instance->id, $userids);
    if (!empty($gradeinfo->items)) {
        $grades = $gradeinfo->items[0]->grades;
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submissions', 'githubsubmission'));

if (!$users) {
    echo $OUTPUT->notification(get_string('noparticipants', 'githubsubmission'), 'info');
    echo $OUTPUT->footer();
    exit;
}

if (array_intersect_key($allsubmissions, $users)) {
    $downloadallurl = new moodle_url('/mod/githubsubmission/download_all.php', ['id' => $cm->id, 'sesskey' => sesskey()]);
    echo html_writer::div(html_writer::link($downloadallurl, get_string('downloadallzip', 'githubsubmission'),
        ['class' => 'btn btn-primary']), 'mb-3');
}

$table = new html_table();
$table->attributes['class'] = 'generaltable githubsubmission-submissions';
$table->head = [
    get_string('fullname'),
    get_string('submissionstatus', 'githubsubmission'),
    get_string('repository', 'githubsubmission'),
    get_string('branch', 'githubsubmission'),
    get_string('commitsha', 'githubsubmission'),
    get_string('lastmodified', 'githubsubmission'),
];
if ($gradingenabled) {
    $table->head[] = get_string('grade', 'githubsubmission');
}
$table->head[] = get_string('actions');

foreach ($users as $user) {
    $userid = (int)$user->id;
    $submission = $allsubmissions[$userid] ?? null;
    $row = [
        $OUTPUT->user_picture($user, ['courseid' => $course->id, 'size' => 24]) . ' ' .
            html_writer::link(new moodle_url('/user/view.php', ['id' => $userid, 'course' => $course->id]),
                s(fullname($user))),
    ];

    $status = ui::status_badges($instance, $submission);
    if ($submission && !isset($linked[$userid])) {
        $status .= ' ' . ui::badge(get_string('githubunlinked', 'githubsubmission'), 'danger');
    }
    $row[] = $status;

    $actions = [];
    if ($submission) {
        $viewerurl = ui::viewer_url($cm->id, $userid);
        $row[] = ui::repository_link($submission, $viewerurl);
        $row[] = ui::branch_link($submission, $viewerurl);
        $row[] = ui::commit_link($submission, $viewerurl);
        $row[] = userdate(submissions::last_submitted($submission), get_string('strftimedatetimeshort', 'langconfig'));
        $actions[] = html_writer::link($viewerurl, get_string('viewsubmission', 'githubsubmission'),
            ['class' => 'btn btn-sm btn-secondary']);
        $actions[] = html_writer::link(new moodle_url('/mod/githubsubmission/download_repo.php',
            ['id' => $cm->id, 'userid' => $userid, 'sesskey' => sesskey()]), get_string('downloadrepo', 'githubsubmission'),
            ['class' => 'btn btn-sm btn-secondary']);
    } else {
        array_push($row, '-', '-', '-', '-');
    }

    if ($gradingenabled) {
        $row[] = isset($grades[$userid]) && $grades[$userid]->grade !== null ? s($grades[$userid]->str_grade) : '-';
        $actions[] = html_writer::link(new moodle_url('/mod/githubsubmission/grade.php',
            ['id' => $cm->id, 'userid' => $userid]), get_string('gradesubmission', 'githubsubmission'),
            ['class' => 'btn btn-sm btn-primary']);
    }

    $row[] = implode(' ', $actions);
    $table->data[] = $row;
}

echo html_writer::table($table);
echo ui::access_note();
echo $OUTPUT->footer();
