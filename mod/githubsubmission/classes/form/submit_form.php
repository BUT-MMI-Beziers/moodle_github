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
 * Repository submission form.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\form;

use local_githubauth\github_api;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Repository submission form.
 *
 * Custom data:
 *  - cmid (int)
 *  - api (github_api) authenticated as the student
 *  - repositories (array) full_name => label, as returned by the API
 *  - submission (stdClass|false) existing submission
 *  - installurl (string|null) GitHub App installation page, to grant access to more repositories
 *
 * The repository and branch are verified against the GitHub API during validation;
 * the canonical values are then available through {@see get_resolved()}.
 */
class submit_form extends \moodleform {

    /** @var \stdClass|null Repository, branch and head commit resolved during validation */
    protected $resolved = null;

    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;
        $customdata = $this->_customdata;

        $mform->addElement('select', 'repository', get_string('selectrepository', 'githubsubmission'),
            ['' => get_string('chooserepository', 'githubsubmission')] + $customdata['repositories']);
        $mform->setType('repository', PARAM_TEXT);
        $mform->addRule('repository', get_string('error:repositorynotselected', 'githubsubmission'), 'required', null, 'client');
        if (!empty($customdata['installurl'])) {
            $mform->addElement('static', 'repositoryaccess', '',
                get_string('repositoryaccesshelp', 'local_githubauth', s($customdata['installurl'])));
        }

        $mform->addElement('text', 'branch', get_string('branch', 'githubsubmission'), ['size' => 40]);
        $mform->setType('branch', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('branch', 'branch', 'githubsubmission');

        $mform->addElement('hidden', 'id', $customdata['cmid']);
        $mform->setType('id', PARAM_INT);

        $submission = $customdata['submission'] ?? null;
        if ($submission) {
            $mform->setDefault('repository', $submission->repositoryowner . '/' . $submission->repositoryname);
            $mform->setDefault('branch', $submission->branch);
        }

        $this->add_action_buttons(true, get_string('submitrepository', 'githubsubmission'));
    }

    /**
     * Validate the choice against the GitHub API.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $this->resolved = null;

        $fullname = (string)($data['repository'] ?? '');
        // The select element accepts any value when it has no options: re-check explicitly.
        if ($fullname === '' || !array_key_exists($fullname, $this->_customdata['repositories'])) {
            $errors['repository'] = get_string('error:repositorynotselected', 'githubsubmission');
            return $errors;
        }

        $branch = trim((string)($data['branch'] ?? ''));
        if ($branch !== '' && !github_api::is_valid_branch_name($branch)) {
            $errors['branch'] = get_string('error:invalidbranch', 'githubsubmission');
            return $errors;
        }

        /** @var github_api $api */
        $api = $this->_customdata['api'];
        list($owner, $name) = explode('/', $fullname, 2);
        $repo = $api->get_repository($owner, $name);
        if (!$repo || empty($repo->owner->login) || empty($repo->name)) {
            $errors['repository'] = get_string('error:norepoaccess', 'githubsubmission');
            return $errors;
        }

        if ($branch === '') {
            $branch = (string)$repo->default_branch;
        }
        $branchinfo = $api->get_branch($repo->owner->login, $repo->name, $branch);
        if (!$branchinfo || empty($branchinfo->commit->sha)) {
            $errors['branch'] = get_string('error:branchnotfound', 'githubsubmission', s($branch));
            return $errors;
        }

        $this->resolved = (object)[
            'owner' => (string)$repo->owner->login,
            'repo' => (string)$repo->name,
            'branch' => (string)$branchinfo->name,
            'sha' => (string)$branchinfo->commit->sha,
        ];
        return $errors;
    }

    /**
     * Canonical repository data resolved during validation (only after get_data()).
     *
     * @return \stdClass|null Object with owner, repo, branch and sha
     */
    public function get_resolved(): ?\stdClass {
        return $this->resolved;
    }
}
