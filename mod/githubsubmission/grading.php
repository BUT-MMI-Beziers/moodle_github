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
 * Grading page for teachers
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course module ID

$cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:grade', $context);

// Page setup
$PAGE->set_url('/mod/githubsubmission/grading.php', array('id' => $cm->id));
$PAGE->set_title(format_string($githubsubmission->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submissions', 'githubsubmission'));

// Get all enrolled students
$enrolledusers = get_enrolled_users($context, 'mod/githubsubmission:submit');

if (empty($enrolledusers)) {
    echo $OUTPUT->notification(get_string('nosubmissions', 'githubsubmission'), 'info');
} else {
    // Create table
    $table = new html_table();
    $table->head = array(
        get_string('fullname'),
        get_string('repository', 'githubsubmission'),
        get_string('branch', 'githubsubmission'),
        get_string('submissiondate', 'githubsubmission'),
        get_string('actions')
    );
    $table->attributes['class'] = 'generaltable mod-githubsubmission-submissions';

    foreach ($enrolledusers as $user) {
        $submission = $DB->get_record('githubsubmission_subs', array(
            'githubsubmission' => $githubsubmission->id,
            'userid' => $user->id
        ));

        $row = array();
        $row[] = fullname($user);

        if ($submission) {
            $repolink = html_writer::link($submission->repositoryurl, $submission->repositoryowner . '/' . $submission->repositoryname,
                array('target' => '_blank'));
            $row[] = $repolink;
            $row[] = $submission->branch;
            $row[] = userdate($submission->timesubmitted);

            // View button
            $viewurl = new moodle_url('/mod/githubsubmission/view_submission.php', array(
                'id' => $cm->id,
                'userid' => $user->id
            ));
            $row[] = html_writer::link($viewurl, get_string('viewsubmission', 'githubsubmission'), array('class' => 'btn btn-secondary'));
        } else {
            $row[] = '-';
            $row[] = '-';
            $row[] = get_string('notsubmitted', 'githubsubmission');
            $row[] = '-';
        }

        $table->data[] = $row;
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
