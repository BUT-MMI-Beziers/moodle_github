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
 * Activity main page.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;
use mod_githubsubmission\local\submission_window;
use mod_githubsubmission\local\submissions;
use mod_githubsubmission\local\ui;

$id = required_param('id', PARAM_INT);

list($course, $cm) = get_course_and_cm_from_cmid($id, 'githubsubmission');
$instance = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:view', $context);

githubsubmission_view($instance, $course, $cm, $context);

$PAGE->set_url('/mod/githubsubmission/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($instance->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();

// Since Moodle 4.0 the activity header already displays the name, description and dates.
if ((int)$CFG->branch < 400) {
    echo $OUTPUT->heading(format_string($instance->name));
    if (trim(strip_tags($instance->intro))) {
        echo $OUTPUT->box(format_module_intro('githubsubmission', $instance, $cm->id), 'generalbox', 'intro');
    }
}

if (has_capability('mod/githubsubmission:submit', $context, null, false)) {
    $status = submission_window::get_status($instance);
    $submission = submissions::get((int)$instance->id, (int)$USER->id);
    $submiturl = new moodle_url('/mod/githubsubmission/submit.php', ['id' => $cm->id]);

    echo $OUTPUT->heading(get_string('submissionstatus', 'githubsubmission'), 3);

    if ($status === submission_window::NOT_YET_OPEN) {
        echo $OUTPUT->notification(get_string('submissionsnotopen', 'githubsubmission',
            userdate($instance->allowsubmissionsfromdate)), 'info');
    } else if ($status === submission_window::CLOSED) {
        echo $OUTPUT->notification(get_string('submissionsclosed', 'githubsubmission'), 'warning');
    } else if (!empty($instance->duedate) && time() > $instance->duedate) {
        echo $OUTPUT->notification(get_string('latesubmissionwarning', 'githubsubmission'), 'warning');
    }

    if ($submission) {
        echo ui::submission_details($instance, $submission);
    } else {
        echo html_writer::tag('p', get_string('notsubmitted', 'githubsubmission'));
    }

    if ($status === submission_window::OPEN) {
        if (!token_manager::is_linked((int)$USER->id)) {
            echo $OUTPUT->notification(get_string('githubnotlinked', 'githubsubmission'), 'warning');
            $linkurl = new moodle_url('/local/githubauth/link.php', ['returnurl' => $submiturl->out_as_local_url(false)]);
            echo ui::primary_button($linkurl, get_string('linkgithubaccount', 'githubsubmission'));
        } else {
            echo ui::primary_button($submiturl,
                get_string($submission ? 'resubmit' : 'submitrepository', 'githubsubmission'));
        }
    }
}

if (has_capability('mod/githubsubmission:grade', $context)) {
    list($esql, $params) = get_enrolled_sql($context, 'mod/githubsubmission:submit', 0, true);
    $participants = $DB->count_records_sql("SELECT COUNT(1) FROM ($esql) e", $params);
    $params['instanceid'] = $instance->id;
    $submitted = $DB->count_records_sql(
        "SELECT COUNT(s.id)
           FROM {githubsubmission_subs} s
           JOIN ($esql) e ON e.id = s.userid
          WHERE s.githubsubmission = :instanceid", $params);

    echo $OUTPUT->heading(get_string('submissionsummary', 'githubsubmission'), 3);

    $table = new html_table();
    $table->attributes['class'] = 'generaltable githubsubmission-summary';
    $table->data = [
        [get_string('numberofparticipants', 'githubsubmission'), $participants],
        [get_string('numberofsubmissions', 'githubsubmission'),
            get_string('numberofsubmittedsubmissions', 'githubsubmission',
                (object)['submitted' => $submitted, 'total' => $participants])],
    ];
    if (!empty($instance->duedate)) {
        $table->data[] = [get_string('duedate', 'githubsubmission'), userdate($instance->duedate)];
    }
    if (!empty($instance->cutoffdate)) {
        $table->data[] = [get_string('cutoffdate', 'githubsubmission'), userdate($instance->cutoffdate)];
    }
    echo html_writer::table($table);

    echo ui::primary_button(new moodle_url('/mod/githubsubmission/grading.php', ['id' => $cm->id]),
        get_string('viewallsubmissions', 'githubsubmission'));
}

echo $OUTPUT->footer();
