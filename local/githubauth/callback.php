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
 * OAuth / GitHub App installation callback.
 *
 * Security model: an authorization code is only exchanged when it comes back with the
 * single-use state stored in this user's session. Anything else (GitHub App installation
 * callbacks that do not carry our state, forged links...) restarts a regular OAuth
 * authorisation with a fresh state, so a victim can never end up linked to an attacker's
 * GitHub account (login CSRF).
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_githubauth\github_api;
use local_githubauth\oauth_session;
use local_githubauth\token_manager;

require_login(null, false);
if (isguestuser()) {
    throw new \moodle_exception('noguest');
}
require_capability('local/githubauth:link', context_system::instance());

$code = optional_param('code', '', PARAM_ALPHANUMEXT);
$state = optional_param('state', '', PARAM_ALPHANUMEXT);
$error = optional_param('error', '', PARAM_ALPHANUMEXT);
$installationid = optional_param('installation_id', 0, PARAM_INT);

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/githubauth/callback.php'));

if (!github_api::is_configured()) {
    throw new \moodle_exception('error:noclientid', 'local_githubauth');
}

// Failures always land on the account page: it shows the error and never restarts the flow on
// its own, so a persistent failure (cancelled authorisation, wrong secret...) cannot loop through
// the activity page. The return URL is kept for the next attempt.
$accounturl = new moodle_url('/local/githubauth/link.php');

if ($error !== '') {
    oauth_session::clear();
    redirect($accounturl, get_string('linkerror', 'local_githubauth'), null, \core\output\notification::NOTIFY_ERROR);
}

if ($installationid > 0) {
    // Not trusted as is (this request may be forged): checked against the user's installations below.
    oauth_session::set_installation_id($installationid);
}

if ($code !== '' && oauth_session::consume_state($state)) {
    $success = false;
    $tokendata = github_api::exchange_code_for_token($code);
    if ($tokendata) {
        $api = new github_api($tokendata['access_token']);
        $githubuser = $api->get_user();
        if ($githubuser && !empty($githubuser->login)) {
            $installationid = oauth_session::get_installation_id();
            if ($installationid && !$api->has_installation($installationid)) {
                $installationid = null;
            }
            try {
                $success = token_manager::save_token(
                    (int)$USER->id,
                    $tokendata['access_token'],
                    $githubuser->login,
                    $tokendata['token_type'] ?? 'bearer',
                    $tokendata['scope'] ?? '',
                    $installationid,
                    $tokendata['refresh_token'] ?? null,
                    isset($tokendata['expires_in']) ? (int)$tokendata['expires_in'] : null
                );
            } catch (\moodle_exception $e) {
                debugging('Could not store GitHub token: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    oauth_session::clear();
    if ($success) {
        $installurl = github_api::get_installation_url();
        if ($installurl !== null && $api->get_installations() === []) {
            // Linked, but the GitHub App is installed nowhere: the token cannot reach any private
            // repository yet. Send the user to the installation page; the return URL is kept for the
            // installation callback (and the token already works once the app is installed).
            redirect($installurl);
        }
        redirect(oauth_session::pop_return_url(), get_string('linksuccess', 'local_githubauth'), null,
            \core\output\notification::NOTIFY_SUCCESS);
    }
    redirect($accounturl, get_string('linkerror', 'local_githubauth'), null, \core\output\notification::NOTIFY_ERROR);
}

if ($code !== '' || $installationid > 0) {
    if (!oauth_session::register_restart()) {
        oauth_session::clear();
        redirect($accounturl, get_string('error:oauth', 'local_githubauth'), null, \core\output\notification::NOTIFY_ERROR);
    }
    redirect(github_api::get_oauth_authorize_url(oauth_session::new_state()));
}

redirect($accounturl);
