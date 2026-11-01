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
 * Library functions for mod_githubsubmission.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Supported features.
 *
 * @param string $feature FEATURE_xx constant
 * @return mixed True/false/value if the feature is known, null otherwise
 */
function githubsubmission_supports($feature) {
    switch ($feature) {
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_BACKUP_MOODLE2:
            return true;
        default:
            if (defined('FEATURE_MOD_PURPOSE') && $feature === FEATURE_MOD_PURPOSE) {
                return MOD_PURPOSE_ASSESSMENT;
            }
            return null;
    }
}

/**
 * Create a new instance.
 *
 * @param stdClass $data Form data
 * @param mod_githubsubmission_mod_form|null $mform
 * @return int New instance id
 */
function githubsubmission_add_instance($data, $mform = null) {
    global $DB;

    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->completionsubmit = empty($data->completionsubmit) ? 0 : 1;
    $data->id = $DB->insert_record('githubsubmission', $data);

    githubsubmission_grade_item_update($data);

    return $data->id;
}

/**
 * Update an instance.
 *
 * @param stdClass $data Form data
 * @param mod_githubsubmission_mod_form|null $mform
 * @return bool
 */
function githubsubmission_update_instance($data, $mform = null) {
    global $DB;

    $data->id = $data->instance;
    $data->timemodified = time();
    $data->completionsubmit = empty($data->completionsubmit) ? 0 : 1;
    $DB->update_record('githubsubmission', $data);

    githubsubmission_grade_item_update($data);

    return true;
}

/**
 * Delete an instance and all its data.
 *
 * @param int $id Instance id
 * @return bool
 */
function githubsubmission_delete_instance($id) {
    global $DB;

    if (!$instance = $DB->get_record('githubsubmission', ['id' => $id])) {
        return false;
    }

    $DB->delete_records('githubsubmission_subs', ['githubsubmission' => $instance->id]);
    githubsubmission_grade_item_delete($instance);
    $DB->delete_records('githubsubmission', ['id' => $instance->id]);

    return true;
}

/**
 * Trigger the viewed event and mark the activity as viewed.
 *
 * @param stdClass $instance Activity record
 * @param stdClass $course Course record
 * @param stdClass|cm_info $cm Course module
 * @param context_module $context
 */
function githubsubmission_view($instance, $course, $cm, $context) {
    $event = \mod_githubsubmission\event\course_module_viewed::create([
        'objectid' => $instance->id,
        'context' => $context,
    ]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('githubsubmission', $instance);
    $event->trigger();

    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

/**
 * Data cached in the course modinfo (completion rules and dates).
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|false
 */
function githubsubmission_get_coursemodule_info($coursemodule) {
    global $DB;

    $fields = 'id, name, intro, introformat, allowsubmissionsfromdate, duedate, cutoffdate, completionsubmit';
    if (!$instance = $DB->get_record('githubsubmission', ['id' => $coursemodule->instance], $fields)) {
        return false;
    }

    $result = new cached_cm_info();
    $result->name = $instance->name;
    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('githubsubmission', $instance, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules']['completionsubmit'] = (int)$instance->completionsubmit;
    }
    foreach (['allowsubmissionsfromdate', 'duedate', 'cutoffdate'] as $field) {
        if (!empty($instance->$field)) {
            $result->customdata[$field] = (int)$instance->$field;
        }
    }
    return $result;
}

/**
 * Descriptions of the active custom completion rules.
 *
 * @param cm_info|stdClass $cm
 * @return array
 */
function mod_githubsubmission_get_completion_active_rule_descriptions($cm) {
    if (empty($cm->customdata['customcompletionrules']) || $cm->completion != COMPLETION_TRACKING_AUTOMATIC) {
        return [];
    }
    $descriptions = [];
    if (!empty($cm->customdata['customcompletionrules']['completionsubmit'])) {
        $descriptions[] = get_string('completiondetail:submit', 'githubsubmission');
    }
    return $descriptions;
}

/**
 * Add a "Submissions" entry to the activity navigation for graders.
 *
 * @param settings_navigation $settingsnav
 * @param navigation_node|null $node
 */
function githubsubmission_extend_settings_navigation(settings_navigation $settingsnav, $node) {
    global $PAGE;

    if (!$node || empty($PAGE->cm) || !has_capability('mod/githubsubmission:grade', $PAGE->cm->context)) {
        return;
    }
    $node->add(get_string('submissions', 'githubsubmission'),
        new moodle_url('/mod/githubsubmission/grading.php', ['id' => $PAGE->cm->id]),
        navigation_node::TYPE_SETTING, null, 'githubsubmissions');
}

// -----------------------------------------------------------------------------
// Gradebook.
// -----------------------------------------------------------------------------

/**
 * Create or update the grade item.
 *
 * Positive grade = points, negative grade = scale id, 0 = no grading.
 *
 * @param stdClass $instance Activity record (with cmidnumber when coming from the form)
 * @param mixed $grades Grade(s) to write, or 'reset'
 * @return int GRADE_UPDATE_xx
 */
function githubsubmission_grade_item_update($instance, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $params = ['itemname' => clean_param($instance->name, PARAM_NOTAGS)];
    if (isset($instance->cmidnumber)) {
        $params['idnumber'] = $instance->cmidnumber;
    }

    $grade = (int)($instance->grade ?? 0);
    if ($grade > 0) {
        $params['gradetype'] = GRADE_TYPE_VALUE;
        $params['grademax'] = $grade;
        $params['grademin'] = 0;
    } else if ($grade < 0) {
        $params['gradetype'] = GRADE_TYPE_SCALE;
        $params['scaleid'] = -$grade;
    } else {
        $params['gradetype'] = GRADE_TYPE_NONE;
    }

    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }

    return grade_update('mod/githubsubmission', $instance->course, 'mod', 'githubsubmission',
        $instance->id, 0, $grades, $params);
}

/**
 * Delete the grade item.
 *
 * @param stdClass $instance Activity record
 * @return int GRADE_UPDATE_xx
 */
function githubsubmission_grade_item_delete($instance) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    return grade_update('mod/githubsubmission', $instance->course, 'mod', 'githubsubmission',
        $instance->id, 0, null, ['deleted' => 1]);
}

