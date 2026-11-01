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
 * Module instance settings form.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Module instance settings form.
 */
class mod_githubsubmission_mod_form extends moodleform_mod {

    /**
     * Form definition.
     */
    public function definition() {
        global $CFG;

        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('githubsubmissionname', 'githubsubmission'), ['size' => '64']);
        $mform->setType('name', empty($CFG->formatstringstriptags) ? PARAM_CLEANHTML : PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'githubsubmissionname', 'githubsubmission');

        $this->standard_intro_elements();

        $mform->addElement('header', 'availability', get_string('availability', 'githubsubmission'));
        $mform->setExpanded('availability', true);

        $mform->addElement('date_time_selector', 'allowsubmissionsfromdate',
            get_string('allowsubmissionsfromdate', 'githubsubmission'), ['optional' => true]);
        $mform->addHelpButton('allowsubmissionsfromdate', 'allowsubmissionsfromdate', 'githubsubmission');

        $mform->addElement('date_time_selector', 'duedate', get_string('duedate', 'githubsubmission'), ['optional' => true]);
        $mform->addHelpButton('duedate', 'duedate', 'githubsubmission');

        $mform->addElement('date_time_selector', 'cutoffdate', get_string('cutoffdate', 'githubsubmission'),
            ['optional' => true]);
        $mform->addHelpButton('cutoffdate', 'cutoffdate', 'githubsubmission');

        $mform->addElement('selectyesno', 'allowlatesubmissions', get_string('allowlatesubmissions', 'githubsubmission'));
        $mform->addHelpButton('allowlatesubmissions', 'allowlatesubmissions', 'githubsubmission');
        $mform->setDefault('allowlatesubmissions', 0);

        $this->standard_grading_coursemodule_elements();
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Validate the dates.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $opens = (int)($data['allowsubmissionsfromdate'] ?? 0);
        $due = (int)($data['duedate'] ?? 0);
        $cutoff = (int)($data['cutoffdate'] ?? 0);

        if ($opens && $due && $due < $opens) {
            $errors['duedate'] = get_string('error:duebeforeopen', 'githubsubmission');
        }
        if ($due && $cutoff && $cutoff < $due) {
            $errors['cutoffdate'] = get_string('error:cutoffbeforedue', 'githubsubmission');
        } else if ($opens && $cutoff && $cutoff < $opens) {
            $errors['cutoffdate'] = get_string('error:cutoffbeforeopen', 'githubsubmission');
        }

        return $errors;
    }

    /**
     * Suffix of the completion elements (Moodle 4.3+ default completion form), empty before.
     *
     * @return string
     */
    protected function completion_suffix(): string {
        return method_exists($this, 'get_suffix') ? $this->get_suffix() : '';
    }

    /**
     * Custom completion rule elements.
     *
     * @return array Element names
     */
    public function add_completion_rules() {
        $element = 'completionsubmit' . $this->completion_suffix();
        $this->_form->addElement('checkbox', $element, '', get_string('completionsubmit', 'githubsubmission'));
        return [$element];
    }

    /**
     * Whether a custom completion rule is enabled.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionsubmit' . $this->completion_suffix()]);
    }

    /**
     * Unchecked checkboxes are not submitted: make sure the rule can be switched off.
     *
     * @param stdClass $data
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);

        $suffix = $this->completion_suffix();
        if (!empty($data->completionunlocked)) {
            $completion = $data->{'completion' . $suffix} ?? COMPLETION_TRACKING_NONE;
            if ($completion != COMPLETION_TRACKING_AUTOMATIC || empty($data->{'completionsubmit' . $suffix})) {
                $data->{'completionsubmit' . $suffix} = 0;
            }
        }
    }
}
