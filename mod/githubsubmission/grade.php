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
 * Grading interface for a single student
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->libdir . '/gradelib.php');

$id = required_param('id', PARAM_INT); // Course module ID
$userid = required_param('userid', PARAM_INT); // User ID to grade

$cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);
$user = $DB->get_record('user', array('id' => $userid), '*', MUST_EXIST);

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

// Handle form submission
if ($data = data_submitted()) {
    require_sesskey();

    if (isset($data->grade)) {
        $grade = new stdClass();
        $grade->userid = $userid;
        $grade->rawgrade = $data->grade;

        githubsubmission_grade_item_update($githubsubmission, $grade);

        redirect(
            new moodle_url('/mod/githubsubmission/grading.php', array('id' => $cm->id)),
            get_string('gradesaved', 'grades'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

// Page setup
$PAGE->set_url('/mod/githubsubmission/grade.php', array('id' => $cm->id, 'userid' => $userid));
$PAGE->set_title(format_string($githubsubmission->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('gradesubmission', 'githubsubmission') . ': ' . fullname($user));

// Display submission info
echo html_writer::start_div('submission-info');
echo html_writer::tag('h4', get_string('submissionstatus', 'githubsubmission'));

$table = new html_table();
$table->attributes['class'] = 'generaltable submission-details';
$table->data = array();

$row = array();
$row[] = get_string('repository', 'githubsubmission');
$repolink = html_writer::link($submission->repositoryurl, $submission->repositoryowner . '/' . $submission->repositoryname,
    array('target' => '_blank'));
$row[] = $repolink;
$table->data[] = $row;

$row = array();
$row[] = get_string('branch', 'githubsubmission');
$branchurl = $submission->repositoryurl . '/tree/' . urlencode($submission->branch);
$branchlink = html_writer::link($branchurl, $submission->branch, array('target' => '_blank'));
$row[] = $branchlink;
$table->data[] = $row;

$row = array();
$row[] = get_string('submissiondate', 'githubsubmission');
$row[] = userdate($submission->timesubmitted);
$table->data[] = $row;

if ($submission->commitsha) {
    $row = array();
    $row[] = get_string('commitsha', 'githubsubmission');
    $commiturl = $submission->repositoryurl . '/commit/' . $submission->commitsha;
    $commitlink = html_writer::link($commiturl, substr($submission->commitsha, 0, 8), array('target' => '_blank'));
    $row[] = $commitlink;
    $table->data[] = $row;
}

echo html_writer::table($table);
echo html_writer::end_div();

// Quick actions
echo html_writer::start_div('quick-actions', array('style' => 'margin: 20px 0;'));
$downloadurl = $submission->repositoryurl . '/archive/refs/heads/' . urlencode($submission->branch) . '.zip';
echo html_writer::link($downloadurl, get_string('downloadrepo', 'githubsubmission'),
    array('class' => 'btn btn-info', 'target' => '_blank'));

$codespacesurl = 'https://github.com/codespaces/new?hide_repo_select=true&ref=' .
    urlencode($submission->branch) . '&repo=' . $submission->repositoryowner . '/' . $submission->repositoryname;
echo ' ';
echo html_writer::link($codespacesurl, get_string('openincodespaces', 'githubsubmission'),
    array('class' => 'btn btn-success', 'target' => '_blank'));
echo html_writer::end_div();

// Grading form
if ($githubsubmission->grade > 0) {
    echo html_writer::tag('h4', get_string('grade', 'githubsubmission'));

    // Get current grade
    $gradeitem = grade_item::fetch(array(
        'itemtype' => 'mod',
        'itemmodule' => 'githubsubmission',
        'iteminstance' => $githubsubmission->id,
        'courseid' => $course->id
    ));

    $currentgrade = '';
    if ($gradeitem) {
        $grades = grade_get_grades($course->id, 'mod', 'githubsubmission', $githubsubmission->id, $userid);
        if (!empty($grades->items[0]->grades[$userid]->grade)) {
            $currentgrade = $grades->items[0]->grades[$userid]->grade;
        }
    }

    echo html_writer::start_tag('form', array(
        'method' => 'post',
        'action' => $PAGE->url->out()
    ));
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()));

    echo html_writer::start_div('form-group');
    echo html_writer::tag('label', get_string('gradeoutof', 'githubsubmission', $githubsubmission->grade));
    echo html_writer::empty_tag('input', array(
        'type' => 'number',
        'name' => 'grade',
        'min' => 0,
        'max' => $githubsubmission->grade,
        'step' => '0.01',
        'value' => $currentgrade,
        'class' => 'form-control',
        'style' => 'max-width: 200px;'
    ));
    echo html_writer::end_div();

    echo html_writer::start_div('form-group');
    echo html_writer::tag('button', get_string('savechanges'), array(
        'type' => 'submit',
        'class' => 'btn btn-primary'
    ));
    echo ' ';
    $cancelurl = new moodle_url('/mod/githubsubmission/grading.php', array('id' => $cm->id));
    echo html_writer::link($cancelurl, get_string('cancel'), array('class' => 'btn btn-secondary'));
    echo html_writer::end_div();

    echo html_writer::end_tag('form');
}

echo $OUTPUT->footer();
