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

// Count submissions
$totalsubmissions = 0;
foreach ($enrolledusers as $user) {
    $submission = $DB->get_record('githubsubmission_subs', array(
        'githubsubmission' => $githubsubmission->id,
        'userid' => $user->id
    ));
    if ($submission) {
        $totalsubmissions++;
    }
}

// Add "Download All" button if there are submissions
if ($totalsubmissions > 0) {
    $downloadallurl = new moodle_url('/mod/githubsubmission/download_all.php', array('id' => $cm->id));
    echo html_writer::div(
        html_writer::link($downloadallurl, get_string('downloadallzip', 'githubsubmission'),
            array('class' => 'btn btn-primary mb-3')),
        '',
        array('style' => 'margin-bottom: 15px;')
    );
}

if (empty($enrolledusers)) {
    echo $OUTPUT->notification(get_string('nosubmissions', 'githubsubmission'), 'info');
} else {
    // Create table
    $table = new html_table();
    $table->head = array(
        get_string('fullname'),
        get_string('submissionstatus', 'githubsubmission'),
        get_string('repository', 'githubsubmission'),
        get_string('branch', 'githubsubmission'),
        get_string('submissiondate', 'githubsubmission'),
        get_string('actions')
    );
    $table->attributes['class'] = 'generaltable mod-githubsubmission-submissions';
    $table->colclasses = array('', '', '', '', '', 'actions-column');

    foreach ($enrolledusers as $user) {
        $submission = $DB->get_record('githubsubmission_subs', array(
            'githubsubmission' => $githubsubmission->id,
            'userid' => $user->id
        ));

        $row = array();

        // Student name
        $userurl = new moodle_url('/user/view.php', array('id' => $user->id, 'course' => $course->id));
        $row[] = html_writer::link($userurl, fullname($user));

        if ($submission) {
            // Submission status
            $row[] = html_writer::tag('span', get_string('submissionstatussubmitted', 'githubsubmission'),
                array('class' => 'badge badge-success'));

            // Repository link
            $repolink = html_writer::link($submission->repositoryurl, $submission->repositoryowner . '/' . $submission->repositoryname,
                array('target' => '_blank', 'class' => 'repository-link'));
            $row[] = $repolink;

            // Branch link
            $branchurl = $submission->repositoryurl . '/tree/' . urlencode($submission->branch);
            $branchlink = html_writer::link($branchurl, $submission->branch, array('target' => '_blank'));
            $row[] = $branchlink;

            // Submission date
            $row[] = userdate($submission->timesubmitted);

            // Actions
            $actions = array();

            // View repository button (opens repository viewer)
            $viewrepourl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
                'id' => $cm->id,
                'userid' => $user->id,
                'tab' => 'files'
            ));
            $actions[] = html_writer::link($viewrepourl, get_string('viewsubmission', 'githubsubmission'),
                array('class' => 'btn btn-sm btn-secondary'));

            // Grade button (if grading is enabled)
            if ($githubsubmission->grade > 0) {
                $gradeurl = new moodle_url('/mod/githubsubmission/grade.php', array(
                    'id' => $cm->id,
                    'userid' => $user->id
                ));
                $actions[] = html_writer::link($gradeurl, get_string('gradesubmission', 'githubsubmission'),
                    array('class' => 'btn btn-sm btn-primary'));
            }

            // Download ZIP with .git button
            $downloadurl = new moodle_url('/mod/githubsubmission/download_repo.php', array(
                'id' => $cm->id,
                'userid' => $user->id
            ));
            $actions[] = html_writer::link($downloadurl, get_string('downloadrepowithgit', 'githubsubmission'),
                array('class' => 'btn btn-sm btn-info'));

            $row[] = implode(' ', $actions);
        } else {
            // Not submitted
            $row[] = html_writer::tag('span', get_string('submissionstatusnotsubmitted', 'githubsubmission'),
                array('class' => 'badge badge-warning'));
            $row[] = '-';
            $row[] = '-';
            $row[] = '-';
            $row[] = '-';
        }

        $table->data[] = $row;
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
