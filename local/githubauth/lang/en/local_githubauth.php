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
 * Language strings for local_githubauth
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'GitHub Authentication';
$string['githubauth:manage'] = 'Manage GitHub authentication settings';
$string['githubauth:link'] = 'Link GitHub account';

// Settings
$string['settings'] = 'GitHub App Settings';
$string['clientid'] = 'GitHub App Client ID';
$string['clientid_desc'] = 'Enter your GitHub App Client ID';
$string['clientsecret'] = 'GitHub App Client Secret';
$string['clientsecret_desc'] = 'Enter your GitHub App Client Secret';
$string['githubappsetup'] = 'GitHub App Setup';
$string['githubappsetup_desc'] = 'To use this plugin, you need to create a GitHub App. <a href="https://github.com/settings/apps/new" target="_blank">Create a GitHub App here</a>.<br>
Authorization callback URL: <strong>{$a}</strong>';

// Account linking
$string['linkaccount'] = 'Link GitHub Account';
$string['unlinkaccount'] = 'Unlink GitHub Account';
$string['accountlinked'] = 'Your GitHub account is linked';
$string['accountnotlinked'] = 'Your GitHub account is not linked';
$string['githubusername'] = 'GitHub Username';
$string['linkgithub'] = 'Link your GitHub account to access repositories';
$string['linkedas'] = 'Linked as: {$a}';
$string['linksuccess'] = 'GitHub account linked successfully';
$string['linkerror'] = 'Error linking GitHub account';
$string['unlinksuccess'] = 'GitHub account unlinked successfully';

// Profile page
$string['linkgithubaccount'] = 'Link GitHub account';
$string['managegithubaccount'] = 'Manage GitHub account';
$string['githubaccountlinked'] = 'GitHub account (linked)';

// Errors
$string['error:noclientid'] = 'GitHub App Client ID not configured';
$string['error:noclientsecret'] = 'GitHub App Client Secret not configured';
$string['error:oauth'] = 'OAuth authentication failed';
$string['error:apiconnection'] = 'Could not connect to GitHub API';
