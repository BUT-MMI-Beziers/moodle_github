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
 * GitHub REST API client.
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_githubauth;

defined('MOODLE_INTERNAL') || die();

/**
 * Thin GitHub REST API client used by both plugins.
 *
 * All read methods return the decoded JSON payload on a 2xx response and false otherwise,
 * so callers never mistake a GitHub error document ({"message": "Not Found"}) for data.
 */
class github_api {

    /** @var string GitHub API base URL */
    const API_BASE = 'https://api.github.com';

    /** @var string GitHub OAuth base URL */
    const OAUTH_BASE = 'https://github.com/login/oauth';

    /** @var string GitHub web base URL */
    const WEB_BASE = 'https://github.com';

    /** @var string REST API version pinned for predictable responses */
    const API_VERSION = '2022-11-28';

    /** @var int Total request timeout in seconds */
    const TIMEOUT = 20;

    /** @var int Connection timeout in seconds */
    const CONNECT_TIMEOUT = 5;

    /** @var int Items per page for paginated endpoints (GitHub maximum) */
    const PER_PAGE = 100;

    /** @var int Hard limit on fetched pages to bound response time */
    const MAX_PAGES = 10;

    /** @var int The token is accepted by GitHub */
    const TOKEN_VALID = 1;

    /** @var int GitHub explicitly rejected the token (HTTP 401) */
    const TOKEN_INVALID = 0;

    /** @var int Validity could not be determined (network error, rate limit, outage...) */
    const TOKEN_UNKNOWN = -1;

    /** @var string Access token */
    private $accesstoken;

    /** @var int HTTP status of the last request (0 when the request did not complete) */
    private $lasthttpcode = 0;

    /**
     * Constructor.
     *
     * @param string $accesstoken OAuth / GitHub App user access token
     */
    public function __construct(string $accesstoken) {
        $this->accesstoken = $accesstoken;
    }

    // -------------------------------------------------------------------------
    // Configuration and OAuth helpers.
    // -------------------------------------------------------------------------

    /**
     * Whether the GitHub App credentials are configured.
     *
     * @return bool
     */
    public static function is_configured(): bool {
        return self::client_id() !== '' && self::client_secret() !== '';
    }

    /**
     * Configured Client ID of the GitHub App.
     *
     * @return string
     */
    protected static function client_id(): string {
        return trim((string)get_config('local_githubauth', 'clientid'));
    }

    /**
     * Configured client secret of the GitHub App.
     *
     * @return string
     */
    protected static function client_secret(): string {
        return trim((string)get_config('local_githubauth', 'clientsecret'));
    }

    /**
     * Detect values that cannot be a GitHub Client ID.
     *
     * GitHub answers a 404 page to an authorisation request with an unknown Client ID, which
     * gives no hint to the user: the settings page refuses the usual mistakes instead (a client
     * secret or a token pasted in the Client ID field). Unknown formats are accepted, so that a
     * new Client ID format from GitHub does not lock administrators out.
     *
     * @param string $clientid Value to check
     * @return string|null Identifier of the error string (local_githubauth), null if acceptable
     */
    public static function client_id_problem(string $clientid): ?string {
        $clientid = trim($clientid);
        if ($clientid === '') {
            return null;
        }
        if (preg_match('/^[0-9a-f]{40}$/i', $clientid) || preg_match('/^(gh[pousr]_|github_pat_|-----BEGIN)/', $clientid)) {
            return 'error:clientidlookslikesecret';
        }
        if (!preg_match('/^[A-Za-z0-9._-]{1,100}$/', $clientid)) {
            return 'error:clientidinvalid';
        }
        return null;
    }

