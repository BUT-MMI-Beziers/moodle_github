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
     * @param string|null $refreshtoken Refresh token for token renewal (optional)
     * @param int|null $expiresin Token expiry time in seconds (optional)
     * @return bool Success
     */
    public static function save_token($userid, $accesstoken, $githubusername, $tokentype = 'bearer', $scope = '',
            $installationid = null, $refreshtoken = null, $expiresin = null) {
        global $DB;

        $now = time();

        // Calculate expires_at from expires_in if provided
        $expiresat = null;
        if ($expiresin !== null && $expiresin > 0) {
            $expiresat = $now + $expiresin;
        }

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
            if ($refreshtoken !== null) {
                $record->refreshtoken = $refreshtoken;
            }
            $record->expiresat = $expiresat;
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
            $record->refreshtoken = $refreshtoken;
            $record->expiresat = $expiresat;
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
     * Check if a token is expired or about to expire
     *
     * @param object $token Token record from database
     * @param int $buffer Buffer time in seconds to consider token as "about to expire" (default: 5 minutes)
     * @return bool True if expired or expiring soon, false if still valid or never expires
     */
    public static function is_token_expired($token, $buffer = 300) {
        // If no expiry is set, token doesn't expire (classic OAuth tokens)
        if (empty($token->expiresat)) {
            return false;
        }

        // Check if token is expired or will expire within buffer time
        return (time() + $buffer) >= $token->expiresat;
    }

    /**
     * Attempt to refresh a user's token using the refresh token
     *
     * @param int $userid Moodle user ID
     * @return bool True if refresh succeeded, false otherwise
     */
    public static function refresh_token($userid) {
        global $DB;

        $token = self::get_token($userid);

        if (!$token) {
            return false;
        }

        // Cannot refresh without a refresh token
        if (empty($token->refreshtoken)) {
            debugging('Cannot refresh token for user ' . $userid . ': no refresh token available', DEBUG_DEVELOPER);
            return false;
        }

        // Attempt to refresh the token
        $newtoken = github_api::refresh_access_token($token->refreshtoken);

        if (!$newtoken || !isset($newtoken['access_token'])) {
            debugging('Token refresh failed for user ' . $userid, DEBUG_DEVELOPER);
            return false;
        }

        // Update the token in database
        $now = time();
        $token->accesstoken = $newtoken['access_token'];
        $token->lastvalidated = $now;
        $token->timemodified = $now;

        // Update refresh token if a new one was provided
        if (!empty($newtoken['refresh_token'])) {
            $token->refreshtoken = $newtoken['refresh_token'];
        }

        // Update expiry if provided
        if (!empty($newtoken['expires_in'])) {
            $token->expiresat = $now + (int)$newtoken['expires_in'];
        }

        // Update token type and scope if provided
        if (!empty($newtoken['token_type'])) {
            $token->tokentype = $newtoken['token_type'];
        }
        if (isset($newtoken['scope'])) {
            $token->scope = $newtoken['scope'];
        }

        $result = $DB->update_record('local_githubauth_tokens', $token);

        if ($result) {
            debugging('Token successfully refreshed for user ' . $userid, DEBUG_DEVELOPER);
        }

        return $result;
    }

    /**
     * Ensure a user's token is valid and not expired, refreshing if necessary
     *
     * This method should be called before any API request to ensure the token is valid.
     * It handles:
     * - Checking if token exists
     * - Checking if token is expired (and refreshing if possible)
     * - Validating the token with GitHub API (with caching)
     *
     * @param int $userid Moodle user ID
     * @param bool $force Force validation even if recently validated
     * @return bool True if token is valid (or was successfully refreshed), false otherwise
     */
    public static function ensure_valid_token($userid, $force = false) {
        $token = self::get_token($userid);

        if (!$token) {
            return false;
        }

        // Check if token is expired or about to expire
        if (self::is_token_expired($token)) {
            // Try to refresh the token
            if (!self::refresh_token($userid)) {
                // Refresh failed - token is no longer usable
                // Don't delete the token yet - let validate_token handle that
                // after confirming with GitHub API
                debugging('Token appears expired and refresh failed for user ' . $userid, DEBUG_DEVELOPER);
            } else {
                // Token was refreshed - it's now valid
                return true;
            }
        }

        // Validate token with GitHub API (with caching)
        return self::validate_token($userid, $force);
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
            // Token validation failed - try to refresh before deleting
            if (!empty($token->refreshtoken)) {
                debugging('Token validation failed for user ' . $userid . ', attempting refresh', DEBUG_DEVELOPER);
                if (self::refresh_token($userid)) {
                    // Refresh succeeded - token is now valid
                    return true;
                }
            }

            // Token is invalid and couldn't be refreshed - delete it
            debugging('Token is invalid and could not be refreshed for user ' . $userid . ', deleting token', DEBUG_DEVELOPER);
            self::delete_token($userid);
            return false;
        }
    }

    /**
     * Get GitHub API instance for user
     *
     * Automatically ensures the token is valid before returning the API instance.
     * This includes checking expiry, refreshing if needed, and validating with GitHub API.
     * If the token is invalid (e.g., app uninstalled) and cannot be refreshed, it will be deleted.
     *
     * Note: When a teacher views a student's submission, pass the student's userid,
     * not the logged-in user's ID. This ensures the student's token is validated
     * and refreshed as needed.
     *
     * @param int $userid Moodle user ID whose token to use
     * @param bool $validatetoken Whether to validate token before returning (default: true)
     * @return github_api|false API instance or false if not linked or token invalid
     */
    public static function get_api_for_user($userid, $validatetoken = true) {
        // First ensure the token is valid (checks expiry and refreshes if needed)
        if ($validatetoken && !self::ensure_valid_token($userid)) {
            return false;
        }

        // Get the (possibly refreshed) token
        $token = self::get_token($userid);

        if (!$token) {
            return false;
        }

        return new github_api($token->accesstoken);
    }
}
