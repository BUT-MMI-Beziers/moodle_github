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

use local_githubauth\github_api;
use local_githubauth\token_manager;

/**
 * Add the GitHub account page to the user preferences navigation.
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

    if (!$navigation || (int)$USER->id !== (int)$user->id || isguestuser()) {
        return;
    }
    if (!github_api::is_configured() || !has_capability('local/githubauth:link', context_system::instance())) {
        return;
    }

    $linktext = token_manager::is_linked((int)$USER->id)
        ? get_string('managegithubaccount', 'local_githubauth')
        : get_string('linkgithubaccount', 'local_githubauth');

    $navigation->add_node(navigation_node::create(
        $linktext,
        new moodle_url('/local/githubauth/link.php'),
        navigation_node::TYPE_SETTING,
        null,
        'githubaccount',
        new pix_icon('i/user', '')
    ));
}
