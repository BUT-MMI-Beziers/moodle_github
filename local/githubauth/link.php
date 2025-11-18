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
 * GitHub account linking page
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_githubauth\github_api;
use local_githubauth\token_manager;

require_login();

$unlink = optional_param('unlink', 0, PARAM_INT);

$PAGE->set_context(context_user::instance($USER->id));
$PAGE->set_url(new moodle_url('/local/githubauth/link.php'));
$PAGE->set_title(get_string('linkaccount', 'local_githubauth'));
$PAGE->set_heading(get_string('linkaccount', 'local_githubauth'));
$PAGE->set_pagelayout('standard');

// Check if configured
$appslug = get_config('local_githubauth', 'appslug');
$clientid = get_config('local_githubauth', 'clientid');
$clientsecret = get_config('local_githubauth', 'clientsecret');

if (empty($clientid) || empty($clientsecret)) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:noclientid', 'local_githubauth'), 'error');
    echo $OUTPUT->footer();
    die();
}

// Handle unlink
if ($unlink && confirm_sesskey()) {
    token_manager::delete_token($USER->id);
    redirect($PAGE->url, get_string('unlinksuccess', 'local_githubauth'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();

$token = token_manager::get_token($USER->id);

if ($token) {
    // Account is linked
    echo html_writer::tag('p', get_string('accountlinked', 'local_githubauth'));
    echo html_writer::tag('p', get_string('linkedas', 'local_githubauth', $token->githubusername));

    // Unlink button
    $unlinkurl = new moodle_url('/local/githubauth/link.php', [
        'unlink' => 1,
        'sesskey' => sesskey()
    ]);
    echo $OUTPUT->single_button($unlinkurl, get_string('unlinkaccount', 'local_githubauth'), 'post');
} else {
    // Account is not linked
    echo html_writer::tag('p', get_string('accountnotlinked', 'local_githubauth'));
    echo html_writer::tag('p', get_string('linkgithub', 'local_githubauth'));

    // Generate state for CSRF protection
    $state = bin2hex(random_bytes(16));
    $SESSION->githubauth_state = $state;

    // Link button
    $authurl = github_api::get_authorization_url($state);
    echo $OUTPUT->single_button($authurl, get_string('linkaccount', 'local_githubauth'), 'get');
}

echo $OUTPUT->footer();
