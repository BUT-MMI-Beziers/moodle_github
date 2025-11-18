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
 * Library functions for local_githubauth
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use local_githubauth\token_manager;

/**
 * Add GitHub account linking to user profile page
 *
 * @param \core_user\output\myprofile\tree $tree Tree object
 * @param stdClass $user User object
 * @param bool $iscurrentuser Is this the current user viewing their own profile?
 * @param stdClass $course Course object
 * @return bool
 */
function local_githubauth_myprofile_navigation(\core_user\output\myprofile\tree $tree, $user, $iscurrentuser, $course) {
    global $USER;

    // Only show to the current user viewing their own profile
    if (!$iscurrentuser) {
        return true;
    }

    // Check if user has capability to link account
    $systemcontext = context_system::instance();
    if (!has_capability('local/githubauth:link', $systemcontext)) {
        return true;
    }

    // Check if GitHub App is configured
    $clientid = get_config('local_githubauth', 'clientid');
    $clientsecret = get_config('local_githubauth', 'clientsecret');

    if (empty($clientid) || empty($clientsecret)) {
        // Don't show the link if GitHub App is not configured
        return true;
    }

    // Check if user has linked their GitHub account
    $token = token_manager::get_token($USER->id);

    // Prepare the link text based on account status
    if ($token) {
        $linktext = get_string('managegithubaccount', 'local_githubauth');
        $title = get_string('githubaccountlinked', 'local_githubauth');
    } else {
        $linktext = get_string('linkgithubaccount', 'local_githubauth');
        $title = get_string('linkgithubaccount', 'local_githubauth');
    }

    // Create the URL to the link page
    $url = new moodle_url('/local/githubauth/link.php');

    // Add node to the profile tree under "Login activity" or create new category
    $node = new core_user\output\myprofile\node(
        'contact',  // Category - using 'contact' as it's a standard category
        'githubaccount',  // Unique name for this node
        $title,  // Title shown in the profile
        null,  // After - null means it will be added at the end
        $url,  // URL to link to
        $linktext  // Link text
    );

    $tree->add_node($node);

    return true;
}