    /**
     * Public description of a GitHub App (GET /apps/{slug}, without authentication).
     *
     * GitHub only describes public apps to anonymous requests: a private app, which only its
     * owner can install, is indistinguishable from an unknown slug.
     *
     * @param string $slug App slug
     * @return \stdClass|null|false App object; null if GitHub knows no public app with this slug; false on failure
     */
    public static function get_public_app(string $slug) {
        $curl = self::new_curl([
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: ' . self::API_VERSION,
        ]);
        $response = $curl->get(self::API_BASE . '/apps/' . rawurlencode($slug), [], self::curl_options());
        $info = $curl->get_info();
        $code = isset($info['http_code']) ? (int)$info['http_code'] : 0;
        if (!empty($curl->error)) {
            return false;
        }
        if ($code === 404) {
            return null;
        }
        $app = $code === 200 ? json_decode((string)$response) : null;
        return is_object($app) ? $app : false;
    }

    /**
     * Check the plugin settings against GitHub.
     *
     * Every mistake found here otherwise only shows up as a GitHub 404 page when a student
     * links an account or installs the app.
     *
     * @return array List of [notification type (success, info, warning, error), string identifier, $a]
     */
    public static function check_configuration(): array {
        $clientid = self::client_id();
        if ($clientid === '' || self::client_secret() === '') {
            return [['warning', 'configcheck:incomplete', null]];
        }
        if (($problem = self::client_id_problem($clientid)) !== null) {
            return [['error', $problem, null]];
        }
        $slug = trim((string)get_config('local_githubauth', 'appslug'));
        if ($slug === '') {
            return [['info', 'configcheck:legacy', null]];
        }

        $app = self::get_public_app($slug);
        if ($app === false) {
            return [['warning', 'configcheck:unreachable', null]];
        }
        if ($app === null) {
            return [['error', 'configcheck:notfound', s($slug)]];
        }

        $name = s($app->name ?? $slug);
        $results = [];
        if (!hash_equals((string)($app->client_id ?? ''), $clientid)) {
            $results[] = ['error', 'configcheck:clientidmismatch', $name];
        }
        if (empty($app->permissions->contents)) {
            $results[] = ['warning', 'configcheck:nocontents', $name];
        }
        if (!$results) {
            $results[] = ['success', 'configcheck:ok', (object)['name' => $name, 'owner' => s($app->owner->login ?? '')]];
        }
        return $results;
    }

    /**
     * OAuth callback URL registered in the GitHub App.
     *
     * @return \moodle_url
     */
    public static function get_callback_url(): \moodle_url {
        return new \moodle_url('/local/githubauth/callback.php');
    }

    /**
     * URL of the standard OAuth web flow.
     *
     * @param string $state CSRF protection state
     * @return string
     */
    public static function get_oauth_authorize_url(string $state): string {
        $params = [
            'client_id' => self::client_id(),
            'redirect_uri' => self::get_callback_url()->out(false),
            'state' => $state,
        ];
        // Scopes are ignored by GitHub Apps but required by legacy OAuth Apps.
        if (empty(get_config('local_githubauth', 'appslug'))) {
            $params['scope'] = 'repo';
        }
        return self::OAUTH_BASE . '/authorize?' . http_build_query($params, '', '&');
    }

    /**
     * Page where a user installs the GitHub App or changes the repositories it can access.
     *
     * A GitHub App user token only reaches repositories that both the user and the app
     * installation can access, so private repositories need an installation covering them.
     *
     * @return string|null Null for a legacy OAuth App (no app slug configured)
     */
    public static function get_installation_url(): ?string {
        $appslug = trim((string)get_config('local_githubauth', 'appslug'));
        return $appslug === '' ? null : self::WEB_BASE . '/apps/' . rawurlencode($appslug) . '/installations/new';
    }

    /**
     * Exchange an authorization code for an access token.
     *
     * @param string $code Authorization code
     * @return array|false Token data (access_token, refresh_token, expires_in...) or false
     */
    public static function exchange_code_for_token(string $code) {
        return self::oauth_token_request([
            'code' => $code,
            'redirect_uri' => self::get_callback_url()->out(false),
        ]);
    }

