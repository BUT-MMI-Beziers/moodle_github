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
 * Submission window (opening, due and cut-off dates).
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Pure date logic, shared by the student pages and the grading table.
 *
 * Rules:
 *  - before "allow submissions from": not open yet;
 *  - after the cut-off date: closed;
 *  - after the due date, when late submissions are not allowed: closed;
 *  - after the due date, when late submissions are allowed: open, flagged as late.
 */
class submission_window {

    /** @var string Submissions accepted */
    const OPEN = 'open';

    /** @var string Before the opening date */
    const NOT_YET_OPEN = 'notyetopen';

    /** @var string After the closing date */
    const CLOSED = 'closed';

    /**
     * Current status of the window.
     *
     * @param \stdClass $instance Activity record
     * @param int|null $now Timestamp (defaults to now)
     * @return string One of the class constants
     */
    public static function get_status(\stdClass $instance, ?int $now = null): string {
        $now = $now ?? time();
        $opens = (int)($instance->allowsubmissionsfromdate ?? 0);
        if ($opens && $now < $opens) {
            return self::NOT_YET_OPEN;
        }
        $closes = self::get_close_time($instance);
        if ($closes && $now > $closes) {
            return self::CLOSED;
        }
        return self::OPEN;
    }

    /**
     * Whether submissions are currently accepted.
     *
     * @param \stdClass $instance Activity record
     * @param int|null $now Timestamp (defaults to now)
     * @return bool
     */
    public static function is_open(\stdClass $instance, ?int $now = null): bool {
        return self::get_status($instance, $now) === self::OPEN;
    }

    /**
     * Time after which no submission is accepted (0 = never).
     *
     * @param \stdClass $instance Activity record
     * @return int
     */
    public static function get_close_time(\stdClass $instance): int {
        $candidates = [];
        if (!empty($instance->cutoffdate)) {
            $candidates[] = (int)$instance->cutoffdate;
        }
        if (!empty($instance->duedate) && empty($instance->allowlatesubmissions)) {
            $candidates[] = (int)$instance->duedate;
        }
        return $candidates ? min($candidates) : 0;
    }

    /**
     * Whether a submission made at the given time is late.
     *
     * @param \stdClass $instance Activity record
     * @param int $time Submission time
     * @return bool
     */
    public static function is_late(\stdClass $instance, int $time): bool {
        return !empty($instance->duedate) && $time > (int)$instance->duedate;
    }
}
