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
 * Privacy provider.
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_githubauth\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_githubauth\token_manager;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider: the plugin stores one GitHub token record per user (user context).
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {

    /**
     * Describe the stored and exported personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_githubauth_tokens', [
            'userid' => 'privacy:metadata:tokens:userid',
            'githubusername' => 'privacy:metadata:tokens:githubusername',
            'accesstoken' => 'privacy:metadata:tokens:accesstoken',
            'refreshtoken' => 'privacy:metadata:tokens:refreshtoken',
            'scope' => 'privacy:metadata:tokens:scope',
            'installationid' => 'privacy:metadata:tokens:installationid',
            'timecreated' => 'privacy:metadata:tokens:timecreated',
            'timemodified' => 'privacy:metadata:tokens:timemodified',
        ], 'privacy:metadata:tokens');

        $collection->add_external_location_link('github', [
            'accesstoken' => 'privacy:metadata:github:accesstoken',
        ], 'privacy:metadata:github');

        return $collection;
    }

    /**
     * Contexts containing data for a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (token_manager::is_linked($userid)) {
            $contextlist->add_user_context($userid);
        }
        return $contextlist;
    }

    /**
     * Users having data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user && token_manager::is_linked((int)$context->instanceid)) {
            $userlist->add_user((int)$context->instanceid);
        }
    }

    /**
     * Export the user's GitHub link (secrets are never exported).
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_user || (int)$context->instanceid !== $userid) {
                continue;
            }
            $record = $DB->get_record('local_githubauth_tokens', ['userid' => $userid],
                'githubusername, scope, installationid, timecreated, timemodified');
            if (!$record) {
                continue;
            }
            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_githubauth')],
                (object)[
                    'githubusername' => $record->githubusername,
                    'scope' => $record->scope,
                    'installationid' => $record->installationid,
                    'timecreated' => transform::datetime($record->timecreated),
                    'timemodified' => transform::datetime($record->timemodified),
                ]
            );
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context instanceof \context_user) {
            token_manager::delete_token((int)$context->instanceid);
        }
    }

    /**
     * Delete a user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && (int)$context->instanceid === $userid) {
                token_manager::delete_token($userid);
            }
        }
    }

    /**
     * Delete data of several users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user && in_array((int)$context->instanceid, $userlist->get_userids())) {
            token_manager::delete_token((int)$context->instanceid);
        }
    }
}
