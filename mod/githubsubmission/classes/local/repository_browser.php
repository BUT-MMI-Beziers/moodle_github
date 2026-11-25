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
 * Repository browser (files and history) used by the teacher's repository viewer.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\local;

use html_writer;
use local_githubauth\github_api;

defined('MOODLE_INTERNAL') || die();

/**
 * Renders the content of a submitted repository at a given ref.
 *
 * By default the ref is the commit recorded at submission time, so that what the teacher
 * reviews is what was submitted, not what was pushed afterwards. File names, branch names and
 * commit messages are attacker controlled (a student can name a file "<img onerror=...>"):
 * everything is escaped.
 */
class repository_browser {

    /** @var int Maximum size of a previewed file (bytes) */
    const MAX_PREVIEW_SIZE = 1048576;

    /** @var int Number of commits shown in the history */
    const HISTORY_LENGTH = 50;

    /** @var github_api */
    private $api;

    /** @var \stdClass Submission record */
    private $submission;

    /** @var \moodle_url Viewer URL with the id and userid parameters */
    private $baseurl;

    /** @var string Current ref (commit SHA or branch name) */
    private $ref;

    /** @var \stdClass|null Repository details, once check_access() succeeded */
    private $repository = null;

    /**
     * Constructor.
     *
     * @param github_api $api Client authenticated as the student
     * @param \stdClass $submission
     * @param \moodle_url $baseurl
     * @param string $requestedref Ref requested in the URL ('' for the submitted commit)
     */
    public function __construct(github_api $api, \stdClass $submission, \moodle_url $baseurl, string $requestedref) {
        $this->api = $api;
        $this->submission = $submission;
        $this->baseurl = $baseurl;
        $this->ref = self::normalise_ref($submission, $requestedref);
    }

    /**
     * Validate a requested ref, falling back to the submitted commit (or branch).
     *
     * @param \stdClass $submission
     * @param string $requested
     * @return string
     */
    public static function normalise_ref(\stdClass $submission, string $requested): string {
        if ($requested !== '' && (github_api::is_valid_sha($requested) || github_api::is_valid_branch_name($requested))) {
            return $requested;
        }
        return self::submitted_ref($submission);
    }

    /**
     * Ref of the submitted state.
     *
     * @param \stdClass $submission
     * @return string
     */
    public static function submitted_ref(\stdClass $submission): string {
        return github_api::is_valid_sha((string)$submission->commitsha) ? $submission->commitsha : $submission->branch;
    }

