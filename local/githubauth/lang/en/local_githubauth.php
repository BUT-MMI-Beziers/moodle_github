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
$string['appslug'] = 'GitHub App Slug';
$string['appslug_desc'] = 'Enter your GitHub App slug (the URL-friendly name of your app). This allows users to customize repository selection during installation. Leave empty to use legacy OAuth flow.';
$string['clientid'] = 'GitHub App Client ID';
$string['clientid_desc'] = 'Enter your GitHub App Client ID';
$string['clientsecret'] = 'GitHub App Client Secret';
$string['clientsecret_desc'] = 'Enter your GitHub App Client Secret';
$string['githubappsetup'] = 'GitHub App Setup';
$string['githubappsetup_desc'] = 'To use this plugin, you need to create a GitHub App. <a href="https://github.com/settings/apps/new" target="_blank">Create a GitHub App here</a>.<br>
<strong>Authorization callback URL:</strong> {$a}<br>
<strong>Required permissions:</strong> Repository contents (read), User email (read)<br>
After creating the app, enter the App Slug (from the app URL), Client ID, and Client Secret below.';

// Account linking
$string['linkaccount'] = 'Install GitHub App';
$string['unlinkaccount'] = 'Disconnect GitHub account';
$string['accountlinked'] = 'GitHub App is installed and connected to your account';
$string['accountnotlinked'] = 'GitHub App is not installed';
$string['githubusername'] = 'GitHub Username';
$string['linkgithub'] = 'Install the GitHub App to grant access to your repositories. You can customize which repositories to share during installation.';
$string['linkedas'] = 'Connected as: {$a}';
$string['linksuccess'] = 'GitHub App installed and linked successfully';
$string['linkerror'] = 'Error installing GitHub App';
$string['unlinksuccess'] = 'Your GitHub account has been disconnected from Moodle';

// User preferences page
$string['linkgithubaccount'] = 'Install GitHub App';
$string['managegithubaccount'] = 'Manage GitHub App';
$string['githubaccountlinked'] = 'GitHub App (installed)';

// GitHub profile display
$string['viewongithub'] = 'View on GitHub';
$string['configureapp'] = 'Configure App';
$string['publicrepos'] = '{$a} public repositories';

// Errors
$string['error:noclientid'] = 'GitHub App Client ID not configured';
$string['error:noclientsecret'] = 'GitHub App Client Secret not configured';
$string['error:oauth'] = 'OAuth authentication failed';
$string['error:apiconnection'] = 'Could not connect to GitHub API';
$string['error:tokeninvalid'] = 'Your GitHub token is no longer valid. Please reconnect your GitHub account.';
$string['error:notlinked'] = 'You need to install and link the GitHub App first.';
$string['appuninstalled'] = 'Your GitHub authorisation is no longer valid (the app was uninstalled or access was revoked). Please link your account again.';

// Token validation
$string['tokenvalidated'] = 'GitHub token validated successfully';
$string['tokenvalidation'] = 'Validating GitHub token...';

$string['unlinkconfirm'] = 'Disconnect your GitHub account from Moodle? Teachers will no longer be able to browse or download the repositories you submitted until you link it again.';

// Privacy.
$string['privacy:metadata:tokens'] = 'GitHub authorisation of the user, used to access the repositories they submit.';
$string['privacy:metadata:tokens:userid'] = 'The ID of the Moodle user.';
$string['privacy:metadata:tokens:githubusername'] = 'The GitHub login of the user.';
$string['privacy:metadata:tokens:accesstoken'] = 'The GitHub access token (encrypted).';
$string['privacy:metadata:tokens:refreshtoken'] = 'The GitHub refresh token (encrypted).';
$string['privacy:metadata:tokens:scope'] = 'The permissions granted to the application.';
$string['privacy:metadata:tokens:installationid'] = 'The GitHub App installation ID.';
$string['privacy:metadata:tokens:timecreated'] = 'The time the account was linked.';
$string['privacy:metadata:tokens:timemodified'] = 'The time the authorisation was last updated.';
$string['privacy:metadata:github'] = 'The plugin calls the GitHub API on behalf of the user to list and read their repositories.';
$string['privacy:metadata:github:accesstoken'] = 'The access token is sent to GitHub to authenticate each request.';
