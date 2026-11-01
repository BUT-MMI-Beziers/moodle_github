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
 * Activity dates shown on the course page.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission;

use core\activity_dates;

defined('MOODLE_INTERNAL') || die();

/**
 * Exposes the opening, due and cut-off dates (read from the cached course module data).
 */
class dates extends activity_dates {

    /**
     * Dates to display.
     *
     * @return array
     */
    protected function get_dates(): array {
        $customdata = $this->cm->customdata;
        $dates = [];

        $opens = (int)($customdata['allowsubmissionsfromdate'] ?? 0);
        if ($opens) {
            $dates[] = [
                'dataid' => 'allowsubmissionsfromdate',
                'label' => get_string($opens > time() ? 'activitydate:opens' : 'activitydate:opened', 'mod_githubsubmission'),
                'timestamp' => $opens,
            ];
        }

        $due = (int)($customdata['duedate'] ?? 0);
        if ($due) {
            $dates[] = [
                'dataid' => 'duedate',
                'label' => get_string('activitydate:due', 'mod_githubsubmission'),
                'timestamp' => $due,
            ];
        }

        $cutoff = (int)($customdata['cutoffdate'] ?? 0);
        if ($cutoff) {
            $dates[] = [
                'dataid' => 'cutoffdate',
                'label' => get_string('activitydate:cutoff', 'mod_githubsubmission'),
                'timestamp' => $cutoff,
            ];
        }

        return $dates;
    }
}