    /**
     * Normalise a path coming from the URL (no empty, "." or ".." segments, no control characters).
     *
     * @param string $path
     * @return string
     */
    public static function normalise_path(string $path): string {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
            if ($part === '' || $part === '.' || $part === '..' || preg_match('/[\x00-\x1f\x7f]/', $part)) {
                continue;
            }
            $parts[] = $part;
        }
        return implode('/', $parts);
    }

    /**
     * Check that the student's authorisation can read the submitted repository.
     *
     * A user token of a GitHub App only reaches repositories that both the user and the app
     * installation can access: a repository removed from the installation (or deleted, renamed)
     * answers 404 although the token itself is still valid.
     *
     * @return string|null Null when readable, otherwise the id of a string explaining why not
     */
    public function check_access(): ?string {
        $repository = $this->api->get_repository($this->submission->repositoryowner, $this->submission->repositoryname);
        if ($repository) {
            $this->repository = $repository;
            return null;
        }
        switch ($this->api->get_last_http_code()) {
            case 401:
                return 'error:clone:tokenrejected';
            case 404:
                return 'error:clone:notaccessible';
            default:
                return 'error:githubunavailable';
        }
    }

    /**
     * Whether the repository is private (null when unknown).
     *
     * @return bool|null
     */
    public function is_private(): ?bool {
        return $this->repository ? !empty($this->repository->private) : null;
    }

    /**
     * Current ref.
     *
     * @return string
     */
    public function get_ref(): string {
        return $this->ref;
    }

    /**
     * Whether the current ref is the submitted state.
     *
     * @return bool
     */
    public function is_submitted_ref(): bool {
        return $this->ref === self::submitted_ref($this->submission);
    }

    /**
     * URL of the viewer with extra parameters.
     *
     * @param array $params
     * @return \moodle_url
     */
    public function url(array $params): \moodle_url {
        return new \moodle_url($this->baseurl, $params + ['ref' => $this->ref]);
    }

    /**
     * Ref selector (submitted commit + live branches) and an explanation banner.
     *
     * @param string $tab Current tab
     * @return string
     */
    public function render_ref_selector(string $tab): string {
        global $OUTPUT;

        // The core single_select template prints option labels unescaped ({{{name}}}): escape them here,
        // branch names and the ref URL parameter are attacker controlled.
        $options = [];
        $submittedref = self::submitted_ref($this->submission);
        if (github_api::is_valid_sha($submittedref)) {
            $options[$submittedref] = get_string('submittedcommit', 'githubsubmission', substr($submittedref, 0, 7));
        }
        $branches = $this->api->get_branches($this->submission->repositoryowner, $this->submission->repositoryname);
        foreach ((array)$branches as $branch) {
            if (isset($branch->name) && github_api::is_valid_branch_name((string)$branch->name)) {
                $options[(string)$branch->name] = get_string('branchhead', 'githubsubmission', s((string)$branch->name));
            }
        }
        if (!isset($options[$this->ref])) {
            $options[$this->ref] = s($this->ref);
        }

        $select = new \single_select(new \moodle_url($this->baseurl, ['tab' => $tab]), 'ref', $options, $this->ref, null);
        $select->set_label(get_string('viewingref', 'githubsubmission'));
        $html = html_writer::div($OUTPUT->render($select), 'githubsubmission-refselector mb-3');

        if ($this->is_submitted_ref()) {
            $html .= $OUTPUT->notification(get_string('viewingsubmitted', 'githubsubmission', s($this->submission->branch)),
                'info');
        } else {
            $html .= $OUTPUT->notification(get_string('viewinglive', 'githubsubmission', s($this->ref)), 'warning');
        }
        return $html;
    }

    /**
     * Files tab: directory listing or file preview.
     *
     * @param string $path Normalised path
     * @return string
     */
    public function render_files(string $path): string {
        global $OUTPUT;

        $html = $this->render_breadcrumb($path);
        $contents = $this->api->get_contents($this->submission->repositoryowner, $this->submission->repositoryname,
            $path, $this->ref);

        if ($contents === false) {
            return $html . $OUTPUT->notification(get_string('error:cannotloadrepository', 'githubsubmission'), 'error');
        }
        if (is_array($contents)) {
            return $html . $this->render_directory($contents);
        }
        if (is_object($contents) && ($contents->type ?? '') === 'file') {
            return $html . $this->render_file($contents);
        }
        return $html . $OUTPUT->notification(get_string('unsupportedentry', 'githubsubmission'), 'info');
    }

    /**
     * History tab: commits of the current ref, with a graph drawn by an AMD module.
     *
     * @return string
     */
    public function render_history(): string {
        global $OUTPUT, $PAGE;

        $commits = $this->api->get_commits($this->submission->repositoryowner, $this->submission->repositoryname,
            $this->ref, self::HISTORY_LENGTH);
        if ($commits === false) {
            return $OUTPUT->notification(get_string('error:cannotloadcommits', 'githubsubmission'), 'error');
        }
        if (empty($commits)) {
            return $OUTPUT->notification(get_string('nocommits', 'githubsubmission'), 'info');
        }

        $items = '';
        foreach ($commits as $commit) {
            $sha = (string)($commit->sha ?? '');
            if (!github_api::is_valid_sha($sha)) {
                continue;
            }
            $parents = [];
            foreach ((array)($commit->parents ?? []) as $parent) {
                if (isset($parent->sha) && github_api::is_valid_sha((string)$parent->sha)) {
                    $parents[] = $parent->sha;
                }
            }
            $message = (string)($commit->commit->message ?? '');
            $title = strtok($message, "\n");
            $author = (string)($commit->commit->author->name ?? '');
            $date = isset($commit->commit->author->date) ? strtotime($commit->commit->author->date) : false;

            $line = github_links::link(
                github_links::commit($this->submission->repositoryowner, $this->submission->repositoryname, $sha),
                substr($sha, 0, 7), ['class' => 'githubsubmission-sha']);
            $line .= ' ' . html_writer::span(s($title === false ? '' : $title), 'githubsubmission-commit-title');
            if ($sha === $this->submission->commitsha) {
                $line .= ' ' . ui::badge(get_string('submittedmarker', 'githubsubmission'), 'success');
            }
            $meta = s($author) . ($date ? ' · ' . userdate($date, get_string('strftimedatetimeshort', 'langconfig')) : '');

            $items .= html_writer::tag('li',
                html_writer::div($line) . html_writer::div($meta, 'githubsubmission-commit-meta'),
                ['class' => 'githubsubmission-commit', 'data-sha' => $sha, 'data-parents' => implode(' ', $parents)]);
        }

        $PAGE->requires->js_call_amd('mod_githubsubmission/gitgraph', 'init', ['githubsubmission-history']);

        return html_writer::div(
            html_writer::tag('canvas', '', ['class' => 'githubsubmission-graph', 'aria-hidden' => 'true']) .
            html_writer::tag('ol', $items, ['class' => 'githubsubmission-commits list-unstyled']),
            'githubsubmission-history', ['id' => 'githubsubmission-history']
        );
    }

    /**
     * Breadcrumb of the current path.
     *
     * @param string $path
     * @return string
     */
    private function render_breadcrumb(string $path): string {
        $crumbs = [html_writer::link($this->url(['tab' => 'files']), s($this->submission->repositoryname))];
        $current = '';
        foreach ($path === '' ? [] : explode('/', $path) as $part) {
            $current .= ($current === '' ? '' : '/') . $part;
            $crumbs[] = html_writer::link($this->url(['tab' => 'files', 'path' => $current]), s($part));
        }
        return html_writer::div(implode(' / ', $crumbs), 'githubsubmission-breadcrumb mb-3');
    }

    /**
     * Directory listing.
     *
     * @param array $entries
     * @return string
     */
    private function render_directory(array $entries): string {
        global $OUTPUT;

        usort($entries, function($a, $b) {
            $adir = ($a->type ?? '') === 'dir';
            $bdir = ($b->type ?? '') === 'dir';
            if ($adir !== $bdir) {
                return $adir ? -1 : 1;
            }
            return strnatcasecmp((string)($a->name ?? ''), (string)($b->name ?? ''));
        });

        $table = new \html_table();
        $table->attributes['class'] = 'generaltable githubsubmission-files';
        $table->head = [get_string('name'), get_string('size')];
        foreach ($entries as $entry) {
            $name = (string)($entry->name ?? '');
            $type = (string)($entry->type ?? '');
            $icon = $type === 'dir' ? file_folder_icon() : file_extension_icon($name);
            $link = html_writer::link($this->url(['tab' => 'files', 'path' => (string)($entry->path ?? '')]),
                $OUTPUT->pix_icon($icon, '') . s($name));
            $size = ($type === 'file' && isset($entry->size)) ? display_size((int)$entry->size) : '-';
            $table->data[] = [$link, $size];
        }
        return html_writer::table($table);
    }

    /**
     * File preview.
     *
     * @param \stdClass $file Contents API object
     * @return string
     */
    private function render_file(\stdClass $file): string {
        global $OUTPUT;

        $size = (int)($file->size ?? 0);
        $html = html_writer::tag('h4', s((string)($file->name ?? '')));
        $html .= html_writer::tag('p', get_string('size') . ': ' . display_size($size), ['class' => 'text-muted']);

        $download = (string)($file->download_url ?? '');
        if (strpos($download, 'https://raw.githubusercontent.com/') === 0) {
            $html .= html_writer::link($download, get_string('download'),
                ['class' => 'btn btn-sm btn-secondary mb-3', 'target' => '_blank', 'rel' => 'noopener noreferrer']);
        }

        if ($size > self::MAX_PREVIEW_SIZE || ($file->encoding ?? '') !== 'base64' || !isset($file->content)) {
            return $html . $OUTPUT->notification(get_string('filetoolargetopreview', 'githubsubmission'), 'info');
        }
        $content = base64_decode((string)$file->content, false);
        if ($content === false || strpos($content, "\0") !== false || !mb_check_encoding($content, 'UTF-8')) {
            return $html . $OUTPUT->notification(get_string('binaryfile', 'githubsubmission'), 'info');
        }

        // Not s(): it turns numeric entities back into characters, the source must be shown verbatim.
        return $html . html_writer::tag('pre',
            html_writer::tag('code', htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')),
            ['class' => 'githubsubmission-code']);
    }
}
