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
 * Token manager class
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_githubauth;

defined('MOODLE_INTERNAL') || die();

/**
 * Token manager class
 */
class token_manager {

    /**
     * Save or update user token
     *
     * @param int $userid Moodle user ID
     * @param string $accesstoken GitHub access token
     * @param string $githubusername GitHub username
     * @param string $tokentype Token type (default: bearer)
     * @param string $scope Token scope
     * @param int|null $installationid GitHub App installation ID (optional)
     * @return bool Success
     */
    public static function save_token($userid, $accesstoken, $githubusername, $tokentype = 'bearer', $scope = '', $installationid = null) {
        global $DB;

        $now = time();

        $record = $DB->get_record('local_githubauth_tokens', ['userid' => $userid]);

        if ($record) {
            // Update existing token
            $record->accesstoken = $accesstoken;
            $record->githubusername = $githubusername;
            $record->tokentype = $tokentype;
            $record->scope = $scope;
            if ($installationid !== null) {
                $record->installationid = $installationid;
            }
            $record->lastvalidated = $now; // Mark as validated since we just obtained it
            $record->timemodified = $now;

            return $DB->update_record('local_githubauth_tokens', $record);
        } else {
            // Create new token record
            $record = new \stdClass();
            $record->userid = $userid;
            $record->accesstoken = $accesstoken;
            $record->githubusername = $githubusername;
            $record->tokentype = $tokentype;
            $record->scope = $scope;
            $record->installationid = $installationid;
            $record->lastvalidated = $now; // Mark as validated since we just obtained it
            $record->timecreated = $now;
            $record->timemodified = $now;

            return $DB->insert_record('local_githubauth_tokens', $record) !== false;
        }
    }

    /**
     * Get user token
     *
     * @param int $userid Moodle user ID
     * @return object|false Token record or false if not found
     */
    public static function get_token($userid) {
        global $DB;

        return $DB->get_record('local_githubauth_tokens', ['userid' => $userid]);
    }

    /**
     * Delete user token
     *
     * @param int $userid Moodle user ID
     * @return bool Success
     */
    public static function delete_token($userid) {
        global $DB;

        return $DB->delete_records('local_githubauth_tokens', ['userid' => $userid]);
    }

    /**
     * Check if user has linked GitHub account
     *
     * @param int $userid Moodle user ID
     * @return bool True if linked
     */
    public static function is_linked($userid) {
        global $DB;

        return $DB->record_exists('local_githubauth_tokens', ['userid' => $userid]);
    }

    /**
     * Validate user's GitHub token
     *
     * Checks if the token is still valid by making a test request to GitHub API.
     * Uses caching to avoid excessive API calls (validates max once per hour by default).
     *
     * @param int $userid Moodle user ID
     * @param bool $force Force validation even if recently validated
     * @param int $cachetime Cache duration in seconds (default: 3600 = 1 hour)
     * @return bool True if valid, false if invalid or not found
     */
    public static function validate_token($userid, $force = false, $cachetime = 3600) {
        global $DB;

        $token = self::get_token($userid);

        if (!$token) {
            return false;
        }

        // Check if we recently validated (unless forced)
        if (!$force && !empty($token->lastvalidated)) {
            $timelapsed = time() - $token->lastvalidated;
            if ($timelapsed < $cachetime) {
                // Token was validated recently, assume still valid
                return true;
            }
        }

        // Perform actual validation with GitHub API
        $api = new github_api($token->accesstoken);
        $isvalid = $api->is_token_valid();

        if ($isvalid) {
            // Update last validated timestamp
            $token->lastvalidated = time();
            $token->timemodified = time();
            $DB->update_record('local_githubauth_tokens', $token);
            return true;
        } else {
            // Token is invalid - delete it
            self::delete_token($userid);
            return false;
        }
    }

    /**
     * Get GitHub API instance for user
     *
     * Automatically validates the token before returning the API instance.
     * If the token is invalid (e.g., app uninstalled), it will be deleted.
     *
     * @param int $userid Moodle user ID
     * @param bool $validatetoken Whether to validate token before returning (default: true)
     * @return github_api|false API instance or false if not linked or token invalid
     */
    public static function get_api_for_user($userid, $validatetoken = true) {
        $token = self::get_token($userid);

        if (!$token) {
            return false;
        }

        // Validate token if requested (with 1-hour cache)
        if ($validatetoken && !self::validate_token($userid)) {
            return false;
        }

        return new github_api($token->accesstoken);
    }
}
