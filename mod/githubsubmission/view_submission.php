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
 * View individual submission
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use local_githubauth\token_manager;

$id = required_param('id', PARAM_INT); // Course module ID
$userid = required_param('userid', PARAM_INT); // User ID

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
    print_error('No submission found');
}

// Page setup
$PAGE->set_url('/mod/githubsubmission/view_submission.php', array('id' => $cm->id, 'userid' => $userid));
$PAGE->set_title(format_string($githubsubmission->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('viewsubmission', 'githubsubmission') . ': ' . fullname($user));

// Submission details
echo html_writer::start_div('submission-details');

echo html_writer::tag('h3', get_string('repositoryinfo', 'githubsubmission'));

$table = new html_table();
$table->attributes['class'] = 'generaltable';

$table->data[] = array(
    get_string('repository', 'githubsubmission'),
    html_writer::link($submission->repositoryurl, $submission->repositoryowner . '/' . $submission->repositoryname,
        array('target' => '_blank'))
);

$table->data[] = array(
    get_string('branch', 'githubsubmission'),
    $submission->branch
);

if ($submission->commitsha) {
    $commiturl = $submission->repositoryurl . '/commit/' . $submission->commitsha;
    $table->data[] = array(
        'Commit SHA',
        html_writer::link($commiturl, substr($submission->commitsha, 0, 7), array('target' => '_blank'))
    );
}

$table->data[] = array(
    get_string('submissiondate', 'githubsubmission'),
    userdate($submission->timesubmitted)
);

echo html_writer::table($table);

// Try to get recent commits if we have access (this will refresh the token if needed)
$api = token_manager::get_api_for_user($userid);
if ($api) {
    $commits = $api->get_commits($submission->repositoryowner, $submission->repositoryname, $submission->branch, 10);

    if ($commits && is_array($commits)) {
        echo html_writer::tag('h3', 'Recent Commits');

        $committable = new html_table();
        $committable->head = array('SHA', 'Message', 'Author', 'Date');
        $committable->attributes['class'] = 'generaltable';

        foreach ($commits as $commit) {
            $commiturl = $submission->repositoryurl . '/commit/' . $commit->sha;
            $committable->data[] = array(
                html_writer::link($commiturl, substr($commit->sha, 0, 7), array('target' => '_blank')),
                s($commit->commit->message),
                s($commit->commit->author->name),
                userdate(strtotime($commit->commit->author->date))
            );
        }

        echo html_writer::table($committable);
    }
} else {
    // Show warning that we can't access the repository via API
    echo $OUTPUT->notification(get_string('error:studentneedsrelink', 'githubsubmission', fullname($user)), 'warning');
}

echo html_writer::end_div();

// Back button
$backurl = new moodle_url('/mod/githubsubmission/grading.php', array('id' => $cm->id));
echo $OUTPUT->single_button($backurl, get_string('back'), 'get');

echo $OUTPUT->footer();
