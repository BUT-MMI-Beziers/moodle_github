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
 * Repository submission page
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/classes/submit_form.php');

use local_githubauth\token_manager;

$id = required_param('id', PARAM_INT); // Course module ID

$cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:submit', $context);

// Check if GitHub account is linked
if (!token_manager::is_linked($USER->id)) {
    // Redirect to link page with returnurl to come back here after linking
    $returnurl = new moodle_url('/mod/githubsubmission/submit.php', array('id' => $cm->id));
    $linkurl = new moodle_url('/local/githubauth/link.php', array('returnurl' => $returnurl->out_as_local_url()));
    redirect($linkurl,
        get_string('githubnotlinked', 'githubsubmission'),
        null,
        \core\output\notification::NOTIFY_WARNING);
}

// Page setup
$PAGE->set_url('/mod/githubsubmission/submit.php', array('id' => $cm->id));
$PAGE->set_title(format_string($githubsubmission->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Get existing submission
$submission = $DB->get_record('githubsubmission_subs', array(
    'githubsubmission' => $githubsubmission->id,
    'userid' => $USER->id
));

$mform = new mod_githubsubmission_submit_form(null, array(
    'cmid' => $cm->id,
    'submission' => $submission
));

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/mod/githubsubmission/view.php', array('id' => $cm->id)));
} else if ($data = $mform->get_data()) {
    // Process submission
    $now = time();

    // Parse repository URL to get owner and name
    // Expected format: https://github.com/owner/repo
    $repourl = $data->repositoryurl;
    if (preg_match('#github\.com/([^/]+)/([^/]+?)(?:\.git)?$#', $repourl, $matches)) {
        $owner = $matches[1];
        $reponame = $matches[2];

        // Get API and verify repository access
        $api = token_manager::get_api_for_user($USER->id);
        if ($api) {
            $repo = $api->get_repository($owner, $reponame);

            if ($repo) {
                // Get latest commit SHA on the branch
                $commits = $api->get_commits($owner, $reponame, $data->branch, 1);
                $commitsha = !empty($commits) && is_array($commits) ? $commits[0]->sha : null;

                if ($submission) {
                    // Update existing submission
                    $submission->repositoryurl = $repourl;
                    $submission->repositoryowner = $owner;
                    $submission->repositoryname = $reponame;
                    $submission->branch = $data->branch;
                    $submission->commitsha = $commitsha;
                    $submission->timemodified = $now;

                    $DB->update_record('githubsubmission_subs', $submission);
                } else {
                    // Create new submission
                    $submission = new stdClass();
                    $submission->githubsubmission = $githubsubmission->id;
                    $submission->userid = $USER->id;
                    $submission->repositoryurl = $repourl;
                    $submission->repositoryowner = $owner;
                    $submission->repositoryname = $reponame;
                    $submission->branch = $data->branch;
                    $submission->commitsha = $commitsha;
                    $submission->timesubmitted = $now;
                    $submission->timemodified = $now;

                    $DB->insert_record('githubsubmission_subs', $submission);
                }

                redirect(new moodle_url('/mod/githubsubmission/view.php', array('id' => $cm->id)),
                    get_string('submitted', 'githubsubmission'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS);
            } else {
                redirect($PAGE->url,
                    get_string('error:norepoaccess', 'githubsubmission'),
                    null,
                    \core\output\notification::NOTIFY_ERROR);
            }
        }
    } else {
        redirect($PAGE->url,
            get_string('error:invalidrepo', 'githubsubmission'),
            null,
            \core\output\notification::NOTIFY_ERROR);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submitrepository', 'githubsubmission'));

$mform->display();

echo $OUTPUT->footer();
