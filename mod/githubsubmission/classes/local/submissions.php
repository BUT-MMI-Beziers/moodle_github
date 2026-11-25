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
 * Submission persistence.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\local;

use mod_githubsubmission\event\submission_created;
use mod_githubsubmission\event\submission_updated;

defined('MOODLE_INTERNAL') || die();

/**
 * Reads and writes rows of githubsubmission_subs.
 */
class submissions {

    /** @var string Submissions table */
    const TABLE = 'githubsubmission_subs';

    /**
     * Submission of a user, if any.
     *
     * @param int $instanceid Activity instance id
     * @param int $userid
     * @return \stdClass|false
     */
    public static function get(int $instanceid, int $userid) {
        global $DB;
        return $DB->get_record(self::TABLE, ['githubsubmission' => $instanceid, 'userid' => $userid]);
    }

    /**
     * Submission of a user, or an exception if there is none.
     *
     * @param int $instanceid Activity instance id
     * @param int $userid
     * @return \stdClass
     * @throws \moodle_exception
     */
    public static function get_required(int $instanceid, int $userid): \stdClass {
        $submission = self::get($instanceid, $userid);
        if (!$submission) {
            throw new \moodle_exception('error:nosubmission', 'mod_githubsubmission');
        }
        return $submission;
    }

    /**
     * All submissions of an activity, keyed by user id.
     *
     * @param int $instanceid Activity instance id
     * @return \stdClass[]
     */
    public static function get_all(int $instanceid): array {
        global $DB;
        $records = $DB->get_records(self::TABLE, ['githubsubmission' => $instanceid]);
        $byuser = [];
        foreach ($records as $record) {
            $byuser[(int)$record->userid] = $record;
        }
        return $byuser;
    }

    /**
     * Create or update a user's submission, trigger the events and update completion.
     *
     * @param \stdClass $instance Activity record
     * @param \stdClass|\cm_info $cm Course module
     * @param \stdClass $course Course record
     * @param int $userid Submitting user
     * @param string $owner Repository owner (canonical, from the GitHub API)
     * @param string $repo Repository name (canonical, from the GitHub API)
     * @param string $branch Branch name (verified to exist)
     * @param string|null $sha Head commit of the branch at submission time
     * @return \stdClass The saved submission
     */
    public static function save(\stdClass $instance, $cm, \stdClass $course, int $userid, string $owner, string $repo,
            string $branch, ?string $sha): \stdClass {
        global $DB;

        $now = time();
        $submission = self::get((int)$instance->id, $userid);
        $isnew = !$submission;
        if ($isnew) {
            $submission = new \stdClass();
            $submission->githubsubmission = $instance->id;
            $submission->userid = $userid;
            $submission->timesubmitted = $now;
        }
        $submission->repositoryurl = (string)github_links::repository($owner, $repo);
        $submission->repositoryowner = $owner;
        $submission->repositoryname = $repo;
        $submission->branch = $branch;
        $submission->commitsha = $sha;
        $submission->timemodified = $now;

        if ($isnew) {
            $submission->id = $DB->insert_record(self::TABLE, $submission);
        } else {
            $DB->update_record(self::TABLE, $submission);
        }

        $context = \context_module::instance($cm->id);
        $params = [
            'objectid' => $submission->id,
            'context' => $context,
            'relateduserid' => $userid,
            'other' => ['githubsubmissionid' => (int)$instance->id],
        ];
        $event = $isnew ? submission_created::create($params) : submission_updated::create($params);
        $event->add_record_snapshot(self::TABLE, $submission);
        $event->trigger();

        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm) && !empty($instance->completionsubmit)) {
            $completion->update_state($cm, COMPLETION_COMPLETE, $userid);
        }

        return $submission;
    }

    /**
     * Last time the user (re)submitted.
     *
     * @param \stdClass $submission
     * @return int
     */
    public static function last_submitted(\stdClass $submission): int {
        return (int)max($submission->timesubmitted, $submission->timemodified);
    }
}
