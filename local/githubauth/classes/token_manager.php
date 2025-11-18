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
     * Get GitHub API instance for user
     *
     * @param int $userid Moodle user ID
     * @return github_api|false API instance or false if not linked
     */
    public static function get_api_for_user($userid) {
        $token = self::get_token($userid);

        if (!$token) {
            return false;
        }

        return new github_api($token->accesstoken);
    }
}
