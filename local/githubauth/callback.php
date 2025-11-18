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
 * OAuth callback handler
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_githubauth\github_api;
use local_githubauth\token_manager;

require_login();

$code = optional_param('code', '', PARAM_TEXT);
$state = optional_param('state', '', PARAM_TEXT);
$error = optional_param('error', '', PARAM_TEXT);

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/githubauth/callback.php'));
$PAGE->set_title(get_string('linkaccount', 'local_githubauth'));

// Verify state to prevent CSRF
if (!empty($state)) {
    $sessionstate = $SESSION->githubauth_state ?? '';
    if ($state !== $sessionstate) {
        print_error('error:oauth', 'local_githubauth');
    }
    unset($SESSION->githubauth_state);
}

if ($error) {
    redirect(new moodle_url('/local/githubauth/link.php'),
        get_string('linkerror', 'local_githubauth'),
        null,
        \core\output\notification::NOTIFY_ERROR);
}

if ($code) {
    // Exchange code for access token
    $tokendata = github_api::exchange_code_for_token($code);

    if ($tokendata && isset($tokendata['access_token'])) {
        // Get user information from GitHub
        $api = new github_api($tokendata['access_token']);
        $githubuser = $api->get_user();

        if ($githubuser && isset($githubuser->login)) {
            // Save token
            $scope = $tokendata['scope'] ?? '';
            $tokentype = $tokendata['token_type'] ?? 'bearer';

            $success = token_manager::save_token(
                $USER->id,
                $tokendata['access_token'],
                $githubuser->login,
                $tokentype,
                $scope
            );

            if ($success) {
                redirect(new moodle_url('/local/githubauth/link.php'),
                    get_string('linksuccess', 'local_githubauth'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS);
            }
        }
    }

    redirect(new moodle_url('/local/githubauth/link.php'),
        get_string('linkerror', 'local_githubauth'),
        null,
        \core\output\notification::NOTIFY_ERROR);
}

redirect(new moodle_url('/'));
