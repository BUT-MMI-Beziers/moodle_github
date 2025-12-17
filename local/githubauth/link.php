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
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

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

// Store return URL in session if provided
if (!empty($returnurl)) {
    $SESSION->githubauth_returnurl = $returnurl;
}

// If user is not linked and a return URL was provided, redirect directly to OAuth
// This provides a better UX when coming from submission pages
$token = token_manager::get_token($USER->id);
if (!$token && !empty($SESSION->githubauth_returnurl)) {
    // Generate state for CSRF protection
    $state = bin2hex(random_bytes(16));
    $SESSION->githubauth_state = $state;

    // Redirect directly to GitHub OAuth
    $authurl = github_api::get_authorization_url($state);
    redirect($authurl);
}

echo $OUTPUT->header();

if ($token) {
    // Account is linked - check if token is still valid
    $api = token_manager::get_api_for_user($USER->id);

    // Verify token is still valid (app not uninstalled)
    if ($api && !$api->is_token_valid()) {
        // Token is invalid - app was likely uninstalled
        token_manager::delete_token($USER->id);
        redirect($PAGE->url, get_string('appuninstalled', 'local_githubauth'), null, \core\output\notification::NOTIFY_WARNING);
    }

    // Get GitHub user information
    $githubuser = $api ? $api->get_user() : null;

    if ($githubuser) {
        // Display GitHub profile card
        echo html_writer::start_div('card mb-3');
        echo html_writer::start_div('card-body');

        // Profile header with avatar
        echo html_writer::start_div('d-flex align-items-center mb-3');
        if (!empty($githubuser->avatar_url)) {
            echo html_writer::img($githubuser->avatar_url, $githubuser->login, [
                'class' => 'rounded-circle mr-3',
                'width' => '80',
                'height' => '80'
            ]);
        }

        echo html_writer::start_div('flex-grow-1');
        echo html_writer::tag('h4', $githubuser->name ?? $githubuser->login, ['class' => 'mb-1']);
        echo html_writer::tag('p', '@' . $githubuser->login, ['class' => 'text-muted mb-1']);
        if (!empty($githubuser->bio)) {
            echo html_writer::tag('p', s($githubuser->bio), ['class' => 'mb-0']);
        }
        echo html_writer::end_div(); // flex-grow-1
        echo html_writer::end_div(); // d-flex

        // Additional info
        $infoitems = [];
        if (!empty($githubuser->location)) {
            $infoitems[] = html_writer::tag('span',
                html_writer::tag('i', '', ['class' => 'fa fa-map-marker']) . ' ' . s($githubuser->location),
                ['class' => 'mr-3']
            );
        }
        if (!empty($githubuser->company)) {
            $infoitems[] = html_writer::tag('span',
                html_writer::tag('i', '', ['class' => 'fa fa-building']) . ' ' . s($githubuser->company),
                ['class' => 'mr-3']
            );
        }
        if (!empty($githubuser->public_repos)) {
            $infoitems[] = html_writer::tag('span',
                html_writer::tag('i', '', ['class' => 'fa fa-code']) . ' ' .
                get_string('publicrepos', 'local_githubauth', $githubuser->public_repos),
                ['class' => 'mr-3']
            );
        }

        if (!empty($infoitems)) {
            echo html_writer::tag('div', implode(' ', $infoitems), ['class' => 'text-muted mb-3']);
        }

        // Action buttons
        echo html_writer::start_div('mt-3');

        // View profile on GitHub button
        if (!empty($githubuser->html_url)) {
            echo html_writer::link(
                $githubuser->html_url,
                get_string('viewongithub', 'local_githubauth'),
                [
                    'class' => 'btn btn-secondary mr-2',
                    'target' => '_blank',
                    'rel' => 'noopener noreferrer'
                ]
            );
        }

        // Configure app on GitHub button
        $installationsurl = 'https://github.com/settings/installations';
        if (!empty($token->installationid)) {
            $installationsurl .= '/' . $token->installationid;
        }
        echo html_writer::link(
            $installationsurl,
            get_string('configureapp', 'local_githubauth'),
            [
                'class' => 'btn btn-primary',
                'target' => '_blank',
                'rel' => 'noopener noreferrer'
            ]
        );

        echo html_writer::end_div(); // mt-3

        echo html_writer::end_div(); // card-body
        echo html_writer::end_div(); // card

        // Success message
        echo $OUTPUT->notification(get_string('accountlinked', 'local_githubauth'), 'success');
    } else {
        // Fallback if API call fails
        echo html_writer::tag('p', get_string('accountlinked', 'local_githubauth'));
        echo html_writer::tag('p', get_string('linkedas', 'local_githubauth', $token->githubusername));

        // Configure app button as fallback
        $installationsurl = 'https://github.com/settings/installations';
        if (!empty($token->installationid)) {
            $installationsurl .= '/' . $token->installationid;
        }
        echo html_writer::link(
            $installationsurl,
            get_string('configureapp', 'local_githubauth'),
            [
                'class' => 'btn btn-primary',
                'target' => '_blank',
                'rel' => 'noopener noreferrer'
            ]
        );
    }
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
