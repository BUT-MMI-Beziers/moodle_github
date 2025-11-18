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
 * Add GitHub account linking to user preferences navigation
 *
 * @param navigation_node $navigation The navigation node to extend
 * @param stdClass $user The user object
 * @param context_user $usercontext The user context
 * @param stdClass $course The course object
 * @param context_course $coursecontext The course context
 * @return void
 */
function local_githubauth_extend_navigation_user_settings($navigation, $user, $usercontext, $course, $coursecontext) {
    global $USER;

    // Only show to the current user viewing their own preferences
    if ($USER->id != $user->id) {
        return;
    }

    // Check if user has capability to link account
    $systemcontext = context_system::instance();
    if (!has_capability('local/githubauth:link', $systemcontext)) {
        return;
    }

    // Check if GitHub App is configured
    $clientid = get_config('local_githubauth', 'clientid');
    $clientsecret = get_config('local_githubauth', 'clientsecret');

    if (empty($clientid) || empty($clientsecret)) {
        // Don't show the link if GitHub App is not configured
        return;
    }

    // Check if user has linked their GitHub account
    $token = token_manager::get_token($USER->id);

    // Prepare the link text based on account status
    if ($token) {
        $linktext = get_string('managegithubaccount', 'local_githubauth');
    } else {
        $linktext = get_string('linkgithubaccount', 'local_githubauth');
    }

    // Create the URL to the link page
    $url = new moodle_url('/local/githubauth/link.php');

    // Add node to the user preferences navigation
    $node = navigation_node::create(
        $linktext,
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'githubaccount',
        new pix_icon('i/user', '')
    );

    // Add the node to the navigation
    if ($navigation) {
        $navigation->add_node($node);
    }
}
