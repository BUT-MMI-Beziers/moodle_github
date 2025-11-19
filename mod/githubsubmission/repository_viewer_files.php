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
 * Repository viewer - Files tab
 *
 * This file is included by repository_viewer.php
 * Variables available: $api, $submission, $ref, $path, $cm, $userid
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Branch selector
$branches = $api->get_branches($submission->repositoryowner, $submission->repositoryname);
if ($branches) {
    echo html_writer::start_div('branch-selector', array('style' => 'margin-bottom: 20px;'));
    echo html_writer::tag('label', get_string('branch', 'githubsubmission') . ': ', array('style' => 'margin-right: 10px;'));
    echo html_writer::start_tag('select', array(
        'id' => 'branch-select',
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
        document.getElementById('branch-select').addEventListener('change', function() {
            var branch = this.value;
            var url = new URL(window.location.href);
            url.searchParams.set('ref', branch);
            url.searchParams.set('path', '');
            window.location.href = url.toString();
        });
    ");
}

// Breadcrumb navigation
echo html_writer::start_div('breadcrumb-nav', array('style' => 'margin-bottom: 15px;'));
$baseurl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
    'id' => $cm->id,
    'userid' => $userid,
    'tab' => 'files',
    'ref' => $ref
));
echo html_writer::link($baseurl, $submission->repositoryname, array('class' => 'breadcrumb-item'));

if (!empty($path)) {
    $pathparts = explode('/', $path);
    $currentpath = '';
    foreach ($pathparts as $part) {
        if (!empty($part)) {
            $currentpath .= ($currentpath ? '/' : '') . $part;
            $parturl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
                'id' => $cm->id,
                'userid' => $userid,
                'tab' => 'files',
                'ref' => $ref,
                'path' => $currentpath
            ));
            echo ' / ' . html_writer::link($parturl, $part, array('class' => 'breadcrumb-item'));
        }
    }
}
echo html_writer::end_div();

// Get directory/file content
$contents = $api->get_directory_contents($submission->repositoryowner, $submission->repositoryname, $path, $ref);

if ($contents === false) {
    echo $OUTPUT->notification(get_string('error:cannotloadrepository', 'githubsubmission'), 'error');
} else if (is_array($contents)) {
    // It's a directory - show file list
    echo html_writer::start_tag('table', array('class' => 'generaltable file-browser'));
    echo html_writer::start_tag('thead');
    echo html_writer::start_tag('tr');
    echo html_writer::tag('th', get_string('name'));
    echo html_writer::tag('th', get_string('type'));
    echo html_writer::tag('th', get_string('size'));
    echo html_writer::end_tag('tr');
    echo html_writer::end_tag('thead');
    echo html_writer::start_tag('tbody');

    // Sort: directories first, then files
    usort($contents, function($a, $b) {
        if ($a->type === $b->type) {
            return strcmp($a->name, $b->name);
        }
        return ($a->type === 'dir') ? -1 : 1;
    });

    foreach ($contents as $item) {
        echo html_writer::start_tag('tr');

        // Name column with link
        if ($item->type === 'dir') {
            $itemurl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
                'id' => $cm->id,
                'userid' => $userid,
                'tab' => 'files',
                'ref' => $ref,
                'path' => $item->path
            ));
            $icon = '📁 ';
            echo html_writer::tag('td', $icon . html_writer::link($itemurl, $item->name));
        } else {
            $itemurl = new moodle_url('/mod/githubsubmission/repository_viewer.php', array(
                'id' => $cm->id,
                'userid' => $userid,
                'tab' => 'files',
                'ref' => $ref,
                'path' => $item->path
            ));
            $icon = '📄 ';
            echo html_writer::tag('td', $icon . html_writer::link($itemurl, $item->name));
        }

        // Type column
        echo html_writer::tag('td', $item->type);

        // Size column
        if ($item->type === 'file' && isset($item->size)) {
            $size = $item->size;
            if ($size < 1024) {
                $sizestr = $size . ' B';
            } else if ($size < 1024 * 1024) {
                $sizestr = round($size / 1024, 1) . ' KB';
            } else {
                $sizestr = round($size / (1024 * 1024), 1) . ' MB';
            }
            echo html_writer::tag('td', $sizestr);
        } else {
            echo html_writer::tag('td', '-');
        }

        echo html_writer::end_tag('tr');
    }

    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');

} else if (is_object($contents) && isset($contents->type) && $contents->type === 'file') {
    // It's a file - show content
    echo html_writer::start_div('file-viewer');

    // File info
    echo html_writer::tag('h4', '📄 ' . basename($contents->name));

    $size = isset($contents->size) ? $contents->size : 0;
    if ($size < 1024) {
        $sizestr = $size . ' B';
    } else if ($size < 1024 * 1024) {
        $sizestr = round($size / 1024, 1) . ' KB';
    } else {
        $sizestr = round($size / (1024 * 1024), 1) . ' MB';
    }

    echo html_writer::tag('p', get_string('size') . ': ' . $sizestr, array('class' => 'text-muted'));

    // Download link
    if (isset($contents->download_url)) {
        echo html_writer::link($contents->download_url, get_string('download'),
            array('class' => 'btn btn-sm btn-secondary', 'target' => '_blank', 'style' => 'margin-bottom: 15px;'));
    }

    // File content (if not too large and text-based)
    if ($size < 1024 * 1024 && isset($contents->content)) { // Max 1MB
        $content = base64_decode($contents->content);

        // Try to detect if it's text
        if (mb_check_encoding($content, 'UTF-8') || mb_check_encoding($content, 'ASCII')) {
            // Detect language for syntax highlighting
            $extension = pathinfo($contents->name, PATHINFO_EXTENSION);
            $languagemap = array(
                'php' => 'php', 'js' => 'javascript', 'py' => 'python', 'java' => 'java',
                'html' => 'html', 'css' => 'css', 'sql' => 'sql', 'xml' => 'xml',
                'json' => 'json', 'md' => 'markdown', 'sh' => 'bash', 'yml' => 'yaml',
                'yaml' => 'yaml', 'c' => 'c', 'cpp' => 'cpp', 'cs' => 'csharp',
                'rb' => 'ruby', 'go' => 'go', 'rs' => 'rust', 'swift' => 'swift'
            );
            $language = isset($languagemap[$extension]) ? $languagemap[$extension] : 'plaintext';

            echo html_writer::start_tag('pre', array('style' => 'background: #f5f5f5; padding: 15px; border-radius: 5px; overflow-x: auto;'));
            echo html_writer::tag('code', htmlspecialchars($content), array('class' => 'language-' . $language));
            echo html_writer::end_tag('pre');
        } else {
            echo $OUTPUT->notification(get_string('binaryfile', 'githubsubmission'), 'info');
        }
    } else {
        echo $OUTPUT->notification(get_string('filetoolargetopreview', 'githubsubmission'), 'info');
    }

    echo html_writer::end_div();
}
