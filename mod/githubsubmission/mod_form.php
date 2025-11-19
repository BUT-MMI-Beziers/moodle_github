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
 * Module instance settings form
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Module instance settings form
 */
class mod_githubsubmission_mod_form extends moodleform_mod {

    /**
     * Define the form
     */
    public function definition() {
        global $CFG;

        $mform = $this->_form;

        // General section
        $mform->addElement('header', 'general', get_string('general', 'form'));

        // Activity name
        $mform->addElement('text', 'name', get_string('githubsubmissionname', 'githubsubmission'), array('size' => '64'));
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'githubsubmissionname', 'githubsubmission');

        // Description
        $this->standard_intro_elements();

        // Availability section
        $mform->addElement('header', 'availability', get_string('availability', 'assign'));

        // Allow submissions from date
        $mform->addElement('date_time_selector', 'allowsubmissionsfromdate', get_string('allowsubmissionsfromdate', 'githubsubmission'), array('optional' => true));
        $mform->addHelpButton('allowsubmissionsfromdate', 'allowsubmissionsfromdate', 'githubsubmission');

        // Due date
        $mform->addElement('date_time_selector', 'duedate', get_string('duedate', 'githubsubmission'), array('optional' => true));
        $mform->addHelpButton('duedate', 'duedate', 'githubsubmission');

        // Cut-off date
        $mform->addElement('date_time_selector', 'cutoffdate', get_string('cutoffdate', 'githubsubmission'), array('optional' => true));
        $mform->addHelpButton('cutoffdate', 'cutoffdate', 'githubsubmission');

        // Allow late submissions
        $mform->addElement('selectyesno', 'allowlatesubmissions', get_string('allowlatesubmissions', 'githubsubmission'));
        $mform->addHelpButton('allowlatesubmissions', 'allowlatesubmissions', 'githubsubmission');
        $mform->setDefault('allowlatesubmissions', 0);

        // Grade section
        $this->standard_grading_coursemodule_elements();

        // Standard course module elements
        $this->standard_coursemodule_elements();

        // Action buttons
        $this->add_action_buttons();
    }

    /**
     * Add elements for setting the custom completion rules.
     *
     * @return array List of added element names, or names of wrapping group elements.
     */
    public function add_completion_rules() {
        $mform = $this->_form;

        $mform->addElement('checkbox', 'completionsubmit', '', get_string('completionsubmit', 'githubsubmission'));
        return array('completionsubmit');
    }

    /**
     * Determines if completion is enabled for this module.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionsubmit']);
    }
}
