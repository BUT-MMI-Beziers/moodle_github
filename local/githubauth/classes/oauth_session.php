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
 * Session storage for the OAuth flow.
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_githubauth;

defined('MOODLE_INTERNAL') || die();

/**
 * Keeps the OAuth "state", return URL and installation id in the Moodle session.
 */
class oauth_session {

    /** @var int Maximum number of automatic restarts of the OAuth flow (loop guard) */
    const MAX_RESTARTS = 2;

    /**
     * Generate and remember a new CSRF state.
     *
     * @return string
     */
    public static function new_state(): string {
        global $SESSION;
        $SESSION->local_githubauth_state = bin2hex(random_bytes(16));
        return $SESSION->local_githubauth_state;
    }

    /**
     * Check a state returned by GitHub and consume it (single use).
     *
     * @param string $state
     * @return bool
     */
    public static function consume_state(string $state): bool {
        global $SESSION;
        $expected = $SESSION->local_githubauth_state ?? '';
        unset($SESSION->local_githubauth_state);
        return $expected !== '' && $state !== '' && hash_equals($expected, $state);
    }

    /**
     * Remember where to send the user once the flow completes.
     *
     * @param string $localurl A local URL validated with PARAM_LOCALURL
     */
    public static function set_return_url(string $localurl): void {
        global $SESSION;
        $SESSION->local_githubauth_returnurl = $localurl;
    }

    /**
     * Get and forget the return URL (defaults to the account page).
     *
     * @return \moodle_url
     */
    public static function pop_return_url(): \moodle_url {
        global $SESSION;
        $url = $SESSION->local_githubauth_returnurl ?? '';
        unset($SESSION->local_githubauth_returnurl);
        $url = clean_param($url, PARAM_LOCALURL);
        return $url !== '' ? new \moodle_url($url) : new \moodle_url('/local/githubauth/link.php');
    }

    /**
     * Remember the GitHub App installation id sent with the installation callback.
     *
     * @param int $installationid
     */
    public static function set_installation_id(int $installationid): void {
        global $SESSION;
        $SESSION->local_githubauth_installationid = $installationid;
    }

    /**
     * Get the remembered installation id.
     *
     * @return int|null
     */
    public static function get_installation_id(): ?int {
        global $SESSION;
        return !empty($SESSION->local_githubauth_installationid) ? (int)$SESSION->local_githubauth_installationid : null;
    }

    /**
     * Register an automatic restart of the flow.
     *
     * @return bool False if the restart limit is reached
     */
    public static function register_restart(): bool {
        global $SESSION;
        $SESSION->local_githubauth_restarts = ($SESSION->local_githubauth_restarts ?? 0) + 1;
        return $SESSION->local_githubauth_restarts <= self::MAX_RESTARTS;
    }

    /**
     * Forget everything about the current flow (except the return URL, popped separately).
     */
    public static function clear(): void {
        global $SESSION;
        unset($SESSION->local_githubauth_state, $SESSION->local_githubauth_installationid,
            $SESSION->local_githubauth_restarts);
    }
}
