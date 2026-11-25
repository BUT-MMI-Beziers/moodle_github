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
 * Backup structure step.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Defines the backup structure of a GitHub submission activity.
 */
class backup_githubsubmission_activity_structure_step extends backup_activity_structure_step {

    /**
     * Structure definition.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $githubsubmission = new backup_nested_element('githubsubmission', ['id'], [
            'name', 'intro', 'introformat', 'grade', 'allowsubmissionsfromdate', 'duedate', 'cutoffdate',
            'allowlatesubmissions', 'completionsubmit', 'timecreated', 'timemodified',
        ]);
        $submissions = new backup_nested_element('submissions');
        $submission = new backup_nested_element('submission', ['id'], [
            'userid', 'repositoryurl', 'repositoryowner', 'repositoryname', 'branch', 'commitsha',
            'timesubmitted', 'timemodified',
        ]);

        $githubsubmission->add_child($submissions);
        $submissions->add_child($submission);

        $githubsubmission->set_source_table('githubsubmission', ['id' => backup::VAR_ACTIVITYID]);
        if ($userinfo) {
            $submission->set_source_table('githubsubmission_subs', ['githubsubmission' => backup::VAR_PARENTID], 'id ASC');
        }

        $submission->annotate_ids('user', 'userid');
        $githubsubmission->annotate_files('mod_githubsubmission', 'intro', null);

        return $this->prepare_activity_structure($githubsubmission);
    }
}
