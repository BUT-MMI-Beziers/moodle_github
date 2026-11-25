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
 * Admin setting showing the result of the GitHub App configuration check.
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_githubauth\admin;

use local_githubauth\github_api;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');

/**
 * Read-only setting: checks the saved configuration against GitHub when the page is displayed.
 *
 * The check runs in output_html() only, so building the admin tree never calls GitHub.
 */
class setting_configcheck extends \admin_setting_description {

    /**
     * Render the check results.
     *
     * @param mixed $data
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = '') {
        global $OUTPUT;
        $html = '';
        foreach (github_api::check_configuration() as list($type, $identifier, $a)) {
            $html .= $OUTPUT->notification(get_string($identifier, 'local_githubauth', $a), $type, false);
        }
        $this->description = $html;
        return parent::output_html($data, $query);
    }
}
