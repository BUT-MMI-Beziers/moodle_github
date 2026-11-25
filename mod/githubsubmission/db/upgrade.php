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
 * Database upgrade script
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade the githubsubmission module
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_githubsubmission_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2025111901) {
        // Define field allowsubmissionsfromdate to be added to githubsubmission.
        $table = new xmldb_table('githubsubmission');
        $field = new xmldb_field('allowsubmissionsfromdate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'grade');

        // Conditionally launch add field allowsubmissionsfromdate.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Githubsubmission savepoint reached.
        upgrade_mod_savepoint(true, 2025111901, 'githubsubmission');
    }

    if ($oldversion < 2026110100) {
        // The completion rule was offered in the form but never persisted.
        $table = new xmldb_table('githubsubmission');
        $field = new xmldb_field('completionsubmit', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0',
            'allowlatesubmissions');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Rebuild repository URLs from the validated owner/name so that no user supplied URL is kept.
        $rs = $DB->get_recordset('githubsubmission_subs', null, '', 'id, repositoryowner, repositoryname, repositoryurl');
        foreach ($rs as $sub) {
            $url = \mod_githubsubmission\local\github_links::repository($sub->repositoryowner, $sub->repositoryname);
            $url = $url ?? '';
            if ($url !== $sub->repositoryurl) {
                $DB->set_field('githubsubmission_subs', 'repositoryurl', $url, ['id' => $sub->id]);
            }
        }
        $rs->close();

        upgrade_mod_savepoint(true, 2026110100, 'githubsubmission');
    }

    return true;
}
