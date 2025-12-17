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
$installationid = optional_param('installation_id', 0, PARAM_INT);
$setupaction = optional_param('setup_action', '', PARAM_TEXT);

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

// Handle GitHub App installation callback
if ($installationid && $setupaction) {
    // Store installation ID in session for later use
    $SESSION->githubauth_installation_id = $installationid;
    $SESSION->githubauth_setup_action = $setupaction;

    // If we don't have a code yet, redirect to OAuth authorization
    if (empty($code)) {
        // Generate new state for OAuth flow
        $newstate = bin2hex(random_bytes(16));
        $SESSION->githubauth_state = $newstate;

        // Build OAuth authorization URL
        $clientid = get_config('local_githubauth', 'clientid');
        $callbackurl = new moodle_url('/local/githubauth/callback.php');

        $params = [
            'client_id' => $clientid,
            'redirect_uri' => $callbackurl->out(false),
            'state' => $newstate
        ];

        $authurl = github_api::OAUTH_BASE . '/authorize?' . http_build_query($params);
        redirect($authurl);
    }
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
            // Save token with all available data
            $scope = $tokendata['scope'] ?? '';
            $tokentype = $tokendata['token_type'] ?? 'bearer';

            // Retrieve installation ID from session if available
            $installationid = $SESSION->githubauth_installation_id ?? null;

            // Extract refresh token and expiry if provided (GitHub Apps provide these)
            $refreshtoken = $tokendata['refresh_token'] ?? null;
            $expiresin = isset($tokendata['expires_in']) ? (int)$tokendata['expires_in'] : null;

            $success = token_manager::save_token(
                $USER->id,
                $tokendata['access_token'],
                $githubuser->login,
                $tokentype,
                $scope,
                $installationid,
                $refreshtoken,
                $expiresin
            );

            // Clean up session variables
            unset($SESSION->githubauth_installation_id);
            unset($SESSION->githubauth_setup_action);

            if ($success) {
                // Check if we have a return URL stored (from submission page flow)
                $returnurl = $SESSION->githubauth_returnurl ?? null;
                unset($SESSION->githubauth_returnurl);

                if (!empty($returnurl)) {
                    // Redirect back to the original page (e.g., submission form)
                    redirect(new moodle_url($returnurl),
                        get_string('linksuccess', 'local_githubauth'),
                        null,
                        \core\output\notification::NOTIFY_SUCCESS);
                } else {
                    // Default redirect to link page
                    redirect(new moodle_url('/local/githubauth/link.php'),
                        get_string('linksuccess', 'local_githubauth'),
                        null,
                        \core\output\notification::NOTIFY_SUCCESS);
                }
            }
        }
    }

    // Handle error - check for return URL to provide better UX
    $returnurl = $SESSION->githubauth_returnurl ?? null;
    unset($SESSION->githubauth_returnurl);

    if (!empty($returnurl)) {
        redirect(new moodle_url($returnurl),
            get_string('linkerror', 'local_githubauth'),
            null,
            \core\output\notification::NOTIFY_ERROR);
    } else {
        redirect(new moodle_url('/local/githubauth/link.php'),
            get_string('linkerror', 'local_githubauth'),
            null,
            \core\output\notification::NOTIFY_ERROR);
    }
}

redirect(new moodle_url('/'));
