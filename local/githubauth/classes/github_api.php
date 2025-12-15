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
 * GitHub API helper class
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_githubauth;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filelib.php');

/**
 * GitHub API helper class
 */
class github_api {

    /** @var string GitHub API base URL */
    const API_BASE = 'https://api.github.com';

    /** @var string GitHub OAuth base URL */
    const OAUTH_BASE = 'https://github.com/login/oauth';

    /** @var string Access token */
    private $accesstoken;

    /**
     * Constructor
     *
     * @param string $accesstoken OAuth access token
     */
    public function __construct($accesstoken = null) {
        $this->accesstoken = $accesstoken;
    }

    /**
     * Get authorization URL for GitHub App installation flow
     *
     * @param string $state CSRF protection state
     * @return string Authorization URL
     */
    public static function get_authorization_url($state) {
        $appslug = get_config('local_githubauth', 'appslug');

        // If app slug is configured, use GitHub App installation flow
        if (!empty($appslug)) {
            // Redirect to app installation page which allows repository selection
            $params = [
                'state' => $state
            ];

            return "https://github.com/apps/{$appslug}/installations/new?" . http_build_query($params);
        }

        // Fallback to OAuth App flow (legacy)
        $clientid = get_config('local_githubauth', 'clientid');
        $callbackurl = new \moodle_url('/local/githubauth/callback.php');

        $params = [
            'client_id' => $clientid,
            'redirect_uri' => $callbackurl->out(false),
            'scope' => 'repo user:email',
            'state' => $state
        ];

        return self::OAUTH_BASE . '/authorize?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for access token
     *
     * @param string $code Authorization code
     * @return array Token data or false on failure
     */
    public static function exchange_code_for_token($code) {
        $clientid = get_config('local_githubauth', 'clientid');
        $clientsecret = get_config('local_githubauth', 'clientsecret');
        $callbackurl = new \moodle_url('/local/githubauth/callback.php');

        $curl = new \curl();
        $curl->setHeader('Accept: application/json');

        $params = [
            'client_id' => $clientid,
            'client_secret' => $clientsecret,
            'code' => $code,
            'redirect_uri' => $callbackurl->out(false)
        ];

        $response = $curl->post(self::OAUTH_BASE . '/access_token', $params);

        if ($curl->error) {
            return false;
        }

        $data = json_decode($response, true);

        if (isset($data['access_token'])) {
            return $data;
        }

        return false;
    }

    /**
     * Refresh an access token using a refresh token
     *
     * @param string $refreshtoken The refresh token
     * @return array|false Token data with new access_token, expires_in, refresh_token or false on failure
     */
    public static function refresh_access_token($refreshtoken) {
        $clientid = get_config('local_githubauth', 'clientid');
        $clientsecret = get_config('local_githubauth', 'clientsecret');

        $curl = new \curl();
        $curl->setHeader('Accept: application/json');

        $params = [
            'client_id' => $clientid,
            'client_secret' => $clientsecret,
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshtoken
        ];

        $response = $curl->post(self::OAUTH_BASE . '/access_token', $params);

        if ($curl->error) {
            debugging('GitHub token refresh error: ' . $curl->error, DEBUG_DEVELOPER);
            return false;
        }

        $data = json_decode($response, true);

        if (isset($data['error'])) {
            debugging('GitHub token refresh failed: ' . ($data['error_description'] ?? $data['error']), DEBUG_DEVELOPER);
            return false;
        }

        if (isset($data['access_token'])) {
            return $data;
        }

        return false;
    }

    /**
     * Get authenticated user information
     *
     * @return object|false User data or false on failure
     */
    public function get_user() {
        return $this->api_request('/user');
    }

    /**
     * Get user repositories
     *
     * @param string $visibility Visibility filter (all, public, private)
     * @param string $sort Sort by (created, updated, pushed, full_name)
     * @param int $perpage Results per page
     * @return array|false Repositories or false on failure
     */
    public function get_user_repositories($visibility = 'all', $sort = 'updated', $perpage = 100) {
        $params = [
            'visibility' => $visibility,
            'sort' => $sort,
            'per_page' => $perpage
        ];

        return $this->api_request('/user/repos?' . http_build_query($params));
    }

    /**
     * Get repository information
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @return object|false Repository data or false on failure
     */
    public function get_repository($owner, $repo) {
        return $this->api_request("/repos/{$owner}/{$repo}");
    }

    /**
     * Get repository branches
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @return array|false Branches or false on failure
     */
    public function get_branches($owner, $repo) {
        return $this->api_request("/repos/{$owner}/{$repo}/branches");
    }

    /**
     * Get repository commits
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @param string $sha Branch or commit SHA
     * @param int $perpage Results per page
     * @return array|false Commits or false on failure
     */
    public function get_commits($owner, $repo, $sha = null, $perpage = 30) {
        $params = ['per_page' => $perpage];
        if ($sha) {
            $params['sha'] = $sha;
        }

        return $this->api_request("/repos/{$owner}/{$repo}/commits?" . http_build_query($params));
    }

    /**
     * Get commit details
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @param string $sha Commit SHA
     * @return object|false Commit details or false on failure
     */
    public function get_commit($owner, $repo, $sha) {
        return $this->api_request("/repos/{$owner}/{$repo}/commits/{$sha}");
    }

    /**
     * Get git tree (file/directory structure)
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @param string $sha Tree SHA or branch name
     * @param bool $recursive Get tree recursively
     * @return object|false Tree data or false on failure
     */
    public function get_tree($owner, $repo, $sha, $recursive = false) {
        $endpoint = "/repos/{$owner}/{$repo}/git/trees/{$sha}";
        if ($recursive) {
            $endpoint .= '?recursive=1';
        }
        return $this->api_request($endpoint);
    }

    /**
     * Get file content
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @param string $path File path
     * @param string $ref Branch, tag, or commit
     * @return object|false File data or false on failure
     */
    public function get_file_content($owner, $repo, $path, $ref = null) {
        $endpoint = "/repos/{$owner}/{$repo}/contents/{$path}";
        if ($ref) {
            $endpoint .= '?ref=' . urlencode($ref);
        }
        return $this->api_request($endpoint);
    }

    /**
     * Get directory contents
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @param string $path Directory path (empty for root)
     * @param string $ref Branch, tag, or commit
     * @return array|false Directory contents or false on failure
     */
    public function get_directory_contents($owner, $repo, $path = '', $ref = null) {
        $endpoint = "/repos/{$owner}/{$repo}/contents/{$path}";
        if ($ref) {
            $endpoint .= '?ref=' . urlencode($ref);
        }
        return $this->api_request($endpoint);
    }

    /**
     * Get all git references (branches, tags)
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @return array|false References or false on failure
     */
    public function get_refs($owner, $repo) {
        return $this->api_request("/repos/{$owner}/{$repo}/git/refs");
    }

    /**
     * Get commits with graph information for visualization
     *
     * @param string $owner Repository owner
     * @param string $repo Repository name
     * @param string $branch Branch name
     * @param int $perpage Results per page
     * @return array|false Commits with details or false on failure
     */
    public function get_commits_with_graph($owner, $repo, $branch = null, $perpage = 50) {
        $params = ['per_page' => $perpage];
        if ($branch) {
            $params['sha'] = $branch;
        }

        return $this->api_request("/repos/{$owner}/{$repo}/commits?" . http_build_query($params));
    }

    /**
     * Check if the token is still valid
     *
     * @return bool True if valid, false otherwise
     */
    public function is_token_valid() {
        if (!$this->accesstoken) {
            return false;
        }

        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $this->accesstoken,
            'Accept: application/vnd.github.v3+json',
            'User-Agent: Moodle-GitHub-Integration'
        ]);

