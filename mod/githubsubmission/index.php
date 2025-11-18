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
 * List all githubsubmission instances in a course
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course ID

$course = $DB->get_record('course', array('id' => $id), '*', MUST_EXIST);

require_login($course);

$PAGE->set_url('/mod/githubsubmission/index.php', array('id' => $course->id));
$PAGE->set_title(format_string($course->fullname));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context(context_course::instance($course->id));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'githubsubmission'));

$instances = get_all_instances_in_course('githubsubmission', $course);

if (empty($instances)) {
    notice(get_string('noinstances', 'githubsubmission'), new moodle_url('/course/view.php', array('id' => $course->id)));
    die();
}

$table = new html_table();
$table->attributes['class'] = 'generaltable mod_index';

$table->head = array(
    get_string('name'),
    get_string('description')
);

foreach ($instances as $instance) {
    $cm = get_coursemodule_from_instance('githubsubmission', $instance->id);
    $context = context_module::instance($cm->id);

    if (!$instance->visible && !has_capability('moodle/course:viewhiddenactivities', $context)) {
        continue;
    }

    $url = new moodle_url('/mod/githubsubmission/view.php', array('id' => $cm->id));
    $name = html_writer::link($url, format_string($instance->name));

    $table->data[] = array($name, format_text($instance->intro, $instance->introformat));
}

echo html_writer::table($table);
echo $OUTPUT->footer();
