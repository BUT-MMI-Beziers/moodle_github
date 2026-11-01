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
 * Submission updated event.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Triggered when a student changes the submitted repository or branch.
 *
 * @property-read array $other {
 *      - int githubsubmissionid: activity instance id
 * }
 */
class submission_updated extends \core\event\base {

    /**
     * Init method.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'githubsubmission_subs';
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventsubmissionupdated', 'mod_githubsubmission');
    }

    /**
     * Event description.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' resubmitted the repository of submission id '$this->objectid' " .
            "in the GitHub submission activity with course module id '$this->contextinstanceid'.";
    }

    /**
     * Related URL.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/githubsubmission/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Validate event data.
     *
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['githubsubmissionid'])) {
            throw new \coding_exception('The \'githubsubmissionid\' value must be set in other.');
        }
    }

    /**
     * Backup/restore mapping of objectid.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'githubsubmission_subs', 'restore' => 'githubsubmission_sub'];
    }

    /**
     * Backup/restore mapping of other.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['githubsubmissionid' => ['db' => 'githubsubmission', 'restore' => 'githubsubmission']];
    }
}