    /**
     * Obtain a new access token from a refresh token (GitHub App expiring tokens).
     *
     * The return value distinguishes a dead refresh token from a transient failure, so that
     * callers never discard a token because GitHub was briefly unreachable.
     *
     * @param string $refreshtoken The refresh token
     * @return array|null|false Token data; null if GitHub rejected the refresh token; false on any other failure
     */
    public static function refresh_access_token(string $refreshtoken) {
        $data = self::oauth_token_request([
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshtoken,
        ], $errorcode);
        if ($data === false && $errorcode === 'bad_refresh_token') {
            return null;
        }
        return $data;
    }

    /**
     * Revoke an access token on GitHub (best effort, used when a user unlinks the account).
     *
     * @param string $accesstoken Token to revoke
     * @return bool True if GitHub confirmed the revocation
     */
    public static function revoke_token(string $accesstoken): bool {
        $clientid = self::client_id();
        $clientsecret = self::client_secret();
        if ($clientid === '' || $clientsecret === '' || $accesstoken === '') {
            return false;
        }

        $curl = self::new_curl([
            'Authorization: Basic ' . base64_encode($clientid . ':' . $clientsecret),
            'Accept: application/vnd.github+json',
            'Content-Type: application/json',
            'X-GitHub-Api-Version: ' . self::API_VERSION,
        ]);
        $options = self::curl_options();
        $options['CURLOPT_CUSTOMREQUEST'] = 'DELETE';
        $curl->post(self::API_BASE . '/applications/' . rawurlencode($clientid) . '/token',
            json_encode(['access_token' => $accesstoken]), $options);

        $info = $curl->get_info();
        return empty($curl->error) && isset($info['http_code']) && (int)$info['http_code'] === 204;
    }

    /**
     * Call the OAuth token endpoint.
     *
     * @param array $params Grant specific parameters
     * @param string|null $errorcode Set to the OAuth error code returned by GitHub, if any
     * @return array|false
     */
    private static function oauth_token_request(array $params, ?string &$errorcode = null) {
        $errorcode = null;
        $params['client_id'] = self::client_id();
        $params['client_secret'] = self::client_secret();

        $curl = self::new_curl(['Accept: application/json']);
        $response = $curl->post(self::OAUTH_BASE . '/access_token', $params, self::curl_options());

        if (!empty($curl->error)) {
            debugging('GitHub OAuth request failed: ' . $curl->error, DEBUG_DEVELOPER);
            return false;
        }

        $data = json_decode((string)$response, true);
        if (!is_array($data)) {
            debugging('GitHub OAuth request returned an invalid response', DEBUG_DEVELOPER);
            return false;
        }
        if (isset($data['error'])) {
            // Error codes are safe to log, they never contain secrets.
            $errorcode = (string)$data['error'];
            debugging('GitHub OAuth error: ' . $errorcode, DEBUG_DEVELOPER);
            return false;
        }
        return isset($data['access_token']) ? $data : false;
    }

    // -------------------------------------------------------------------------
    // Validation helpers (GitHub naming rules).
    // -------------------------------------------------------------------------

    /**
     * Whether a string is a valid GitHub user / organisation login.
     *
     * @param string $owner
     * @return bool
     */
    public static function is_valid_owner(string $owner): bool {
        return (bool)preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/', $owner);
    }

    /**
     * Whether a string is a valid GitHub repository name.
     *
     * @param string $name
     * @return bool
     */
    public static function is_valid_repo_name(string $name): bool {
        return $name !== '.' && $name !== '..' && (bool)preg_match('/^[A-Za-z0-9._-]{1,100}$/', $name);
    }

