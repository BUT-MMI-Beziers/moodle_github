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
 * Repository viewer - browse files and git history using student's token
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;
use local_githubauth\github_api;

$id = required_param('id', PARAM_INT); // Course module ID
$userid = required_param('userid', PARAM_INT); // Student user ID
$tab = optional_param('tab', 'files', PARAM_ALPHA); // Current tab (files or git)
$path = optional_param('path', '', PARAM_PATH); // File path for explorer
$ref = optional_param('ref', '', PARAM_TEXT); // Branch/commit ref

$cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);
$student = $DB->get_record('user', array('id' => $userid), '*', MUST_EXIST);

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

// Get student's API instance (this will refresh the token if needed)
$api = token_manager::get_api_for_user($userid);
if (!$api) {
    // Token is invalid or missing - show helpful error page
    $PAGE->set_url('/mod/githubsubmission/repository_viewer.php', array('id' => $cm->id, 'userid' => $userid));
    $PAGE->set_title(format_string($githubsubmission->name));
    $PAGE->set_heading(format_string($course->fullname));
    $PAGE->set_context($context);

    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:studenttokennotfound', 'githubsubmission'), 'error');

    // Show message explaining the student needs to re-link their GitHub account
    echo html_writer::tag('p', get_string('error:studentneedsrelink', 'githubsubmission', fullname($student)));

    // Back button
    $gradingurl = new moodle_url('/mod/githubsubmission/grading.php', array('id' => $cm->id));
    echo $OUTPUT->single_button($gradingurl, get_string('back'), 'get');

    echo $OUTPUT->footer();
    exit;
}

// Use submission branch if ref not specified
if (empty($ref)) {
    $ref = $submission->branch;
}

// Page setup
$PAGE->set_url('/mod/githubsubmission/repository_viewer.php', array(
    'id' => $cm->id,
    'userid' => $userid,
    'tab' => $tab,
    'path' => $path,
    'ref' => $ref
));
$PAGE->set_title(format_string($githubsubmission->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->requires->css('/mod/githubsubmission/styles/repository_viewer.css');

echo $OUTPUT->header();

// Header with student info and repository
echo html_writer::start_div('repository-viewer-header');
echo html_writer::tag('h3', get_string('repositoryviewer', 'githubsubmission'));
echo html_writer::tag('p', get_string('student') . ': ' . fullname($student));
echo html_writer::tag('p', get_string('repository', 'githubsubmission') . ': ' .
    html_writer::link($submission->repositoryurl, $submission->repositoryowner . '/' . $submission->repositoryname,
        array('target' => '_blank')));
echo html_writer::end_div();

// Tabs
$tabsarray = array();
$fileurl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
    'id' => $cm->id,
    'userid' => $userid,
    'tab' => 'files',
    'ref' => $ref
));
$giturl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
    'id' => $cm->id,
    'userid' => $userid,
    'tab' => 'git',
    'ref' => $ref
));

$tabsarray[] = new tabobject('files', $fileurl, get_string('files'));
$tabsarray[] = new tabobject('git', $giturl, get_string('githistory', 'githubsubmission'));

echo $OUTPUT->tabtree($tabsarray, $tab);

// Tab content
echo html_writer::start_div('repository-viewer-content');

if ($tab === 'files') {
    // File explorer tab
    require(__DIR__ . '/repository_viewer_files.php');
} else if ($tab === 'git') {
    // Git history tab
    require(__DIR__ . '/repository_viewer_git.php');
}

echo html_writer::end_div();

// Back button
$gradingurl = new moodle_url('/mod/githubsubmission/grading.php', array('id' => $cm->id));
echo html_writer::div(
    html_writer::link($gradingurl, get_string('back'), array('class' => 'btn btn-secondary')),
    'repository-viewer-footer',
    array('style' => 'margin-top: 20px;')
);

echo $OUTPUT->footer();
