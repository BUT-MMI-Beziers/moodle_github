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
 * Restore structure step.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores a GitHub submission activity.
 */
class restore_githubsubmission_activity_structure_step extends restore_activity_structure_step {

    /**
     * Paths to process.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [new restore_path_element('githubsubmission', '/activity/githubsubmission')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('githubsubmission_sub', '/activity/githubsubmission/submissions/submission');
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore the activity record.
     *
     * @param array $data
     */
    protected function process_githubsubmission($data) {
        global $DB;

        $data = (object)$data;
        $data->course = $this->get_courseid();
        // Same date fields as the course reset (githubsubmission_reset_userdata).
        $data->allowsubmissionsfromdate = $this->apply_date_offset($data->allowsubmissionsfromdate);
        $data->duedate = $this->apply_date_offset($data->duedate);
        $data->cutoffdate = $this->apply_date_offset($data->cutoffdate);
        if ($data->grade < 0) {
            $data->grade = -(int)$this->get_mappingid('scale', abs($data->grade));
        }
        if (!isset($data->completionsubmit)) {
            $data->completionsubmit = 0;
        }

        $newid = $DB->insert_record('githubsubmission', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restore a submission.
     *
     * @param array $data
     */
    protected function process_githubsubmission_sub($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->githubsubmission = $this->get_new_parentid('githubsubmission');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        $newid = $DB->insert_record('githubsubmission_subs', $data);
        $this->set_mapping('githubsubmission_sub', $oldid, $newid);
    }

    /**
     * Restore the intro files.
     */
    protected function after_execute() {
        $this->add_related_files('mod_githubsubmission', 'intro', null);
    }
}
