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
$string['clientid_desc'] = 'Shown at the top of the GitHub App settings page (General, About section): 20 characters starting with "Iv", for example Iv23li… It is neither the App ID (a number) nor a client secret.';
$string['clientsecret'] = 'GitHub App Client Secret';
$string['clientsecret_desc'] = 'Enter your GitHub App Client Secret';
$string['configcheck'] = 'Configuration check';
$string['configcheck:incomplete'] = 'Enter the Client ID and a client secret of the GitHub App.';
$string['configcheck:legacy'] = 'No app slug: the plugin behaves as a legacy OAuth App, and the configuration cannot be checked against GitHub.';
$string['configcheck:unreachable'] = 'The configuration could not be checked: GitHub did not answer.';
$string['configcheck:notfound'] = 'GitHub knows no public app with the slug "{$a}". Either the slug is wrong (copy it from the public link of the app, github.com/apps/&lt;slug&gt;), or the app is private: only its owner account can install it, and students get a GitHub 404 page after linking their account. To make it public: app settings, Advanced, Make public.';
$string['configcheck:clientidmismatch'] = 'The Client ID does not belong to the app "{$a}": copy it from the top of the app settings page.';
$string['configcheck:nocontents'] = 'The app "{$a}" has no "Contents" repository permission: private repositories cannot be read. Set Contents to Read-only in the app permissions.';
$string['configcheck:ok'] = 'GitHub App "{$a->name}" (owner: {$a->owner}) found: it is public and the Client ID matches.';
$string['githubappsetup'] = 'GitHub App Setup';
$string['githubappsetup_desc'] = 'Create a GitHub App (<a href="https://github.com/settings/apps/new" target="_blank">github.com/settings/apps/new</a>) with:<ul><li><strong>Callback URL:</strong> {$a}</li><li><strong>Request user authorization (OAuth) during installation:</strong> checked</li><li><strong>Repository permissions:</strong> Contents: Read-only (Metadata: Read-only is added automatically)</li><li><strong>Where can this GitHub App be installed?</strong> Any account</li></ul>Then enter the app slug (from the app URL), the Client ID and a client secret below. A student\'s token only reaches the repositories covered by their installation of the app: students choose them when they install the app, and can change them later.';

// Account linking
$string['linkaccount'] = 'Link GitHub account';
$string['unlinkaccount'] = 'Disconnect GitHub account';
$string['accountlinked'] = 'Your GitHub account is linked';
$string['accountnotlinked'] = 'Your GitHub account is not linked';
$string['githubusername'] = 'GitHub Username';
$string['linkgithub'] = 'Link your GitHub account so that you can submit repositories and your teachers can review them. For private repositories, the GitHub App must also have access to them: you choose which repositories on GitHub.';
$string['linkedas'] = 'Connected as: {$a}';
$string['linksuccess'] = 'GitHub account linked';
$string['linkerror'] = 'The GitHub account could not be linked';
$string['unlinksuccess'] = 'Your GitHub account has been disconnected from Moodle';

// User preferences page
$string['linkgithubaccount'] = 'Link GitHub account';
$string['managegithubaccount'] = 'GitHub account';
$string['githubaccountlinked'] = 'GitHub App (installed)';

// GitHub profile display
$string['viewongithub'] = 'View on GitHub';
$string['configureapp'] = 'Repository access';
$string['publicrepos'] = '{$a} public repositories';

// Errors
$string['error:noclientid'] = 'GitHub App Client ID not configured';
$string['error:clientidinvalid'] = 'A GitHub Client ID only contains letters, digits, dots, dashes and underscores.';
$string['error:clientidlookslikesecret'] = 'This looks like a client secret or a token, not a Client ID. The Client ID is shown at the top of the GitHub App settings page (General, About section): 20 characters starting with "Iv".';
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
$string['appnotinstalled'] = 'The GitHub App is not installed on your account yet: Moodle cannot see your private repositories. Install it and choose the repositories you want to submit.';
$string['installapp'] = 'Install the GitHub App';
$string['repositoryaccesshelp'] = 'A repository is missing or private? <a href="{$a}" target="_blank" rel="noopener noreferrer">Choose the repositories the GitHub App can access</a>.';
