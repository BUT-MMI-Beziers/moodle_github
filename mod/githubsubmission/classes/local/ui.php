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
     * URL of the repository viewer of a submission.
     *
     * The viewer reads the repository with the student's authorisation, so it works for private
     * repositories, unlike github.com links which open with the teacher's own GitHub session.
     *
     * @param int $cmid Course module id
     * @param int $userid Student id
     * @param array $params Extra parameters (tab, ref...)
     * @return \moodle_url
     */
    public static function viewer_url(int $cmid, int $userid, array $params = []): \moodle_url {
        return new \moodle_url('/mod/githubsubmission/repository_viewer.php', ['id' => $cmid, 'userid' => $userid] + $params);
    }

    /**
     * Small external link to GitHub (opens with the viewer's own GitHub account).
     *
     * @param string|null $url URL built by github_links
     * @return string
     */
    public static function github_icon_link(?string $url): string {
        global $OUTPUT;

        if ($url === null) {
            return '';
        }
        $label = get_string('openongithub', 'githubsubmission');
        return ' ' . html_writer::link($url, $OUTPUT->pix_icon('i/externallink', $label),
            ['target' => '_blank', 'rel' => 'noopener noreferrer', 'title' => $label]);
    }

    /**
     * Link text pointing to the viewer when one is given (teachers), to GitHub otherwise (students).
     *
     * @param string $text Plain text
     * @param string|null $githuburl URL built by github_links
     * @param \moodle_url|null $viewerurl
     * @param array $attributes
     * @return string
     */
    protected static function link(string $text, ?string $githuburl, ?\moodle_url $viewerurl, array $attributes = []): string {
        if ($viewerurl === null) {
            return github_links::link($githuburl, $text, $attributes);
        }
        return html_writer::link($viewerurl, s($text), $attributes) . self::github_icon_link($githuburl);
    }

    /**
     * Repository link of a submission.
     *
     * @param \stdClass $submission
     * @param \moodle_url|null $viewerurl Viewer URL (teachers), null to link to GitHub
     * @return string
     */
    public static function repository_link(\stdClass $submission, ?\moodle_url $viewerurl = null): string {
        return self::link($submission->repositoryowner . '/' . $submission->repositoryname,
            github_links::repository($submission->repositoryowner, $submission->repositoryname),
            $viewerurl ? new \moodle_url($viewerurl, ['tab' => 'files']) : null);
    }

    /**
     * Branch link of a submission (current state of the branch).
     *
     * @param \stdClass $submission
     * @param \moodle_url|null $viewerurl Viewer URL (teachers), null to link to GitHub
     * @return string
     */
    public static function branch_link(\stdClass $submission, ?\moodle_url $viewerurl = null): string {
        return self::link($submission->branch,
            github_links::branch($submission->repositoryowner, $submission->repositoryname, $submission->branch),
            $viewerurl ? new \moodle_url($viewerurl, ['tab' => 'history', 'ref' => $submission->branch]) : null);
    }

    /**
     * Commit link of a submission ('-' when unknown).
     *
     * @param \stdClass $submission
     * @param \moodle_url|null $viewerurl Viewer URL (teachers), null to link to GitHub
     * @return string
     */
    public static function commit_link(\stdClass $submission, ?\moodle_url $viewerurl = null): string {
        if (empty($submission->commitsha)) {
            return '-';
        }
        return self::link(substr($submission->commitsha, 0, 7),
            github_links::commit($submission->repositoryowner, $submission->repositoryname, $submission->commitsha),
            $viewerurl ? new \moodle_url($viewerurl, ['tab' => 'history']) : null,
            ['class' => 'text-monospace font-monospace']);
    }

    /**
     * Details table of a submission.
     *
     * @param \stdClass $instance Activity record
     * @param \stdClass $submission
     * @param \moodle_url|null $viewerurl Viewer URL (teachers), null to link to GitHub (the student's own view)
     * @return string
     */
    public static function submission_details(\stdClass $instance, \stdClass $submission,
            ?\moodle_url $viewerurl = null): string {
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable githubsubmission-details';
        $table->data = [
            [get_string('submissionstatus', 'githubsubmission'), self::status_badges($instance, $submission)],
            [get_string('repository', 'githubsubmission'), self::repository_link($submission, $viewerurl)],
            [get_string('branch', 'githubsubmission'), self::branch_link($submission, $viewerurl)],
            [get_string('commitsha', 'githubsubmission'), self::commit_link($submission, $viewerurl)],
            [get_string('submissiondate', 'githubsubmission'), userdate($submission->timesubmitted)],
        ];
        if ((int)$submission->timemodified > (int)$submission->timesubmitted) {
            $table->data[] = [get_string('lastmodified', 'githubsubmission'), userdate($submission->timemodified)];
        }
        return html_writer::table($table);
    }

    /**
     * Explanation of which account each kind of link uses (shown to teachers).
     *
     * @return string
     */
    public static function access_note(): string {
        return html_writer::tag('p', get_string('githubaccessnote', 'githubsubmission'),
            ['class' => 'text-muted small githubsubmission-accessnote']);
    }
}
