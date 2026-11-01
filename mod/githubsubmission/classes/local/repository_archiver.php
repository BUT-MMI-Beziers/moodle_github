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
 * Git clone and ZIP packaging of submitted repositories.
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_githubsubmission\local;

use local_githubauth\github_api;

defined('MOODLE_INTERNAL') || die();

/**
 * Clones a submission (full history, checked out at the submitted commit) and zips it.
 *
 * Security notes:
 *  - the access token is passed to git through environment variables (GIT_CONFIG_COUNT,
 *    git >= 2.31), never on the command line (visible in `ps`) nor in the remote URL
 *    (which git would persist in .git/config, i.e. inside the ZIP sent to the teacher);
 *  - symlinks are checked out as plain files and skipped when zipping, so a student cannot
 *    make the server package arbitrary local files (e.g. config.php);
 *  - only the https protocol is allowed (no file://, ssh, ext:: tricks through submodules);
 *  - paths never go through the shell (escapeshellarg() drops non-ASCII bytes under the C
 *    locale, which broke accented student names): git runs in the target directory and the
 *    command is passed as an array when PHP supports it (7.4+).
 */
class repository_archiver {

    /** @var string[] Options applied to every git invocation */
    const SAFE_OPTIONS = [
        '-c', 'core.symlinks=false',
        '-c', 'protocol.allow=never',
        '-c', 'protocol.https.allow=always',
        '-c', 'http.lowSpeedLimit=1000',
        '-c', 'http.lowSpeedTime=60',
    ];

    /** @var string Git executable */
    private $git;

    /**
     * Constructor.
     *
     * @param string $git Git executable
     */
    public function __construct(string $git = 'git') {
        $this->git = $git;
    }

    /**
     * Whether git can be executed from PHP on this server.
     *
     * @return bool
     */
    public function is_available(): bool {
        if (!function_exists('proc_open')) {
            return false;
        }
        list($code) = $this->run(['--version'], $this->base_env());
        return $code === 0;
    }

    /**
     * Clone a submission.
     *
     * @param \stdClass $submission Submission record
     * @param string $token Access token of the student
     * @param string $targetdir Directory to create
     * @return bool True if the work tree is at the submitted commit, false if only the branch head was available
     * @throws \moodle_exception If the clone failed
     */
    public function clone_submission(\stdClass $submission, string $token, string $targetdir): bool {
        $remote = github_links::repository($submission->repositoryowner, $submission->repositoryname);
        if ($remote === null || !github_api::is_valid_branch_name((string)$submission->branch)) {
            throw new \moodle_exception('error:invalidrepo', 'mod_githubsubmission');
        }

        $parent = dirname($targetdir);
        if (!is_dir($parent) || file_exists($targetdir)) {
            throw new \moodle_exception('error:clonefailed', 'mod_githubsubmission');
        }

        // Clone under an ASCII name, then rename with PHP (the target name may contain any character).
        $tmpname = 'clone-' . bin2hex(random_bytes(8));
        $env = $this->auth_env($token);
        list($code, $output) = $this->run(
            ['clone', '--quiet', '--branch', $submission->branch, '--', $remote . '.git', $tmpname], $env, $parent);
        if ($code !== 0 || !is_dir($parent . '/' . $tmpname . '/.git') || !rename($parent . '/' . $tmpname, $targetdir)) {
            debugging('git clone failed: ' . $output, DEBUG_DEVELOPER);
            throw new \moodle_exception('error:clonefailed', 'mod_githubsubmission');
        }

        $sha = (string)$submission->commitsha;
        if (!github_api::is_valid_sha($sha)) {
            return false;
        }
        if ($this->checkout($targetdir, $sha, $env)) {
            return true;
        }
        // The commit may no longer be reachable from the branch (force push): fetch it explicitly.
        list($code) = $this->run(['fetch', '--quiet', 'origin', $sha], $env, $targetdir);
        return $code === 0 && $this->checkout($targetdir, $sha, $env);
    }

    /**
     * Zip the content of a directory.
     *
     * @param string $sourcedir Directory whose content is archived (paths are relative to it)
     * @param string $zipfile Archive to create
     * @throws \moodle_exception
     */
    public function zip_directory(string $sourcedir, string $zipfile): void {
        $zip = new \ZipArchive();
        if ($zip->open($zipfile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \moodle_exception('error:zipfailed', 'mod_githubsubmission');
        }

        $sourcedir = rtrim($sourcedir, '/');
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourcedir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if ($file->isLink()) {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($sourcedir) + 1);
            if ($file->isDir()) {
                $zip->addEmptyDir($relative);
            } else if ($file->isFile()) {
                $zip->addFile($file->getPathname(), $relative);
            }
        }

        if (!$zip->close()) {
            throw new \moodle_exception('error:zipfailed', 'mod_githubsubmission');
        }
    }

    /**
     * Detached checkout of a commit.
     *
     * @param string $dir Repository
     * @param string $sha Commit
     * @param array $env Environment
     * @return bool
     */
    private function checkout(string $dir, string $sha, array $env): bool {
        list($code) = $this->run(['checkout', '--quiet', '--detach', $sha], $env, $dir);
        return $code === 0;
    }

    /**
     * Minimal environment for git (inherits the PHP environment).
     *
     * @return array
     */
    protected function base_env(): array {
        $env = getenv();
        if (!is_array($env)) {
            $env = [];
        }
        if (empty($env['PATH'])) {
            // PHP-FPM usually clears the environment.
            $env['PATH'] = '/usr/local/bin:/usr/bin:/bin';
        }
        $env['GIT_TERMINAL_PROMPT'] = '0';
        $env['LC_ALL'] = 'C';
        return $env;
    }

    /**
     * Environment carrying the authentication header.
     *
     * @param string $token
     * @return array
     */
    protected function auth_env(string $token): array {
        $env = $this->base_env();
        $env['GIT_CONFIG_COUNT'] = '1';
        $env['GIT_CONFIG_KEY_0'] = 'http.https://github.com/.extraheader';
        $env['GIT_CONFIG_VALUE_0'] = 'Authorization: Basic ' . base64_encode('x-access-token:' . $token);
        return $env;
    }

    /**
     * Run git.
     *
     * @param string[] $args Arguments
     * @param array $env Environment
     * @param string|null $cwd Working directory (passed natively, never through the shell)
     * @return array [exit code, combined output]
     */
    private function run(array $args, array $env, ?string $cwd = null): array {
        $argv = array_merge([$this->git], self::SAFE_OPTIONS, $args);
        if (PHP_VERSION_ID >= 70400) {
            // No shell at all: arguments are passed verbatim, whatever their encoding.
            $command = $argv;
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]];
        } else {
            $command = implode(' ', array_map('escapeshellarg', $argv)) . ' 2>&1';
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w']];
        }

        $process = proc_open($command, $descriptors, $pipes, $cwd, $env);
        if (!is_resource($process)) {
            return [-1, 'proc_open failed'];
        }
        fclose($pipes[0]);
        $output = (string)stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        return [proc_close($process), $output];
    }
}