/**
 * Push grades to the gradebook.
 *
 * Grades are written straight to the gradebook by grade.php and the module keeps no copy
 * of them, so there is nothing to push: only make sure the grade item exists. (The previous
 * implementation sent null grades here, which could wipe teachers' marks on regrade.)
 *
 * @param stdClass $instance Activity record
 * @param int $userid Unused
 * @param bool $nullifnone Unused
 */
function githubsubmission_update_grades($instance, $userid = 0, $nullifnone = true) {
    githubsubmission_grade_item_update($instance);
}

/**
 * Whether a scale is used by an instance.
 *
 * @param int $instanceid
 * @param int $scaleid
 * @return bool
 */
function githubsubmission_scale_used($instanceid, $scaleid) {
    global $DB;
    return $scaleid && $DB->record_exists('githubsubmission', ['id' => $instanceid, 'grade' => -$scaleid]);
}

/**
 * Whether a scale is used by any instance.
 *
 * @param int $scaleid
 * @return bool
 */
function githubsubmission_scale_used_anywhere($scaleid) {
    global $DB;
    return $scaleid && $DB->record_exists('githubsubmission', ['grade' => -$scaleid]);
}

// -----------------------------------------------------------------------------
// Course reset.
// -----------------------------------------------------------------------------

/**
 * Elements of the course reset form.
 *
 * @param MoodleQuickForm $mform
 */
function githubsubmission_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'githubsubmissionheader', get_string('modulenameplural', 'githubsubmission'));
    $mform->addElement('advcheckbox', 'reset_githubsubmission_submissions',
        get_string('resetsubmissions', 'githubsubmission'));
}

/**
 * Default values of the course reset form.
 *
 * @param stdClass $course
 * @return array
 */
function githubsubmission_reset_course_form_defaults($course) {
    return ['reset_githubsubmission_submissions' => 1];
}

/**
 * Reset grades of all instances of a course.
 *
 * @param int $courseid
 */
function githubsubmission_reset_gradebook($courseid) {
    global $DB;

    $instances = $DB->get_records('githubsubmission', ['course' => $courseid]);
    foreach ($instances as $instance) {
        githubsubmission_grade_item_update($instance, 'reset');
    }
}

/**
 * Course reset: delete submissions, reset grades and shift dates.
 *
 * @param stdClass $data Reset form data
 * @return array Status messages
 */
function githubsubmission_reset_userdata($data) {
    global $DB;

    $componentstr = get_string('modulenameplural', 'githubsubmission');
    $status = [];

    if (!empty($data->reset_githubsubmission_submissions)) {
        $instanceids = $DB->get_fieldset_select('githubsubmission', 'id', 'course = ?', [$data->courseid]);
        if ($instanceids) {
            $DB->delete_records_list('githubsubmission_subs', 'githubsubmission', $instanceids);
        }
        if (empty($data->reset_gradebook_grades)) {
            githubsubmission_reset_gradebook($data->courseid);
        }
        $status[] = ['component' => $componentstr, 'item' => get_string('resetsubmissions', 'githubsubmission'),
            'error' => false];
    }

    if (!empty($data->timeshift)) {
        shift_course_mod_dates('githubsubmission', ['allowsubmissionsfromdate', 'duedate', 'cutoffdate'],
            $data->timeshift, $data->courseid);
        $status[] = ['component' => $componentstr, 'item' => get_string('datechanged'), 'error' => false];
    }

    return $status;
}
