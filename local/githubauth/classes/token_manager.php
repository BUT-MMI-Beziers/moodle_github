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
 * Token manager.
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_githubauth;

defined('MOODLE_INTERNAL') || die();

/**
 * Stores, refreshes and validates GitHub tokens.
 *
 * Access and refresh tokens are encrypted at rest with the site key (\core\encryption).
 * Records returned by this class always contain decrypted values.
 */
class token_manager {

    /** @var string Token table */
    const TABLE = 'local_githubauth_tokens';

    /** @var int Seconds before expiry at which a token is considered expired */
    const EXPIRY_BUFFER = 300;

    /** @var int Seconds during which a successful validation is trusted */
    const VALIDATION_CACHE = 3600;

    /** @var int Seconds to wait for the per-user refresh lock */
    const LOCK_TIMEOUT = 15;

    /** @var int The user now has a fresh token */
    const REFRESH_OK = 1;

    /** @var int The token cannot be refreshed (no refresh token, or GitHub rejected it) */
    const REFRESH_REJECTED = 0;

    /** @var int Transient failure (network, GitHub outage, lock busy): keep the token */
    const REFRESH_FAILED = -1;

    /** @var string Prefix of values encrypted with OpenSSL by older Moodle versions (core constant since removed) */
    const LEGACY_OPENSSL_METHOD = 'openssl-aes-256-ctr';

    /**
     * Save or update a user's token.
     *
     * @param int $userid Moodle user ID
     * @param string $accesstoken GitHub access token
     * @param string $githubusername GitHub login
     * @param string $tokentype Token type
     * @param string $scope Granted scopes
     * @param int|null $installationid GitHub App installation ID
     * @param string|null $refreshtoken Refresh token (expiring GitHub App tokens)
     * @param int|null $expiresin Access token lifetime in seconds
     * @return bool Success
     */
    public static function save_token(int $userid, string $accesstoken, string $githubusername, string $tokentype = 'bearer',
            string $scope = '', ?int $installationid = null, ?string $refreshtoken = null, ?int $expiresin = null): bool {
        global $DB;

        $now = time();
        $record = $DB->get_record(self::TABLE, ['userid' => $userid]);
        $isnew = !$record;
        if ($isnew) {
            $record = new \stdClass();
            $record->userid = $userid;
            $record->timecreated = $now;
            $record->installationid = null;
            $record->refreshtoken = null;
        }

        $record->accesstoken = self::encrypt($accesstoken);
        $record->githubusername = $githubusername;
        $record->tokentype = $tokentype !== '' ? $tokentype : 'bearer';
        $record->scope = $scope;
        if ($installationid) {
            $record->installationid = $installationid;
        }
        if ($refreshtoken !== null && $refreshtoken !== '') {
            $record->refreshtoken = self::encrypt($refreshtoken);
        }
        $record->expiresat = ($expiresin !== null && $expiresin > 0) ? $now + $expiresin : null;
        $record->lastvalidated = $now;
        $record->timemodified = $now;

        if ($isnew) {
            return (bool)$DB->insert_record(self::TABLE, $record);
        }
        return $DB->update_record(self::TABLE, $record);
    }

    /**
     * Get a user's token record with decrypted secrets.
     *
     * A record that cannot be decrypted (e.g. the site key was lost) is deleted so that
     * the user is simply asked to link the account again.
     *
     * @param int $userid Moodle user ID
     * @return \stdClass|false
     */
    public static function get_token(int $userid) {
        global $DB;

        $record = $DB->get_record(self::TABLE, ['userid' => $userid]);
        if (!$record) {
            return false;
        }
        try {
            $record->accesstoken = self::decrypt($record->accesstoken);
            $record->refreshtoken = self::decrypt($record->refreshtoken);
        } catch (\moodle_exception $e) {
            debugging('Unable to decrypt GitHub token of user ' . $userid . ', deleting it', DEBUG_DEVELOPER);
            self::delete_token($userid);
            return false;
        }
        return $record;
    }