        $response = $curl->get(self::API_BASE . '/user');
        $info = $curl->get_info();

        // Check HTTP status code
        if (isset($info['http_code']) && ($info['http_code'] === 401 || $info['http_code'] === 403)) {
            return false;
        }

        if ($curl->error) {
            return false;
        }

        return true;
    }

    /**
     * Make API request
     *
     * @param string $endpoint API endpoint
     * @param string $method HTTP method
     * @param array $data POST data
     * @return mixed Response data or false on failure
     */
    private function api_request($endpoint, $method = 'GET', $data = null) {
        if (!$this->accesstoken) {
            return false;
        }

        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . $this->accesstoken,
            'Accept: application/vnd.github.v3+json',
            'User-Agent: Moodle-GitHub-Integration'
        ]);

        $url = self::API_BASE . $endpoint;

        if ($method === 'GET') {
            $response = $curl->get($url);
        } else if ($method === 'POST') {
            $response = $curl->post($url, json_encode($data));
        }

        $info = $curl->get_info();

        // Check for authentication errors
        if (isset($info['http_code']) && ($info['http_code'] === 401 || $info['http_code'] === 403)) {
            debugging('GitHub API authentication error: HTTP ' . $info['http_code'], DEBUG_DEVELOPER);
            return false;
        }

        if ($curl->error) {
            debugging('GitHub API error: ' . $curl->error, DEBUG_DEVELOPER);
            return false;
        }

        $result = json_decode($response);

        if (json_last_error() !== JSON_ERROR_NONE) {
            debugging('GitHub API JSON decode error: ' . json_last_error_msg(), DEBUG_DEVELOPER);
            return false;
        }

        return $result;
    }
}
