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
 * Admin setting for the GitHub App Client ID.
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
 * Text setting that trims the Client ID and refuses values that cannot be one.
 *
 * A wrong Client ID only shows up later as a GitHub 404 page when a user links an account.
 */
class setting_clientid extends \admin_setting_configtext {

    /**
     * Save the trimmed value.
     *
     * @param mixed $data
     * @return string Empty string on success, error message otherwise
     */
    public function write_setting($data) {
        return parent::write_setting(is_string($data) ? trim($data) : $data);
    }

    /**
     * Validate the value.
     *
     * @param mixed $data
     * @return bool|string True if valid, error message otherwise
     */
    public function validate($data) {
        $result = parent::validate($data);
        if ($result !== true) {
            return $result;
        }
        $problem = github_api::client_id_problem((string)$data);
        return $problem === null ? true : get_string($problem, 'local_githubauth');
    }
}