    /**
     * Delete a user's token, optionally revoking it on GitHub first.
     *
     * @param int $userid Moodle user ID
     * @param bool $revoke Revoke the token on GitHub (best effort)
     * @return bool
     */
    public static function delete_token(int $userid, bool $revoke = false): bool {
        global $DB;

        if ($revoke && ($token = self::get_token($userid))) {
            github_api::revoke_token($token->accesstoken);
        }
        return $DB->delete_records(self::TABLE, ['userid' => $userid]);
    }

    /**
     * Whether the user has a stored token (no remote validation).
     *
     * @param int $userid Moodle user ID
     * @return bool
     */
    public static function is_linked(int $userid): bool {
        global $DB;
        return $DB->record_exists(self::TABLE, ['userid' => $userid]);
    }

    /**
     * Subset of the given users having a stored token (one query, no remote validation).
     *
     * @param int[] $userids
     * @return int[]
     */
    public static function filter_linked_users(array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }
        list($insql, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        return array_map('intval', $DB->get_fieldset_select(self::TABLE, 'userid', "userid $insql", $params));
    }

    /**
     * Whether a token is expired or about to expire.
     *
     * @param \stdClass $token Token record
     * @param int $buffer Safety margin in seconds
     * @return bool
     */
    public static function is_token_expired(\stdClass $token, int $buffer = self::EXPIRY_BUFFER): bool {
        if (empty($token->expiresat)) {
            return false; // Non-expiring token (OAuth App or expiration disabled).
        }
        return (time() + $buffer) >= (int)$token->expiresat;
    }

    /**
     * Refresh a user's access token.
     *
     * GitHub refresh tokens are single use, so concurrent refreshes would invalidate each
     * other: the refresh runs under a per-user lock and is skipped if another request
     * already replaced the stale token.
     *
     * @param int $userid Moodle user ID
     * @param string|null $staletoken Access token the caller considers stale
     * @return int One of the REFRESH_* constants
     */
    public static function refresh_token(int $userid, ?string $staletoken = null): int {
        $lockfactory = \core\lock\lock_config::get_lock_factory('local_githubauth_refresh');
        $lock = $lockfactory->get_lock('user' . $userid, self::LOCK_TIMEOUT);
        if (!$lock) {
            debugging('Could not acquire the GitHub token refresh lock for user ' . $userid, DEBUG_DEVELOPER);
            return self::REFRESH_FAILED;
        }

        try {
            $token = self::get_token($userid);
            if (!$token) {
                return self::REFRESH_REJECTED;
            }
            if ($staletoken !== null && $token->accesstoken !== $staletoken) {
                return self::REFRESH_OK; // Refreshed by a concurrent request while we were waiting.
            }
            if (empty($token->refreshtoken)) {
                return self::REFRESH_REJECTED;
            }

            $newtoken = github_api::refresh_access_token($token->refreshtoken);
            if ($newtoken === null) {
                return self::REFRESH_REJECTED;
            }
            if (!$newtoken) {
                return self::REFRESH_FAILED;
            }

            $saved = self::save_token(
                $userid,
                $newtoken['access_token'],
                $token->githubusername,
                $newtoken['token_type'] ?? $token->tokentype,
                $newtoken['scope'] ?? (string)$token->scope,
                null,
                $newtoken['refresh_token'] ?? null,
                isset($newtoken['expires_in']) ? (int)$newtoken['expires_in'] : null
            );
            return $saved ? self::REFRESH_OK : self::REFRESH_FAILED;
        } finally {
            $lock->release();
        }
    }

