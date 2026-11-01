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
 * Safe GitHub URL builders.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\local;

use local_githubauth\github_api;

defined('MOODLE_INTERNAL') || die();

/**
 * Builds https://github.com links from validated parts only.
 *
 * Stored URLs are never echoed back: every link is rebuilt from the owner / repository
 * names, which are validated against GitHub naming rules, so a crafted value can never
 * produce a javascript: or off-site link.
 */
class github_links {

    /**
     * Repository home page.
     *
     * @param string|null $owner
     * @param string|null $repo
     * @return string|null Null when the names are not valid GitHub names
     */
    public static function repository(?string $owner, ?string $repo): ?string {
        $owner = (string)$owner;
        $repo = (string)$repo;
        if (!github_api::is_valid_owner($owner) || !github_api::is_valid_repo_name($repo)) {
            return null;
        }
        return github_api::WEB_BASE . '/' . rawurlencode($owner) . '/' . rawurlencode($repo);
    }

    /**
     * Branch tree page.
     *
     * @param string|null $owner
     * @param string|null $repo
     * @param string|null $branch
     * @return string|null
     */
    public static function branch(?string $owner, ?string $repo, ?string $branch): ?string {
        $base = self::repository($owner, $repo);
        if ($base === null || !github_api::is_valid_branch_name((string)$branch)) {
            return null;
        }
        return $base . '/tree/' . github_api::encode_path((string)$branch);
    }

    /**
     * Commit page.
     *
     * @param string|null $owner
     * @param string|null $repo
     * @param string|null $sha
     * @return string|null
     */
    public static function commit(?string $owner, ?string $repo, ?string $sha): ?string {
        $base = self::repository($owner, $repo);
        if ($base === null || !github_api::is_valid_sha((string)$sha)) {
            return null;
        }
        return $base . '/commit/' . $sha;
    }

    /**
     * "Open in Codespaces" link for a branch.
     *
     * @param string|null $owner
     * @param string|null $repo
     * @param string|null $branch
     * @return string|null
     */
    public static function codespaces(?string $owner, ?string $repo, ?string $branch): ?string {
        if (self::branch($owner, $repo, $branch) === null) {
            return null;
        }
        return 'https://codespaces.new/' . rawurlencode((string)$owner) . '/' . rawurlencode((string)$repo) .
            '/tree/' . github_api::encode_path((string)$branch);
    }

    /**
     * HTML link to a URL built by this class, or escaped plain text when no URL is available.
     *
     * @param string|null $url
     * @param string $text Plain text (escaped here)
     * @param array $attributes Extra attributes
     * @return string
     */
    public static function link(?string $url, string $text, array $attributes = []): string {
        if ($url === null) {
            return s($text);
        }
        $attributes += ['target' => '_blank', 'rel' => 'noopener noreferrer'];
        return \html_writer::link($url, s($text), $attributes);
    }
}
