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
 * Settings for local_githubauth
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_githubauth', get_string('pluginname', 'local_githubauth'));

    // GitHub App setup instructions
    $callbackurl = new moodle_url('/local/githubauth/callback.php');
    $settings->add(new admin_setting_heading(
        'local_githubauth/githubappsetup',
        get_string('githubappsetup', 'local_githubauth'),
        get_string('githubappsetup_desc', 'local_githubauth', $callbackurl->out(false))
    ));

    // Saved values checked against GitHub (only when this page is displayed).
    $settings->add(new \local_githubauth\admin\setting_configcheck(
        'local_githubauth/configcheck',
        get_string('configcheck', 'local_githubauth'),
        ''
    ));

    // App Slug
    $settings->add(new admin_setting_configtext(
        'local_githubauth/appslug',
        get_string('appslug', 'local_githubauth'),
        get_string('appslug_desc', 'local_githubauth'),
        '',
        PARAM_ALPHANUMEXT
    ));

    // Client ID
    $settings->add(new \local_githubauth\admin\setting_clientid(
        'local_githubauth/clientid',
        get_string('clientid', 'local_githubauth'),
        get_string('clientid_desc', 'local_githubauth'),
        '',
        PARAM_TEXT
    ));

    // Client Secret
    $settings->add(new admin_setting_configpasswordunmask(
        'local_githubauth/clientsecret',
        get_string('clientsecret', 'local_githubauth'),
        get_string('clientsecret_desc', 'local_githubauth'),
        ''
    ));

    $ADMIN->add('localplugins', $settings);
}
