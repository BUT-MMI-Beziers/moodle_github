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
 * GitHub account linking page.
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_githubauth\github_api;
use local_githubauth\oauth_session;
use local_githubauth\token_manager;

require_login(null, false);
if (isguestuser()) {
    throw new \moodle_exception('noguest');
}
require_capability('local/githubauth:link', context_system::instance());

$action = optional_param('action', '', PARAM_ALPHA);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

$pageurl = new moodle_url('/local/githubauth/link.php');
$PAGE->set_context(context_user::instance($USER->id));
$PAGE->set_url($pageurl);
$PAGE->set_title(get_string('linkaccount', 'local_githubauth'));
$PAGE->set_heading(get_string('linkaccount', 'local_githubauth'));
$PAGE->set_pagelayout('standard');

if (!github_api::is_configured()) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('error:noclientid', 'local_githubauth'), 'error');
    echo $OUTPUT->footer();
    exit;
}

if ($action === 'unlink') {
    require_sesskey();
    token_manager::delete_token((int)$USER->id, true);
    redirect($pageurl, get_string('unlinksuccess', 'local_githubauth'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$hadtoken = token_manager::is_linked((int)$USER->id);
$token = token_manager::get_valid_token((int)$USER->id);

if ($returnurl !== '') {
    if ($token) {
        // Already linked: nothing to do here, go back to where the user came from.
        redirect(new moodle_url($returnurl));
    }
    // Coming from an activity: skip this page and go straight to GitHub. The OAuth authorisation
    // always redirects back (the installation page does not when the app is already installed);
    // the callback sends the user to the installation page if the app is installed nowhere.
    oauth_session::clear();
    oauth_session::set_return_url($returnurl);
    redirect(github_api::get_oauth_authorize_url(oauth_session::new_state()));
}

echo $OUTPUT->header();

if ($hadtoken && !$token) {
    echo $OUTPUT->notification(get_string('appuninstalled', 'local_githubauth'), 'warning');
}

if ($token) {
    $api = new github_api($token->accesstoken);
    $githubuser = $api->get_user();
    $login = ($githubuser && !empty($githubuser->login)) ? (string)$githubuser->login : (string)$token->githubusername;
    $profileurl = github_api::is_valid_owner($login) ? github_api::WEB_BASE . '/' . rawurlencode($login) : null;

    echo html_writer::start_div('card mb-3');
    echo html_writer::start_div('card-body');
    echo html_writer::start_div('d-flex align-items-center mb-3');

    $avatar = $githubuser ? clean_param((string)($githubuser->avatar_url ?? ''), PARAM_URL) : '';
    if (strpos($avatar, 'https://') === 0) {
        echo html_writer::img($avatar, $login, ['class' => 'rounded-circle mr-3 me-3', 'width' => 80, 'height' => 80]);
    }

    echo html_writer::start_div('flex-grow-1');
    $displayname = ($githubuser && !empty($githubuser->name)) ? (string)$githubuser->name : $login;
    echo html_writer::tag('h4', s($displayname), ['class' => 'mb-1']);
    echo html_writer::tag('p', '@' . s($login), ['class' => 'text-muted mb-1']);
    if ($githubuser && !empty($githubuser->bio)) {
        echo html_writer::tag('p', s($githubuser->bio), ['class' => 'mb-0']);
    }
    echo html_writer::end_div();
    echo html_writer::end_div();

    $infoitems = [];
    if ($githubuser && !empty($githubuser->location)) {
        $infoitems[] = s($githubuser->location);
    }
    if ($githubuser && !empty($githubuser->company)) {
        $infoitems[] = s($githubuser->company);
    }
    if ($githubuser && !empty($githubuser->public_repos)) {
        $infoitems[] = get_string('publicrepos', 'local_githubauth', (int)$githubuser->public_repos);
    }
    if ($infoitems) {
        echo html_writer::div(implode(' · ', $infoitems), 'text-muted mb-3');
    }

    echo html_writer::start_div('mt-3');
    if ($profileurl) {
        echo html_writer::link($profileurl, get_string('viewongithub', 'local_githubauth'),
            ['class' => 'btn btn-secondary mr-2 me-2', 'target' => '_blank', 'rel' => 'noopener noreferrer']);
    }
    $installationsurl = github_api::WEB_BASE . '/settings/installations';
    if (!empty($token->installationid)) {
        $installationsurl .= '/' . (int)$token->installationid;
    }
    echo html_writer::link($installationsurl, get_string('configureapp', 'local_githubauth'),
        ['class' => 'btn btn-secondary mr-2 me-2', 'target' => '_blank', 'rel' => 'noopener noreferrer']);

    $unlinkbutton = new single_button(new moodle_url($pageurl, ['action' => 'unlink']),
        get_string('unlinkaccount', 'local_githubauth'), 'post');
    $unlinkbutton->add_confirm_action(get_string('unlinkconfirm', 'local_githubauth'));
    echo $OUTPUT->render($unlinkbutton);
    echo html_writer::end_div();

    echo html_writer::end_div();
    echo html_writer::end_div();

    echo $OUTPUT->notification(get_string('accountlinked', 'local_githubauth'), 'success');

    // Private repositories are only reachable through an installation of the app covering them.
    $installurl = github_api::get_installation_url();
    if ($installurl !== null) {
        $installations = $api->get_installations();
        if ($installations === []) {
            echo $OUTPUT->notification(get_string('appnotinstalled', 'local_githubauth'), 'warning');
            echo html_writer::link($installurl, get_string('installapp', 'local_githubauth'),
                ['class' => 'btn btn-primary', 'target' => '_blank', 'rel' => 'noopener noreferrer']);
        } else if (is_array($installations)) {
            echo html_writer::tag('p', get_string('repositoryaccesshelp', 'local_githubauth', $installurl),
                ['class' => 'text-muted']);
        }
    }
} else {
    echo html_writer::tag('p', get_string('accountnotlinked', 'local_githubauth'));
    echo html_writer::tag('p', get_string('linkgithub', 'local_githubauth'));

    oauth_session::clear();
    $authurl = github_api::get_oauth_authorize_url(oauth_session::new_state());
    echo $OUTPUT->single_button(new moodle_url($authurl), get_string('linkaccount', 'local_githubauth'), 'get');
}

echo $OUTPUT->footer();