    /**
     * Whether a string is a valid git branch name (subset of git check-ref-format rules).
     *
     * Note that git allows characters such as < > " in branch names: always escape on output.
     *
     * @param string $name
     * @return bool
     */
    public static function is_valid_branch_name(string $name): bool {
        if ($name === '' || $name === '@' || strlen($name) > 255) {
            return false;
        }
        if (preg_match('/[\x00-\x20\x7f~^:?*\[\\\\]/', $name)) {
            return false;
        }
        if (strpos($name, '..') !== false || strpos($name, '@{') !== false || strpos($name, '//') !== false) {
            return false;
        }
        if ($name[0] === '-' || $name[0] === '/' || substr($name, -1) === '/' || substr($name, -1) === '.') {
            return false;
        }
        foreach (explode('/', $name) as $component) {
            if ($component === '' || $component[0] === '.' || substr($component, -5) === '.lock') {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether a string looks like a full commit SHA.
     *
     * @param string $sha
     * @return bool
     */
    public static function is_valid_sha(string $sha): bool {
        return (bool)preg_match('/^[0-9a-f]{40}$/', $sha);
    }

    // -------------------------------------------------------------------------
    // REST endpoints.
    // -------------------------------------------------------------------------

    /**
     * Authenticated user.
     *
     * @return \stdClass|false
     */
    public function get_user() {
        return $this->request('/user');
    }

    /**
     * GitHub App installations accessible to the authenticated user.
     *
     * @return array|false
     */
    public function get_installations() {
        return $this->request_paginated('/user/installations', [], 'installations');
    }

    /**
     * Whether a GitHub App installation is accessible to the authenticated user.
     *
     * @param int $installationid
     * @return bool
     */
    public function has_installation(int $installationid): bool {
        foreach ((array)$this->get_installations() as $installation) {
            if (isset($installation->id) && (int)$installation->id === $installationid) {
                return true;
            }
        }
        return false;
    }

    /**
     * Repositories accessible with this token, most recently updated first.
     *
     * @return array|false
     */
    public function get_user_repositories() {
        return $this->request_paginated('/user/repos', ['sort' => 'updated']);
    }

    /**
     * Repository details.
     *
     * @param string $owner
     * @param string $repo
     * @return \stdClass|false
     */
    public function get_repository(string $owner, string $repo) {
        return $this->request(self::repo_endpoint($owner, $repo));
    }

    /**
     * All branches of a repository.
     *
     * @param string $owner
     * @param string $repo
     * @return array|false
     */
    public function get_branches(string $owner, string $repo) {
        return $this->request_paginated(self::repo_endpoint($owner, $repo) . '/branches');
    }

    /**
     * A single branch (includes the head commit).
     *
     * @param string $owner
     * @param string $repo
     * @param string $branch
     * @return \stdClass|false
     */
    public function get_branch(string $owner, string $repo, string $branch) {
        return $this->request(self::repo_endpoint($owner, $repo) . '/branches/' . self::encode_path($branch));
    }

    /**
     * Commits reachable from a branch or SHA.
     *
     * @param string $owner
     * @param string $repo
     * @param string|null $sha Branch name or commit SHA (default branch when null)
     * @param int $perpage Number of commits (max 100)
     * @return array|false
     */
    public function get_commits(string $owner, string $repo, ?string $sha = null, int $perpage = 30) {
        $query = ['per_page' => max(1, min(self::PER_PAGE, $perpage))];
        if ($sha !== null && $sha !== '') {
            $query['sha'] = $sha;
        }
        return $this->request(self::repo_endpoint($owner, $repo) . '/commits', $query);
    }

    /**
     * Contents of a path: an array for a directory, an object for a file.
     *
     * @param string $owner
     * @param string $repo
     * @param string $path Path inside the repository ('' for the root)
     * @param string|null $ref Branch, tag or commit SHA
     * @return array|\stdClass|false
     */
    public function get_contents(string $owner, string $repo, string $path = '', ?string $ref = null) {
        $endpoint = self::repo_endpoint($owner, $repo) . '/contents';
        $path = trim($path, '/');
        if ($path !== '') {
            $endpoint .= '/' . self::encode_path($path);
        }
        $query = [];
        if ($ref !== null && $ref !== '') {
            $query['ref'] = $ref;
        }
        return $this->request($endpoint, $query);
    }

    /**
     * Ask GitHub whether the token is still accepted.
     *
     * Only an HTTP 401 means "invalid": rate limiting (403/429), outages and network
     * errors must never be mistaken for a revoked token.
     *
     * @return int One of the TOKEN_* constants
     */
    public function check_token(): int {
        if ($this->request('/user') !== false) {
            return self::TOKEN_VALID;
        }
        return $this->lasthttpcode === 401 ? self::TOKEN_INVALID : self::TOKEN_UNKNOWN;
    }

    /**
     * HTTP status code of the last request.
     *
     * @return int
     */
    public function get_last_http_code(): int {
        return $this->lasthttpcode;
    }

    // -------------------------------------------------------------------------
    // Internals.
    // -------------------------------------------------------------------------

    /**
     * Build the /repos/{owner}/{repo} endpoint with safely encoded segments.
     *
     * @param string $owner
     * @param string $repo
     * @return string
     */
    public static function repo_endpoint(string $owner, string $repo): string {
        return '/repos/' . rawurlencode($owner) . '/' . rawurlencode($repo);
    }

    /**
     * Encode a slash separated path segment by segment.
     *
     * @param string $path
     * @return string
     */
    public static function encode_path(string $path): string {
        return implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /**
     * Perform an authenticated GET request.
     *
     * @param string $endpoint Path starting with /
     * @param array $query Query string parameters
     * @return mixed Decoded JSON or false on any failure
     */
    private function request(string $endpoint, array $query = []) {
        $this->lasthttpcode = 0;
        if ($this->accesstoken === '') {
            return false;
        }

        $url = self::API_BASE . $endpoint;
        if (!empty($query)) {
            $url .= '?' . http_build_query($query, '', '&');
        }

        $curl = self::new_curl([
            'Authorization: Bearer ' . $this->accesstoken,
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: ' . self::API_VERSION,
        ]);
        $response = $curl->get($url, [], self::curl_options());
        $info = $curl->get_info();
        $this->lasthttpcode = isset($info['http_code']) ? (int)$info['http_code'] : 0;

        if (!empty($curl->error)) {
            debugging('GitHub API request failed (' . $endpoint . '): ' . $curl->error, DEBUG_DEVELOPER);
            return false;
        }
        if ($this->lasthttpcode < 200 || $this->lasthttpcode >= 300) {
            debugging('GitHub API returned HTTP ' . $this->lasthttpcode . ' for ' . $endpoint, DEBUG_DEVELOPER);
            return false;
        }

        $result = json_decode((string)$response);
        if (json_last_error() !== JSON_ERROR_NONE) {
            debugging('GitHub API JSON decode error: ' . json_last_error_msg(), DEBUG_DEVELOPER);
            return false;
        }
        return $result;
    }

    /**
     * Fetch every page of a list endpoint (bounded by MAX_PAGES).
     *
     * @param string $endpoint
     * @param array $query
     * @param string|null $property Property holding the list when the endpoint wraps it in an object
     * @return array|false
     */
    private function request_paginated(string $endpoint, array $query = [], ?string $property = null) {
        $items = [];
        $query['per_page'] = self::PER_PAGE;
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $query['page'] = $page;
            $batch = $this->request($endpoint, $query);
            if ($property !== null) {
                $batch = (is_object($batch) && isset($batch->$property)) ? $batch->$property : false;
            }
            if (!is_array($batch)) {
                // Fail if the first page failed, otherwise return what we have.
                return $page === 1 ? false : $items;
            }
            $items = array_merge($items, $batch);
            if (count($batch) < self::PER_PAGE) {
                break;
            }
        }
        return $items;
    }

    /**
     * Create a configured Moodle curl client.
     *
     * @param array $headers Extra headers
     * @return \curl
     */
    private static function new_curl(array $headers): \curl {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $curl = new \curl();
        $curl->setHeader(array_merge(['User-Agent: Moodle-GitHub-Integration'], $headers));
        return $curl;
    }

    /**
     * Common curl options (timeouts).
     *
     * @return array
     */
    private static function curl_options(): array {
        return [
            'CURLOPT_TIMEOUT' => self::TIMEOUT,
            'CURLOPT_CONNECTTIMEOUT' => self::CONNECT_TIMEOUT,
        ];
    }
}
