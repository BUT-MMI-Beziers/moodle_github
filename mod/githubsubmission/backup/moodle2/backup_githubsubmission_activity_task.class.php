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
 * Backup task.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/githubsubmission/backup/moodle2/backup_githubsubmission_stepslib.php');

/**
 * Backup task of a GitHub submission activity.
 */
class backup_githubsubmission_activity_task extends backup_activity_task {

    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Single structure step.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_githubsubmission_activity_structure_step('githubsubmission_structure',
            'githubsubmission.xml'));
    }

    /**
     * Encode links to the activity pages.
     *
     * @param string $content
     * @return string
     */
    public static function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace('/(' . $base . '\/mod\/githubsubmission\/index.php\?id\=)([0-9]+)/',
            '$@GITHUBSUBMISSIONINDEX*$2@$', $content);
        $content = preg_replace('/(' . $base . '\/mod\/githubsubmission\/view.php\?id\=)([0-9]+)/',
            '$@GITHUBSUBMISSIONVIEWBYID*$2@$', $content);
        return $content;
    }
}
