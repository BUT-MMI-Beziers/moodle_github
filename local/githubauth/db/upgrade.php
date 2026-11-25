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
 * Upgrade script for local_githubauth
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade function for local_githubauth
 *
 * @param int $oldversion The old version of the plugin
 * @return bool
 */
function xmldb_local_githubauth_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2025111803) {
        // Define field installationid to be added to local_githubauth_tokens.
        $table = new xmldb_table('local_githubauth_tokens');
        $field = new xmldb_field('installationid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'scope');

        // Conditionally launch add field installationid.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Githubauth savepoint reached.
        upgrade_plugin_savepoint(true, 2025111803, 'local', 'githubauth');
    }

    if ($oldversion < 2025111804) {
        // Define field lastvalidated to be added to local_githubauth_tokens.
        $table = new xmldb_table('local_githubauth_tokens');
        $field = new xmldb_field('lastvalidated', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'installationid');

        // Conditionally launch add field lastvalidated.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Githubauth savepoint reached.
        upgrade_plugin_savepoint(true, 2025111804, 'local', 'githubauth');
    }

    if ($oldversion < 2025111907) {
        // Define field refreshtoken to be added to local_githubauth_tokens.
        $table = new xmldb_table('local_githubauth_tokens');
        $field = new xmldb_field('refreshtoken', XMLDB_TYPE_TEXT, null, null, null, null, null, 'lastvalidated');

        // Conditionally launch add field refreshtoken.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field expiresat to be added to local_githubauth_tokens.
        $field2 = new xmldb_field('expiresat', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'refreshtoken');

        // Conditionally launch add field expiresat.
        if (!$dbman->field_exists($table, $field2)) {
            $dbman->add_field($table, $field2);
        }

        // Githubauth savepoint reached.
        upgrade_plugin_savepoint(true, 2025111907, 'local', 'githubauth');
    }

    if ($oldversion < 2026110100) {
        // Encrypt existing access and refresh tokens at rest with the site key.
        // Prefixes written by \core\encryption (literal: METHOD_OPENSSL was removed from recent Moodle versions).
        $prefix = '~^(sodium|openssl-aes-256-ctr):~';
        $rs = $DB->get_recordset('local_githubauth_tokens', null, '', 'id, accesstoken, refreshtoken');
        foreach ($rs as $record) {
            $update = new stdClass();
            foreach (['accesstoken', 'refreshtoken'] as $field) {
                if ($record->$field !== null && $record->$field !== '' && !preg_match($prefix, $record->$field)) {
                    $update->$field = \core\encryption::encrypt($record->$field);
                }
            }
            if ((array)$update) {
                $update->id = $record->id;
                $DB->update_record('local_githubauth_tokens', $update);
            }
        }
        $rs->close();

        upgrade_plugin_savepoint(true, 2026110100, 'local', 'githubauth');
    }

    return true;
}