    /**
     * Get a token record that is valid for API calls, refreshing it when needed.
     *
     * The token is deleted only when GitHub explicitly rejects it (HTTP 401) and its refresh
     * token is missing or rejected too. Network errors, rate limits and GitHub outages never
     * delete a token: the method returns the token (or false when it is known to be expired)
     * and the caller reports the failure.
     *
     * @param int $userid Moodle user ID whose token is required (the student, when a teacher views a submission)
     * @param bool $force Ignore the validation cache
     * @return \stdClass|false
     */
    public static function get_valid_token(int $userid, bool $force = false) {
        $token = self::get_token($userid);
        if (!$token) {
            return false;
        }

        if (self::is_token_expired($token)) {
            $result = self::refresh_token($userid, $token->accesstoken);
            if ($result === self::REFRESH_FAILED && !self::is_token_expired($token, 0)) {
                return $token; // Inside the safety margin: still usable while GitHub is unreachable.
            }
            return self::handle_refresh($userid, $result);
        }

        if (!$force && !empty($token->lastvalidated) && (time() - $token->lastvalidated) < self::VALIDATION_CACHE) {
            return $token;
        }

        $status = (new github_api($token->accesstoken))->check_token();
        if ($status === github_api::TOKEN_VALID) {
            self::touch_validated($token);
            return $token;
        }
        if ($status === github_api::TOKEN_UNKNOWN) {
            return $token;
        }

        // GitHub rejected the token: last chance is a refresh.
        return self::handle_refresh($userid, self::refresh_token($userid, $token->accesstoken));
    }

    /**
     * Outcome of a refresh attempt for get_valid_token().
     *
     * @param int $userid
     * @param int $result REFRESH_* constant
     * @return \stdClass|false
     */
    private static function handle_refresh(int $userid, int $result) {
        if ($result === self::REFRESH_OK) {
            return self::get_token($userid);
        }
        if ($result === self::REFRESH_REJECTED) {
            debugging('GitHub token of user ' . $userid . ' is no longer usable, deleting it', DEBUG_DEVELOPER);
            self::delete_token($userid);
        }
        // Transient failure: keep the token for a later attempt, but it cannot be used now.
        return false;
    }

    /**
     * Ensure a user's token is usable.
     *
     * @param int $userid Moodle user ID
     * @param bool $force Ignore the validation cache
     * @return bool
     */
    public static function ensure_valid_token(int $userid, bool $force = false): bool {
        return self::get_valid_token($userid, $force) !== false;
    }

    /**
     * Get an API client authenticated as the given user.
     *
     * @param int $userid Moodle user ID whose token is required
     * @return github_api|false
     */
    public static function get_api_for_user(int $userid) {
        $token = self::get_valid_token($userid);
        return $token ? new github_api($token->accesstoken) : false;
    }

    /**
     * Record a successful validation without rewriting the secrets.
     *
     * @param \stdClass $token Token record
     */
    private static function touch_validated(\stdClass $token): void {
        global $DB;
        $token->lastvalidated = time();
        $DB->set_field(self::TABLE, 'lastvalidated', $token->lastvalidated, ['id' => $token->id]);
    }

    /**
     * Whether a stored value is already encrypted with \core\encryption.
     *
     * @param string $value
     * @return bool
     */
    public static function is_encrypted(string $value): bool {
        // \core\encryption writes "<method>:<base64>". The OpenSSL method (and its constant) no longer
        // exists in recent Moodle versions, but values written with it must not be encrypted twice.
        return (bool)preg_match('~^(' . preg_quote(\core\encryption::METHOD_SODIUM, '~') . '|' .
            preg_quote(self::LEGACY_OPENSSL_METHOD, '~') . '):~', $value);
    }

    /**
     * Encrypt a secret for storage.
     *
     * @param string|null $value
     * @return string|null
     */
    public static function encrypt(?string $value): ?string {
        if ($value === null || $value === '' || self::is_encrypted($value)) {
            return $value;
        }
        return \core\encryption::encrypt($value);
    }

    /**
     * Decrypt a stored secret (plaintext values from older versions are returned as is).
     *
     * @param string|null $value
     * @return string|null
     * @throws \moodle_exception If decryption fails
     */
    private static function decrypt(?string $value): ?string {
        if ($value === null || $value === '' || !self::is_encrypted($value)) {
            return $value;
        }
        return \core\encryption::decrypt($value);
    }
}
