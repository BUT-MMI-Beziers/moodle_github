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
 * Grading form.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Grade one student, with points (localised decimal input) or a scale.
 *
 * Custom data:
 *  - cmid (int), userid (int)
 *  - maxgrade (int) maximum points, used when scaleitems is null
 *  - scaleitems (array|null) 1-based scale items
 */
class grade_form extends \moodleform {

    /** @var int Value of the "no grade" scale option */
    const NO_GRADE = -1;

    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;
        $customdata = $this->_customdata;

        if ($customdata['scaleitems'] !== null) {
            $mform->addElement('select', 'grade', get_string('grade', 'githubsubmission'),
                [self::NO_GRADE => get_string('nograde')] + $customdata['scaleitems']);
            $mform->setType('grade', PARAM_INT);
        } else {
            $mform->addElement('text', 'grade', get_string('gradeoutof', 'githubsubmission', $customdata['maxgrade']),
                ['size' => 6]);
            $mform->setType('grade', PARAM_RAW_TRIMMED);
            $mform->addHelpButton('grade', 'gradeinput', 'githubsubmission');
        }

        $mform->addElement('hidden', 'id', $customdata['cmid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'userid', $customdata['userid']);
        $mform->setType('userid', PARAM_INT);

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Validate the grade.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $grade = $this->to_rawgrade($data['grade'] ?? '');
        if ($grade === false) {
            $errors['grade'] = $this->_customdata['scaleitems'] !== null
                ? get_string('error:invalidgrade', 'githubsubmission')
                : get_string('error:gradeoutofrange', 'githubsubmission', $this->_customdata['maxgrade']);
        }
        return $errors;
    }

    /**
     * Raw grade to store, null to clear the grade.
     *
     * @param \stdClass $data Data returned by get_data()
     * @return float|null
     */
    public function get_rawgrade(\stdClass $data): ?float {
        $grade = $this->to_rawgrade($data->grade ?? '');
        return $grade === false ? null : $grade;
    }

    /**
     * Convert the submitted value.
     *
     * @param mixed $value
     * @return float|null|false Null to clear, false when invalid
     */
    protected function to_rawgrade($value) {
        $scaleitems = $this->_customdata['scaleitems'];
        if ($scaleitems !== null) {
            $value = (int)$value;
            if ($value === self::NO_GRADE) {
                return null;
            }
            return isset($scaleitems[$value]) ? (float)$value : false;
        }

        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        $grade = unformat_float($value, true);
        if ($grade === false || $grade === null || $grade < 0 || $grade > (float)$this->_customdata['maxgrade']) {
            return false;
        }
        return (float)$grade;
    }
}
