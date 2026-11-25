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
 * Restore task.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/githubsubmission/backup/moodle2/restore_githubsubmission_stepslib.php');

/**
 * Restore task of a GitHub submission activity.
 */
class restore_githubsubmission_activity_task extends restore_activity_task {

    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Single structure step.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_githubsubmission_activity_structure_step('githubsubmission_structure',
            'githubsubmission.xml'));
    }

    /**
     * Contents processed by the link decoder.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('githubsubmission', ['intro'], 'githubsubmission')];
    }

    /**
     * Link decoding rules.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('GITHUBSUBMISSIONVIEWBYID', '/mod/githubsubmission/view.php?id=$1', 'course_module'),
            new restore_decode_rule('GITHUBSUBMISSIONINDEX', '/mod/githubsubmission/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Legacy log rules (activity level).
     *
     * @return array
     */
    public static function define_restore_log_rules() {
        return [];
    }

    /**
     * Legacy log rules (course level).
     *
     * @return array
     */
    public static function define_restore_log_rules_for_course() {
        return [];
    }
}
