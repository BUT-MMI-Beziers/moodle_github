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

    // Add git graph visualization styles and script
    echo html_writer::tag('style', '
        .git-graph-container {
            display: flex;
            margin: 20px 0;
        }
        .git-graph-canvas {
            flex-shrink: 0;
            margin-right: 10px;
        }
        .git-graph-commits {
            flex-grow: 1;
        }
        .commit-row {
            min-height: 50px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #e1e4e8;
            padding: 10px 0;
        }
        .commit-row:hover {
            background-color: #f6f8fa;
        }
        .commit-content {
            flex-grow: 1;
        }
        .commit-sha-link {
            font-family: monospace;
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 3px;
            text-decoration: none;
            margin-right: 8px;
        }
        .commit-message {
            font-weight: 500;
            color: #24292e;
        }
        .commit-meta {
            color: #586069;
            font-size: 12px;
            margin-top: 4px;
        }
        .commit-stats {
            font-size: 11px;
            margin-top: 4px;
        }
        .additions { color: #28a745; }
        .deletions { color: #d73a49; }
    ');

    // Prepare commit data for JavaScript
    $commitdata = array();
    foreach ($commits as $commit) {
        $commitdata[] = array(
            'sha' => $commit->sha,
            'shortsha' => substr($commit->sha, 0, 7),
            'message' => $commit->commit->message ?? '',
            'author' => $commit->commit->author->name ?? 'Unknown',
            'date' => isset($commit->commit->author->date) ? strtotime($commit->commit->author->date) : 0,
            'url' => $submission->repositoryurl . '/commit/' . $commit->sha,
            'parents' => array_map(function($p) { return $p->sha; }, $commit->parents ?? array()),
            'stats' => isset($commit->stats) ? array(
                'additions' => $commit->stats->additions ?? 0,
                'deletions' => $commit->stats->deletions ?? 0
            ) : null
        );
    }
    $commitjson = json_encode($commitdata);

    // Commits with graph visualization
    echo html_writer::start_div('git-graph-container');

    // Canvas for git graph
    echo html_writer::tag('canvas', '', array(
        'id' => 'git-graph-canvas',
        'class' => 'git-graph-canvas',
        'width' => '80',
        'height' => count($commits) * 50
    ));

    // Commits list
    echo html_writer::start_div('git-graph-commits', array('id' => 'commits-list'));
    echo html_writer::end_div();

    echo html_writer::end_div(); // git-graph-container

    // JavaScript for git graph rendering
    echo html_writer::script("
    (function() {
        const commits = {$commitjson};
        const canvas = document.getElementById('git-graph-canvas');
        const ctx = canvas.getContext('2d');
        const commitsList = document.getElementById('commits-list');

        // Git graph configuration
        const ROW_HEIGHT = 50;
        const COL_WIDTH = 20;
        const DOT_RADIUS = 4;

        // Color palette for branches
        const COLORS = ['#0366d6', '#28a745', '#d73a49', '#6f42c1', '#e36209', '#0598d1', '#d876e3'];

        // Build commit graph structure
        const commitMap = new Map();
        const lanes = [];

        commits.forEach((commit, index) => {
            commit.index = index;
            commit.lane = -1;
            commitMap.set(commit.sha, commit);
        });

        // Assign lanes to commits
        commits.forEach(commit => {
            // Find available lane
            let lane = 0;
            while (lane < lanes.length && lanes[lane] !== null) {
                lane++;
            }
            if (lane >= lanes.length) {
                lanes.push(null);
            }

            commit.lane = lane;
            commit.color = COLORS[lane % COLORS.length];
            lanes[lane] = commit.sha;

            // Clear lane if this commit has no children
            const hasChildren = commits.some(c =>
                c.parents.includes(commit.sha) && c.index > commit.index
            );
            if (!hasChildren) {
                lanes[lane] = null;
            }
        });

        // Draw graph
        commits.forEach((commit, index) => {
            const x = commit.lane * COL_WIDTH + 15;
            const y = index * ROW_HEIGHT + 25;

            // Draw lines to parents
            commit.parents.forEach(parentSha => {
                const parent = commitMap.get(parentSha);
                if (parent && parent.index > index) {
                    const parentX = parent.lane * COL_WIDTH + 15;
                    const parentY = parent.index * ROW_HEIGHT + 25;

                    ctx.strokeStyle = commit.color;
                    ctx.lineWidth = 2;
                    ctx.beginPath();
                    ctx.moveTo(x, y);

                    // Draw curved line for better visualization
                    if (Math.abs(parentX - x) > 5) {
                        const midY = (y + parentY) / 2;
                        ctx.bezierCurveTo(x, midY, parentX, midY, parentX, parentY);
                    } else {
                        ctx.lineTo(parentX, parentY);
                    }
                    ctx.stroke();
                }
            });

            // Draw commit dot
            ctx.fillStyle = commit.color;
            ctx.beginPath();
            ctx.arc(x, y, DOT_RADIUS, 0, 2 * Math.PI);
            ctx.fill();
            ctx.strokeStyle = '#fff';
            ctx.lineWidth = 2;
            ctx.stroke();
        });

        // Render commit list
        commits.forEach(commit => {
            const row = document.createElement('div');
            row.className = 'commit-row';

            const content = document.createElement('div');
            content.className = 'commit-content';

            const titleLine = document.createElement('div');
            const shaLink = document.createElement('a');
            shaLink.href = commit.url;
            shaLink.target = '_blank';
            shaLink.className = 'commit-sha-link';
            shaLink.textContent = commit.shortsha;
            titleLine.appendChild(shaLink);

            const message = document.createElement('span');
            message.className = 'commit-message';
            message.textContent = commit.message.split('\\n')[0]; // First line only
            titleLine.appendChild(message);

            content.appendChild(titleLine);

            const meta = document.createElement('div');
            meta.className = 'commit-meta';
            const date = new Date(commit.date * 1000);
            meta.textContent = '👤 ' + commit.author + ' • 🕐 ' + date.toLocaleString();
            content.appendChild(meta);

            if (commit.stats) {
                const stats = document.createElement('div');
                stats.className = 'commit-stats';
                stats.innerHTML = '<span class=\"additions\">+' + commit.stats.additions + '</span> ' +
                                '<span class=\"deletions\">-' + commit.stats.deletions + '</span>';
                content.appendChild(stats);
            }

            row.appendChild(content);
            commitsList.appendChild(row);
        });
    })();
    ");

    // Old commits timeline (now removed in favor of git graph)
    echo html_writer::start_div('commits-timeline', array('style' => 'display:none;'));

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
