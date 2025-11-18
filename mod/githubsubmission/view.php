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
 * View githubsubmission instance
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;

$id = optional_param('id', 0, PARAM_INT); // Course module ID

if ($id) {
    $cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);
} else {
    print_error('missingparameter');
}

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:view', $context);

// Mark as viewed
$event = \mod_githubsubmission\event\course_module_viewed::create(array(
    'objectid' => $githubsubmission->id,
    'context' => $context
));
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('githubsubmission', $githubsubmission);
$event->add_record_snapshot('course_modules', $cm);
$event->trigger();

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

// Page setup
$PAGE->set_url('/mod/githubsubmission/view.php', array('id' => $cm->id));
$PAGE->set_title(format_string($githubsubmission->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($githubsubmission->name));

// Display intro
if ($githubsubmission->intro) {
    echo $OUTPUT->box(format_module_intro('githubsubmission', $githubsubmission, $cm->id), 'generalbox', 'intro');
}

// Check if user can submit
$cansubmit = has_capability('mod/githubsubmission:submit', $context);

if ($cansubmit) {
    // Check if GitHub account is linked
    $islinked = token_manager::is_linked($USER->id);

    if (!$islinked) {
        // GitHub account not linked
        echo $OUTPUT->notification(get_string('githubnotlinked', 'githubsubmission'), 'warning');
        $linkurl = new moodle_url('/local/githubauth/link.php');
        echo $OUTPUT->single_button($linkurl, get_string('linkgithubaccount', 'githubsubmission'), 'get');
    } else {
        // Get existing submission
        $submission = $DB->get_record('githubsubmission_subs', array(
            'githubsubmission' => $githubsubmission->id,
            'userid' => $USER->id
        ));

        // Display submission status
        echo html_writer::start_div('submission-status');
        echo html_writer::tag('h3', get_string('submissionstatus', 'githubsubmission'));

        if ($submission) {
            echo html_writer::tag('p', get_string('submitted', 'githubsubmission'));
            echo html_writer::tag('p', get_string('submissiondate', 'githubsubmission') . ': ' . userdate($submission->timesubmitted));
            echo html_writer::tag('p', get_string('repository', 'githubsubmission') . ': ' .
                html_writer::link($submission->repositoryurl, $submission->repositoryurl, array('target' => '_blank')));
            echo html_writer::tag('p', get_string('branch', 'githubsubmission') . ': ' . $submission->branch);

            // Re-submit button
            $submiturl = new moodle_url('/mod/githubsubmission/submit.php', array('id' => $cm->id));
            echo $OUTPUT->single_button($submiturl, get_string('resubmit', 'githubsubmission'), 'get');
        } else {
            echo html_writer::tag('p', get_string('notsubmitted', 'githubsubmission'));

            // Submit button
            $submiturl = new moodle_url('/mod/githubsubmission/submit.php', array('id' => $cm->id));
            echo $OUTPUT->single_button($submiturl, get_string('submitrepository', 'githubsubmission'), 'get');
        }

        echo html_writer::end_div();
    }
}

// Teachers can see grading link
if (has_capability('mod/githubsubmission:grade', $context)) {
    $gradingurl = new moodle_url('/mod/githubsubmission/grading.php', array('id' => $cm->id));
    echo $OUTPUT->single_button($gradingurl, get_string('submissions', 'githubsubmission'), 'get');
}

echo $OUTPUT->footer();
