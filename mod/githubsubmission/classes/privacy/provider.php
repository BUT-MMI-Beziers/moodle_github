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
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider for repository submissions (grades are handled by core_grades).
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {

    /** @var string Join from a module context to the submissions */
    const JOIN = "JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = 'githubsubmission'
                  JOIN {githubsubmission_subs} s ON s.githubsubmission = cm.instance";

    /**
     * Describe the stored personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('githubsubmission_subs', [
            'userid' => 'privacy:metadata:githubsubmission_subs:userid',
            'repositoryurl' => 'privacy:metadata:githubsubmission_subs:repositoryurl',
            'repositoryowner' => 'privacy:metadata:githubsubmission_subs:repositoryowner',
            'repositoryname' => 'privacy:metadata:githubsubmission_subs:repositoryname',
            'branch' => 'privacy:metadata:githubsubmission_subs:branch',
            'commitsha' => 'privacy:metadata:githubsubmission_subs:commitsha',
            'timesubmitted' => 'privacy:metadata:githubsubmission_subs:timesubmitted',
            'timemodified' => 'privacy:metadata:githubsubmission_subs:timemodified',
        ], 'privacy:metadata:githubsubmission_subs');

        $collection->add_subsystem_link('core_grades', [], 'privacy:metadata:core_grades');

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
        $contextlist->add_from_sql("SELECT ctx.id FROM {context} ctx " . self::JOIN . " WHERE s.userid = :userid",
            ['contextlevel' => CONTEXT_MODULE, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Users having data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $userlist->add_from_sql('userid', "SELECT s.userid FROM {context} ctx " . self::JOIN . " WHERE ctx.id = :contextid",
            ['contextlevel' => CONTEXT_MODULE, 'contextid' => $context->id]);
    }

    /**
     * Export the user's submissions.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        if (!$contextlist->count()) {
            return;
        }
        $user = $contextlist->get_user();
        list($insql, $params) = $DB->get_in_or_equal($contextlist->get_contextids(), SQL_PARAMS_NAMED);
        $params += ['contextlevel' => CONTEXT_MODULE, 'userid' => $user->id];

        $records = $DB->get_records_sql("SELECT s.*, ctx.id AS contextid FROM {context} ctx " . self::JOIN .
            " WHERE ctx.id $insql AND s.userid = :userid", $params);

        foreach ($records as $record) {
            $context = \context::instance_by_id($record->contextid);
            $data = helper::get_context_data($context, $user);
            $data->submission = (object)[
                'repository' => $record->repositoryowner . '/' . $record->repositoryname,
                'repositoryurl' => $record->repositoryurl,
                'branch' => $record->branch,
                'commitsha' => $record->commitsha,
                'timesubmitted' => transform::datetime($record->timesubmitted),
                'timemodified' => transform::datetime($record->timemodified),
            ];
            writer::with_context($context)->export_data([], $data);
            helper::export_context_files($context, $user);
        }
    }

    /**
     * Delete all submissions of a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context instanceof \context_module && ($cm = get_coursemodule_from_id('githubsubmission', $context->instanceid))) {
            $DB->delete_records('githubsubmission_subs', ['githubsubmission' => $cm->instance]);
        }
    }

    /**
     * Delete the user's submissions in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module && ($cm = get_coursemodule_from_id('githubsubmission', $context->instanceid))) {
                $DB->delete_records('githubsubmission_subs', ['githubsubmission' => $cm->instance, 'userid' => $userid]);
            }
        }
    }

    /**
     * Delete the submissions of several users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        $userids = $userlist->get_userids();
        if (!$userids || !$context instanceof \context_module
                || !($cm = get_coursemodule_from_id('githubsubmission', $context->instanceid))) {
            return;
        }
        list($insql, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['instanceid'] = $cm->instance;
        $DB->delete_records_select('githubsubmission_subs', "githubsubmission = :instanceid AND userid $insql", $params);
    }
}
