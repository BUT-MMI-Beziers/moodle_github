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
 * Shared rendering helpers.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\local;

use html_writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Small rendering helpers shared by the module pages. Every value coming from GitHub or
 * from the database is escaped here.
 */
class ui {

    /**
     * Primary styled single button (works with the Moodle 3.11 and 4.x single_button APIs).
     *
     * @param \moodle_url $url
     * @param string $label
     * @param string $method get or post
     * @return string
     */
    public static function primary_button(\moodle_url $url, string $label, string $method = 'get'): string {
        global $OUTPUT;

        $button = new \single_button($url, $label, $method);
        if (property_exists($button, 'type')) {
            $button->type = 'primary';
        } else {
            $button->primary = true;
        }
        return $OUTPUT->render($button);
    }

    /**
     * Bootstrap badge (classes for Bootstrap 4 and 5).
     *
     * @param string $text Plain text
     * @param string $variant success, warning, danger, info, secondary...
     * @return string
     */
    public static function badge(string $text, string $variant): string {
        return html_writer::span(s($text), "badge badge-{$variant} bg-{$variant}");
    }

    /**
     * Status badges of a submission (submitted / late).
     *
     * @param \stdClass $instance Activity record
     * @param \stdClass|null $submission
     * @return string
     */
    public static function status_badges(\stdClass $instance, ?\stdClass $submission): string {
        if (!$submission) {
            return self::badge(get_string('submissionstatusnotsubmitted', 'githubsubmission'), 'secondary');
        }
        $html = self::badge(get_string('submissionstatussubmitted', 'githubsubmission'), 'success');
        if (submission_window::is_late($instance, submissions::last_submitted($submission))) {
            $html .= ' ' . self::badge(get_string('late', 'githubsubmission'), 'warning');
        }
        return $html;
    }

    /**
     * Repository link of a submission.
     *
     * @param \stdClass $submission
     * @return string
     */
    public static function repository_link(\stdClass $submission): string {
        return github_links::link(
            github_links::repository($submission->repositoryowner, $submission->repositoryname),
            $submission->repositoryowner . '/' . $submission->repositoryname
        );
    }

    /**
     * Branch link of a submission.
     *
     * @param \stdClass $submission
     * @return string
     */
    public static function branch_link(\stdClass $submission): string {
        return github_links::link(
            github_links::branch($submission->repositoryowner, $submission->repositoryname, $submission->branch),
            $submission->branch
        );
    }

    /**
     * Commit link of a submission ('-' when unknown).
     *
     * @param \stdClass $submission
     * @return string
     */
    public static function commit_link(\stdClass $submission): string {
        if (empty($submission->commitsha)) {
            return '-';
        }
        $url = github_links::commit($submission->repositoryowner, $submission->repositoryname, $submission->commitsha);
        return github_links::link($url, substr($submission->commitsha, 0, 7), ['class' => 'text-monospace font-monospace']);
    }

    /**
     * Details table of a submission.
     *
     * @param \stdClass $instance Activity record
     * @param \stdClass $submission
     * @return string
     */
    public static function submission_details(\stdClass $instance, \stdClass $submission): string {
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable githubsubmission-details';
        $table->data = [
            [get_string('submissionstatus', 'githubsubmission'), self::status_badges($instance, $submission)],
            [get_string('repository', 'githubsubmission'), self::repository_link($submission)],
            [get_string('branch', 'githubsubmission'), self::branch_link($submission)],
            [get_string('commitsha', 'githubsubmission'), self::commit_link($submission)],
            [get_string('submissiondate', 'githubsubmission'), userdate($submission->timesubmitted)],
        ];
        if ((int)$submission->timemodified > (int)$submission->timesubmitted) {
            $table->data[] = [get_string('lastmodified', 'githubsubmission'), userdate($submission->timemodified)];
        }
        return html_writer::table($table);
    }
}
