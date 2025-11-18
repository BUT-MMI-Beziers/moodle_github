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
 * Repository submission form
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_githubauth\token_manager;

/**
 * Repository submission form
 */
class mod_githubsubmission_submit_form extends moodleform {

    /**
     * Define the form
     */
    public function definition() {
        global $USER;

        $mform = $this->_form;
        $customdata = $this->_customdata;

        // Get user's repositories
        $api = token_manager::get_api_for_user($USER->id);
        $repositories = array();

        if ($api) {
            $repos = $api->get_user_repositories('all', 'updated', 100);
            if (is_array($repos)) {
                foreach ($repos as $repo) {
                    $repositories[$repo->html_url] = $repo->full_name . ' (' .
                        ($repo->private ? get_string('private', 'githubsubmission') : get_string('public', 'githubsubmission')) . ')';
                }
            }
        }

        // Repository selection
        $mform->addElement('select', 'repositoryurl', get_string('selectrepository', 'githubsubmission'), $repositories);
        $mform->addRule('repositoryurl', get_string('error:repositorynotselected', 'githubsubmission'), 'required', null, 'client');

        // Branch name (text input for now - could be enhanced with AJAX to load branches)
        $mform->addElement('text', 'branch', get_string('branch', 'githubsubmission'));
        $mform->setType('branch', PARAM_TEXT);
        $mform->setDefault('branch', 'main');
        $mform->addRule('branch', get_string('error:branchnotselected', 'githubsubmission'), 'required', null, 'client');

        // Hidden fields
        $mform->addElement('hidden', 'id', $customdata['cmid']);
        $mform->setType('id', PARAM_INT);

        // Set defaults from existing submission
        if (!empty($customdata['submission'])) {
            $submission = $customdata['submission'];
            $mform->setDefault('repositoryurl', $submission->repositoryurl);
            $mform->setDefault('branch', $submission->branch);
        }

        // Action buttons
        $this->add_action_buttons(true, get_string('submitrepository', 'githubsubmission'));
    }

    /**
     * Validation
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // Validate repository URL format
        if (!empty($data['repositoryurl'])) {
            if (!preg_match('#github\.com/[^/]+/[^/]+#', $data['repositoryurl'])) {
                $errors['repositoryurl'] = get_string('error:invalidrepo', 'githubsubmission');
            }
        }

        return $errors;
    }
}
