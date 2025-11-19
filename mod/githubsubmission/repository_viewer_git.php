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
 * Repository viewer - Git History tab
 *
 * This file is included by repository_viewer.php
 * Variables available: $api, $submission, $ref, $cm, $userid
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Get branches for selector
$branches = $api->get_branches($submission->repositoryowner, $submission->repositoryname);

if ($branches) {
    // Branch selector
    echo html_writer::start_div('branch-selector', array('style' => 'margin-bottom: 20px;'));
    echo html_writer::tag('label', get_string('branch', 'githubsubmission') . ': ', array('style' => 'margin-right: 10px;'));
    echo html_writer::start_tag('select', array(
        'id' => 'git-branch-select',
        'class' => 'custom-select',
        'style' => 'width: auto; display: inline-block;'
    ));
    foreach ($branches as $branch) {
        $selected = ($branch->name === $ref) ? 'selected' : '';
        echo html_writer::tag('option', $branch->name, array('value' => $branch->name, 'selected' => $selected));
    }
    echo html_writer::end_tag('select');
    echo html_writer::end_div();

    // JavaScript to handle branch change
    echo html_writer::script("
        document.getElementById('git-branch-select').addEventListener('change', function() {
            var branch = this.value;
            var url = new URL(window.location.href);
            url.searchParams.set('ref', branch);
            url.searchParams.set('tab', 'git');
            window.location.href = url.toString();
        });
    ");

    // Branch visualization
    echo html_writer::start_div('branches-overview', array('style' => 'margin-bottom: 30px;'));
    echo html_writer::tag('h4', get_string('branches', 'githubsubmission'));

    echo html_writer::start_tag('div', array('class' => 'branch-list', 'style' => 'display: flex; flex-wrap: wrap; gap: 10px;'));
    foreach ($branches as $branch) {
        $iscurrent = ($branch->name === $ref);
        $branchurl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
            'id' => $cm->id,
            'userid' => $userid,
            'tab' => 'git',
            'ref' => $branch->name
        ));
        $class = $iscurrent ? 'badge badge-primary' : 'badge badge-secondary';
        echo html_writer::link($branchurl, '🌿 ' . $branch->name, array(
            'class' => $class,
            'style' => 'padding: 8px 12px; text-decoration: none; font-size: 14px;'
        ));
    }
    echo html_writer::end_tag('div');
    echo html_writer::end_div();
}

// Get commits
$commits = $api->get_commits_with_graph($submission->repositoryowner, $submission->repositoryname, $ref, 50);

if ($commits === false) {
    echo $OUTPUT->notification(get_string('error:cannotloadcommits', 'githubsubmission'), 'error');
} else if (empty($commits)) {
    echo $OUTPUT->notification(get_string('nocommits', 'githubsubmission'), 'info');
} else {
    echo html_writer::tag('h4', get_string('commithistory', 'githubsubmission'));

    // Commits timeline
    echo html_writer::start_div('commits-timeline');

    foreach ($commits as $commit) {
        echo html_writer::start_div('commit-item', array(
            'style' => 'border-left: 3px solid #0366d6; padding-left: 15px; margin-bottom: 20px; position: relative;'
        ));

        // Commit indicator dot
        echo html_writer::div('', '', array(
            'style' => 'position: absolute; left: -7px; top: 5px; width: 11px; height: 11px; background: #0366d6; border-radius: 50%;'
        ));

        // Commit SHA (short)
        $shortsha = substr($commit->sha, 0, 7);
        $commiturl = $submission->repositoryurl . '/commit/' . $commit->sha;
        echo html_writer::tag('h5',
            html_writer::link($commiturl, $shortsha, array('target' => '_blank', 'class' => 'commit-sha')) . ' ' .
            html_writer::span(htmlspecialchars($commit->commit->message), 'commit-message'),
            array('style' => 'margin-bottom: 5px;')
        );

        // Commit author and date
        $authorname = isset($commit->commit->author->name) ? $commit->commit->author->name : 'Unknown';
        $authordate = isset($commit->commit->author->date) ? $commit->commit->author->date : '';

        if ($authordate) {
            $timestamp = strtotime($authordate);
            $datestr = userdate($timestamp, get_string('strftimedatetimeshort'));
        } else {
            $datestr = 'Unknown date';
        }

        echo html_writer::div(
            html_writer::span('👤 ' . htmlspecialchars($authorname), 'commit-author') . ' • ' .
            html_writer::span('🕐 ' . $datestr, 'commit-date'),
            'commit-meta',
            array('style' => 'color: #666; font-size: 14px;')
        );

        // Commit stats
        if (isset($commit->stats)) {
            $additions = isset($commit->stats->additions) ? $commit->stats->additions : 0;
            $deletions = isset($commit->stats->deletions) ? $commit->stats->deletions : 0;
            echo html_writer::div(
                html_writer::span("+{$additions}", '', array('style' => 'color: #28a745; margin-right: 10px;')) .
                html_writer::span("-{$deletions}", '', array('style' => 'color: #d73a49;')),
                'commit-stats',
                array('style' => 'font-size: 12px; margin-top: 5px;')
            );
        }

        // Files changed (if available)
        if (isset($commit->files) && is_array($commit->files) && count($commit->files) > 0) {
            echo html_writer::start_div('commit-files', array('style' => 'margin-top: 10px; font-size: 13px;'));
            echo html_writer::tag('strong', get_string('fileschanged', 'githubsubmission') . ': ' . count($commit->files));

            // Show first 5 files
            $fileslimit = array_slice($commit->files, 0, 5);
            echo html_writer::start_tag('ul', array('style' => 'margin: 5px 0 0 20px; padding: 0;'));
            foreach ($fileslimit as $file) {
                $statusicon = '📝';
                if (isset($file->status)) {
                    if ($file->status === 'added') {
                        $statusicon = '➕';
                    } else if ($file->status === 'removed') {
                        $statusicon = '➖';
                    } else if ($file->status === 'renamed') {
                        $statusicon = '🔄';
                    }
                }
                echo html_writer::tag('li', $statusicon . ' ' . htmlspecialchars($file->filename),
                    array('style' => 'list-style: none;'));
            }
            echo html_writer::end_tag('ul');

            if (count($commit->files) > 5) {
                echo html_writer::tag('p', '... ' . get_string('andmore', 'githubsubmission', count($commit->files) - 5),
                    array('style' => 'margin: 5px 0 0 20px; color: #666; font-style: italic;'));
            }
            echo html_writer::end_div();
        }

        echo html_writer::end_div(); // commit-item
    }

    echo html_writer::end_div(); // commits-timeline
}
