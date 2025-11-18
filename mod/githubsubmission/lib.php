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
 * Library functions for mod_githubsubmission
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Supported feature flags
 *
 * @param string $feature
 * @return bool|null
 */
function githubsubmission_supports($feature) {
    switch($feature) {
        case FEATURE_GROUPS:
            return false;
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return true;
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        default:
            return null;
    }
}

/**
 * Add githubsubmission instance
 *
 * @param stdClass $data
 * @param mod_githubsubmission_mod_form $mform
 * @return int New instance id
 */
function githubsubmission_add_instance($data, $mform = null) {
    global $DB;

    $data->timecreated = time();
    $data->timemodified = $data->timecreated;

    $data->id = $DB->insert_record('githubsubmission', $data);

    githubsubmission_grade_item_update($data);

    return $data->id;
}

/**
 * Update githubsubmission instance
 *
 * @param stdClass $data
 * @param mod_githubsubmission_mod_form $mform
 * @return bool Success
 */
function githubsubmission_update_instance($data, $mform = null) {
    global $DB;

    $data->timemodified = time();
    $data->id = $data->instance;

    $result = $DB->update_record('githubsubmission', $data);

    githubsubmission_grade_item_update($data);

    return $result;
}

/**
 * Delete githubsubmission instance
 *
 * @param int $id
 * @return bool Success
 */
function githubsubmission_delete_instance($id) {
    global $DB;

    if (!$githubsubmission = $DB->get_record('githubsubmission', array('id' => $id))) {
        return false;
    }

    // Delete all submissions
    $DB->delete_records('githubsubmission_subs', array('githubsubmission' => $githubsubmission->id));

    // Delete the instance
    $DB->delete_records('githubsubmission', array('id' => $githubsubmission->id));

    // Delete grade item
    githubsubmission_grade_item_delete($githubsubmission);

    return true;
}

/**
 * Create or update grade item
 *
 * @param stdClass $githubsubmission
 * @param array $grades Optional array of grade data
 * @return int GRADE_UPDATE_OK etc
 */
function githubsubmission_grade_item_update($githubsubmission, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $params = array('itemname' => $githubsubmission->name);

    if (isset($githubsubmission->grade) && $githubsubmission->grade > 0) {
        $params['gradetype'] = GRADE_TYPE_VALUE;
        $params['grademax'] = $githubsubmission->grade;
        $params['grademin'] = 0;
    } else {
        $params['gradetype'] = GRADE_TYPE_NONE;
    }

    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }

    return grade_update('mod/githubsubmission', $githubsubmission->course, 'mod', 'githubsubmission',
        $githubsubmission->id, 0, $grades, $params);
}

/**
 * Delete grade item
 *
 * @param stdClass $githubsubmission
 * @return int GRADE_UPDATE_OK etc
 */
function githubsubmission_grade_item_delete($githubsubmission) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    return grade_update('mod/githubsubmission', $githubsubmission->course, 'mod', 'githubsubmission',
        $githubsubmission->id, 0, null, array('deleted' => 1));
}

/**
 * Update grades in gradebook
 *
 * @param stdClass $githubsubmission
 * @param int $userid Update specific user only, 0 for all
 * @param bool $nullifnone
 */
function githubsubmission_update_grades($githubsubmission, $userid = 0, $nullifnone = true) {
    global $CFG, $DB;
    require_once($CFG->libdir . '/gradelib.php');

    if ($githubsubmission->grade == 0) {
        githubsubmission_grade_item_update($githubsubmission);
    } else if ($grades = githubsubmission_get_user_grades($githubsubmission, $userid)) {
        githubsubmission_grade_item_update($githubsubmission, $grades);
    } else if ($userid && $nullifnone) {
        $grade = new stdClass();
        $grade->userid = $userid;
        $grade->rawgrade = null;
        githubsubmission_grade_item_update($githubsubmission, $grade);
    } else {
        githubsubmission_grade_item_update($githubsubmission);
    }
}

/**
 * Get user grades
 *
 * @param stdClass $githubsubmission
 * @param int $userid
 * @return array
 */
function githubsubmission_get_user_grades($githubsubmission, $userid = 0) {
    global $DB;

    $params = array('githubsubmission' => $githubsubmission->id);
    if ($userid) {
        $params['userid'] = $userid;
    }

    // For now, return empty array - grading will be implemented separately
    return array();
}

/**
 * Get completion state
 *
 * @param object $course
 * @param object $cm
 * @param int $userid
 * @param bool $type
 * @return bool
 */
function githubsubmission_get_completion_state($course, $cm, $userid, $type) {
    global $DB;

    $githubsubmission = $DB->get_record('githubsubmission', array('id' => $cm->instance), '*', MUST_EXIST);

    // Check if user has submitted
    $submission = $DB->get_record('githubsubmission_subs', array(
        'githubsubmission' => $githubsubmission->id,
        'userid' => $userid
    ));

    return !empty($submission);
}
