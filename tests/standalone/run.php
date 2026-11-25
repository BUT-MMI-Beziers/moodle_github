<?php
// Standalone regression tests for the plugin classes, runnable without a Moodle install.
//
// Moodle core is replaced by minimal stubs (in-memory $DB, programmable curl, sodium based
// \core\encryption, lock factory). This is a safety net for the security sensitive logic
// (token handling, OAuth state, URL building, submission window, git archiving), not a
// substitute for PHPUnit tests run inside Moodle (see README "Tests").
//
// Usage: php tests/standalone/run.php [--network]
//   --network  also clone octocat/Hello-World to test the git archiver end to end.

define('MOODLE_INTERNAL', true);
define('DEBUG_DEVELOPER', 32767);
define('PARAM_LOCALURL', 'localurl');
define('SQL_PARAMS_NAMED', 1);

$ROOT = dirname(__DIR__, 2);
$STUBS = sys_get_temp_dir() . '/githubsubmission_test_stubs';
$CFG = (object)['libdir' => $STUBS, 'dirroot' => $ROOT, 'wwwroot' => 'https://moodle.test'];
$SESSION = new stdClass();
$CONFIG = ['local_githubauth' => ['clientid' => 'Iv1.test', 'clientsecret' => 'secret', 'appslug' => '']];
$DEBUG = [];

function get_config($plugin, $name = null) { global $CONFIG; return $CONFIG[$plugin][$name] ?? false; }
function debugging($msg = '', $level = 0) { global $DEBUG; $DEBUG[] = $msg; }
function s($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function clean_param($v, $type) {
    if ($type === PARAM_LOCALURL) { return (strpos($v, '/') === 0 && strpos($v, '//') !== 0) ? $v : ''; }
    return $v;
}
function get_string($id, $comp = '', $a = null) { return "[$id]"; }

class moodle_url {
    public $url;
    public function __construct($url, array $params = []) { $this->url = (string)$url . ($params ? '?' . http_build_query($params) : ''); }
    public function out($escaped = true) { return 'https://moodle.test' . $this->url; }
}
class moodle_exception extends Exception {
    public $errorcode; public $module;
    public function __construct($errorcode, $module = '', $link = '', $a = null) { $this->errorcode = $errorcode; $this->module = $module; parent::__construct($errorcode); }
}
class coding_exception extends moodle_exception {}
class html_writer {
    public static function link($url, $text, $attrs = []) {
        $a = ''; foreach ((array)$attrs + ['href' => $url] as $k => $v) { $a .= " $k=\"" . s($v) . '"'; }
        return "<a$a>$text</a>";
    }
}

// In-memory $DB with just what token_manager needs.
class fake_db {
    public $tables = [];
    private $seq = 0;
    private function match($r, $cond) { foreach ($cond as $k => $v) { if ((string)$r->$k !== (string)$v) return false; } return true; }
    public function get_record($t, $cond, $fields = '*') {
        foreach ($this->tables[$t] ?? [] as $r) { if ($this->match($r, $cond)) return clone $r; } return false;
    }
    public function record_exists($t, $cond) { return (bool)$this->get_record($t, $cond); }
    public function insert_record($t, $o) { $o = clone (object)$o; $o->id = ++$this->seq; $this->tables[$t][$o->id] = $o; return $o->id; }
    public function update_record($t, $o) { $cur = $this->tables[$t][$o->id]; foreach ((array)$o as $k => $v) { $cur->$k = $v; } return true; }
    public function delete_records($t, $cond) { foreach ($this->tables[$t] ?? [] as $id => $r) { if ($this->match($r, $cond)) unset($this->tables[$t][$id]); } return true; }
    public function set_field($t, $f, $v, $cond) { foreach ($this->tables[$t] ?? [] as $r) { if ($this->match($r, $cond)) $r->$f = $v; } return true; }
    public function get_in_or_equal($vals) { return ['IN', array_values($vals)]; }
    public function get_fieldset_select($t, $f, $sql, $vals) {
        $out = []; foreach ($this->tables[$t] ?? [] as $r) { if (in_array((int)$r->userid, $vals)) $out[] = $r->$f; } return $out;
    }
}
$DB = new fake_db();

// Programmable curl stub: queue of [method, urlfragment, httpcode, body, error].
class curl {
    public static $queue = [];
    public static $log = [];
    public $error = '';
    private $code = 0;
    public function setHeader($h) {}
    private function next($method, $url, $body = null) {
        self::$log[] = [$method, $url, $body];
        $resp = array_shift(self::$queue);
        if (!$resp) { throw new Exception("Unexpected HTTP call: $method $url"); }
        if (strpos($url, $resp[1]) === false || $resp[0] !== $method) { throw new Exception("Expected {$resp[0]} {$resp[1]}, got $method $url"); }
        $this->code = $resp[2]; $this->error = $resp[4] ?? '';
        return $resp[3];
    }
    public function get($url, $params = [], $opts = []) { return $this->next('GET', $url); }
    public function post($url, $params = '', $opts = []) { return $this->next(($opts['CURLOPT_CUSTOMREQUEST'] ?? 'POST'), $url, $params); }
    public function get_info() { return ['http_code' => $this->code]; }
}
@mkdir($STUBS);
file_put_contents($STUBS . '/filelib.php', "<?php\n");

// Stand-ins for core classes.
eval('namespace core; class encryption {
    const METHOD_SODIUM = "sodium"; // Moodle 5.x: METHOD_OPENSSL no longer exists.
    private static function key() { static $k; return $k ?? ($k = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)); }
    public static function encrypt(string $data, ?string $method = null): string {
        if ($data === "") return "";
        $iv = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return "sodium:" . base64_encode($iv . sodium_crypto_secretbox($data, $iv, self::key()));
    }
    public static function decrypt(string $data): string {
        if (!preg_match("~^sodium:~", $data)) throw new \moodle_exception("encryption_wrongmethod", "error");
        $raw = base64_decode(substr($data, 7));
        $out = @sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key());
        if ($out === false) throw new \moodle_exception("encryption_decryptfailed", "error");
        return $out;
    }
}');
eval('namespace core\lock; class lock { public $released = false; public function release() { $this->released = true; lock_config::$held = false; } }
class lock_config { public static $held = false; public static $grant = true;
    public static function get_lock_factory($t) { return new class { public function get_lock($r, $timeout) {
        if (!lock_config::$grant || lock_config::$held) return false; lock_config::$held = true; return new lock(); } }; } }');

spl_autoload_register(function($class) use ($ROOT) {
    $map = ['local_githubauth\\' => "$ROOT/local/githubauth/classes/", 'mod_githubsubmission\\' => "$ROOT/mod/githubsubmission/classes/"];
    foreach ($map as $prefix => $dir) {
        if (strpos($class, $prefix) === 0) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (file_exists($file)) { require $file; }
        }
    }
});

// ---------------------------------------------------------------------------
$failures = 0; $count = 0;
function check($cond, $label) { global $failures, $count; $count++; if (!$cond) { $failures++; echo "  FAIL: $label\n"; } }
function section($name) { echo "== $name\n"; }
function reset_env() { global $DB, $DEBUG; $DB = new fake_db(); curl::$queue = []; curl::$log = []; $DEBUG = [];
    \core\lock\lock_config::$held = false; \core\lock\lock_config::$grant = true; }
function json($v) { return json_encode($v); }

use local_githubauth\github_api;
use local_githubauth\oauth_session;
use local_githubauth\token_manager;
use mod_githubsubmission\local\github_links;
use mod_githubsubmission\local\repository_browser;
use mod_githubsubmission\local\submission_window;

foreach ($argv as $arg) { if ($arg === '--only-archiver') { goto archiver; } }

section('github_api validators');
check(github_api::is_valid_owner('octocat') && github_api::is_valid_owner('BUT-MMI-Beziers'), 'valid owners');
check(!github_api::is_valid_owner('-bad') && !github_api::is_valid_owner('a/b') && !github_api::is_valid_owner('<x>') && !github_api::is_valid_owner(''), 'invalid owners');
check(github_api::is_valid_repo_name('moodle_github') && github_api::is_valid_repo_name('my.repo-1'), 'valid repos');
check(!github_api::is_valid_repo_name('..') && !github_api::is_valid_repo_name('a/b') && !github_api::is_valid_repo_name('javascript:x'), 'invalid repos');
foreach (['main', 'feature/login', 'fix-123', 'release/v1.2', '<svg/onload=alert(1)>'] as $b) { check(github_api::is_valid_branch_name($b), "valid branch $b"); }
foreach (['', '-x', '--upload-pack=evil', 'a..b', 'a b', 'a~1', 'x^', 'a:b', 'x?', 'x*', 'x[', 'a\\b', '/a', 'a/', 'a//b', '.hidden', 'a/.b', 'x.lock', 'x.', '@', 'a@{1}', "a\x01"] as $b) {
    check(!github_api::is_valid_branch_name($b), 'invalid branch ' . json($b));
}
check(github_api::is_valid_sha(str_repeat('a', 40)) && !github_api::is_valid_sha('abc') && !github_api::is_valid_sha(str_repeat('g', 40)), 'sha');
foreach (['', 'Iv1.0123456789abcdef', 'Iv23liAbCdEfGh012345', 'Ov23liAbCdEfGh012345', '0123456789abcdef0123', " Iv23liAbCdEfGh012345\n"] as $id) {
    check(github_api::client_id_problem($id) === null, 'accepted client id ' . json($id));
}
foreach ([str_repeat('a1', 20), 'ghp_' . str_repeat('x', 36), 'github_pat_11ABC', '-----BEGIN RSA PRIVATE KEY-----'] as $id) {
    check(github_api::client_id_problem($id) === 'error:clientidlookslikesecret', 'secret-shaped client id ' . json(substr($id, 0, 12)));
}
foreach (['Iv23 liAbCdEf', 'Iv23li<x>', 'https://github.com/apps/x'] as $id) {
    check(github_api::client_id_problem($id) === 'error:clientidinvalid', 'invalid client id ' . json($id));
}
check(github_api::encode_path('src/a b/c?#.php') === 'src/a%20b/c%3F%23.php', 'encode_path per segment');
check(github_api::repo_endpoint('o', 'r/../x') === '/repos/o/r%2F..%2Fx', 'repo_endpoint encodes');

section('github_api HTTP handling');
reset_env();
curl::$queue[] = ['GET', '/repos/o/r', 404, '{"message":"Not Found"}'];
check((new github_api('t'))->get_repository('o', 'r') === false, '404 JSON error document is not returned as data');
curl::$queue[] = ['GET', '/user', 200, '{"login":"me"}'];
check((new github_api('t'))->check_token() === github_api::TOKEN_VALID, 'check_token valid');
curl::$queue[] = ['GET', '/user', 401, '{"message":"Bad credentials"}'];
check((new github_api('t'))->check_token() === github_api::TOKEN_INVALID, 'check_token 401 invalid');
curl::$queue[] = ['GET', '/user', 403, '{"message":"API rate limit exceeded"}'];
check((new github_api('t'))->check_token() === github_api::TOKEN_UNKNOWN, 'check_token 403 rate limit = unknown');
curl::$queue[] = ['GET', '/user', 0, '', 'Could not resolve host'];
check((new github_api('t'))->check_token() === github_api::TOKEN_UNKNOWN, 'check_token network error = unknown');
// Pagination: 100 + 1 items.
curl::$queue[] = ['GET', '/user/repos?sort=updated&per_page=100&page=1', 200, json(array_fill(0, 100, ['full_name' => 'o/r'])) ];
curl::$queue[] = ['GET', '/user/repos?sort=updated&per_page=100&page=2', 200, json([['full_name' => 'o/last']])];
$repos = (new github_api('t'))->get_user_repositories();
check(is_array($repos) && count($repos) === 101 && $repos[100]->full_name === 'o/last', 'pagination fetches page 2');
check(curl::$queue === [], 'no extra page requested');
curl::$queue[] = ['GET', '/contents/src/a%20b.php?ref=feature%2Fx', 200, '{"type":"file"}'];
check((new github_api('t'))->get_contents('o', 'r', '/src/a b.php/', 'feature/x')->type === 'file', 'contents path + ref encoding');
check(github_api::get_oauth_authorize_url('abc') === 'https://github.com/login/oauth/authorize?client_id=Iv1.test&redirect_uri=https%3A%2F%2Fmoodle.test%2Flocal%2Fgithubauth%2Fcallback.php&state=abc&scope=repo', 'oauth URL without slug (legacy OAuth App)');
check(github_api::get_installation_url() === null, 'no installation page without slug');
$CONFIG['local_githubauth']['appslug'] = 'my-app';
check(github_api::get_installation_url() === 'https://github.com/apps/my-app/installations/new', 'installation page with slug');
check(strpos(github_api::get_oauth_authorize_url('abc'), 'scope=') === false, 'no scope for GitHub Apps');
curl::$queue[] = ['GET', '/user/installations?per_page=100&page=1', 200, json(['total_count' => 2, 'installations' => [['id' => 7], ['id' => 42]]])];
check((new github_api('t'))->has_installation(42), 'installation owned by the user');
curl::$queue[] = ['GET', '/user/installations?per_page=100&page=1', 200, json(['total_count' => 1, 'installations' => [['id' => 7]]])];
check(!(new github_api('t'))->has_installation(999), 'forged installation id rejected');
curl::$queue[] = ['GET', '/user/installations', 403, '{}'];
check(!(new github_api('t'))->has_installation(7), 'installations unavailable (OAuth App): not trusted');
curl::$queue[] = ['GET', '/user/installations', 200, json(['total_count' => 0, 'installations' => []])];
check((new github_api('t'))->get_installations() === [], 'no installation: empty list (callback sends the user to install)');
curl::$queue[] = ['GET', '/user/installations', 0, '', 'timeout'];
check((new github_api('t'))->get_installations() === false, 'installations unknown: false (no redirect)');

// Configuration check (slug 'my-app', client id 'Iv1.test').
$ids = function () { return array_map(function ($r) { return $r[1]; }, github_api::check_configuration()); };
$app = function (array $extra = []) { return json(array_merge(['name' => 'My <App>', 'slug' => 'my-app', 'client_id' => 'Iv1.test',
    'owner' => ['login' => 'prof'], 'permissions' => ['contents' => 'read', 'metadata' => 'read']], $extra)); };
curl::$queue[] = ['GET', '/apps/my-app', 200, $app()];
$res = github_api::check_configuration();
check($res[0][0] === 'success' && $res[0][1] === 'configcheck:ok' && $res[0][2]->name === 'My &lt;App&gt;', 'config check ok (app name escaped)');
$last = end(curl::$log);
check($last[1] === 'https://api.github.com/apps/my-app', 'config check queries /apps/<slug>');
curl::$queue[] = ['GET', '/apps/my-app', 404, '{"message":"Not Found"}'];
check($ids() === ['configcheck:notfound'], 'private app or wrong slug detected');
curl::$queue[] = ['GET', '/apps/my-app', 200, $app(['client_id' => 'Iv1.other'])];
check($ids() === ['configcheck:clientidmismatch'], 'client id of another app detected');
curl::$queue[] = ['GET', '/apps/my-app', 200, $app(['permissions' => ['metadata' => 'read']])];
check($ids() === ['configcheck:nocontents'], 'missing Contents permission detected');
curl::$queue[] = ['GET', '/apps/my-app', 0, '', 'timeout'];
check($ids() === ['configcheck:unreachable'], 'GitHub unreachable: warning only');
curl::$queue[] = ['GET', '/apps/my-app', 500, 'oops'];
check($ids() === ['configcheck:unreachable'], 'GitHub error: warning only');
$CONFIG['local_githubauth']['clientid'] = str_repeat('ab', 20);
check($ids() === ['error:clientidlookslikesecret'], 'secret pasted as client id: no GitHub call');
$CONFIG['local_githubauth']['clientid'] = '';
check($ids() === ['configcheck:incomplete'], 'incomplete configuration');
$CONFIG['local_githubauth']['clientid'] = 'Iv1.test';
$CONFIG['local_githubauth']['appslug'] = '';
check($ids() === ['configcheck:legacy'] && curl::$queue === [], 'legacy OAuth App: nothing to check');

section('token_manager');
reset_env();
check(token_manager::save_token(5, 'ghu_plain', 'octo', 'bearer', '', 42, 'ghr_refresh', 28800), 'save_token');
$raw = $DB->get_record('local_githubauth_tokens', ['userid' => 5]);
check(strpos($raw->accesstoken, 'sodium:') === 0 && strpos($raw->refreshtoken, 'sodium:') === 0, 'secrets encrypted at rest');
check(strpos($raw->accesstoken, 'ghu_plain') === false, 'no plaintext in DB');
check(token_manager::is_encrypted('sodium:abc') && token_manager::is_encrypted('openssl-aes-256-ctr:abc')
    && !token_manager::is_encrypted('ghu_plain') && !token_manager::is_encrypted(''), 'encrypted value detection without METHOD_OPENSSL (Moodle 5.x)');
check(token_manager::encrypt('openssl-aes-256-ctr:abc') === 'openssl-aes-256-ctr:abc', 'legacy OpenSSL value not encrypted twice');
$tok = token_manager::get_token(5);
check($tok->accesstoken === 'ghu_plain' && $tok->refreshtoken === 'ghr_refresh' && (int)$tok->installationid === 42, 'get_token decrypts');
// Legacy plaintext rows still readable.
$DB->insert_record('local_githubauth_tokens', (object)['userid' => 6, 'accesstoken' => 'gho_legacy', 'refreshtoken' => null,
    'githubusername' => 'old', 'tokentype' => 'bearer', 'scope' => '', 'installationid' => null, 'expiresat' => null,
    'lastvalidated' => time(), 'timecreated' => time(), 'timemodified' => time()]);
check(token_manager::get_token(6)->accesstoken === 'gho_legacy', 'legacy plaintext readable');
// Undecryptable row is deleted, not fatal.
$DB->set_field('local_githubauth_tokens', 'accesstoken', 'sodium:' . base64_encode(random_bytes(60)), ['userid' => 6]);
check(token_manager::get_token(6) === false && !token_manager::is_linked(6), 'corrupted token deleted');

// Validation cache: no HTTP call within an hour.
check(token_manager::get_valid_token(5) !== false && curl::$log === [], 'recently validated token: no API call');

// Rate limit must NOT delete the token (original bug).
$DB->set_field('local_githubauth_tokens', 'lastvalidated', time() - 7200, ['userid' => 5]);
curl::$queue[] = ['GET', '/user', 403, '{"message":"API rate limit exceeded"}'];
check(token_manager::get_valid_token(5) !== false && token_manager::is_linked(5), 'rate limited: token kept');
curl::$queue[] = ['GET', '/user', 0, '', 'timeout'];
check(token_manager::get_valid_token(5) !== false && token_manager::is_linked(5), 'network error: token kept');
check((int)$DB->get_record('local_githubauth_tokens', ['userid' => 5])->lastvalidated < time() - 3600, 'unknown status does not refresh the cache');

// 401 -> refresh succeeds -> new token stored, refresh token rotated.
curl::$log = [];
curl::$queue[] = ['GET', '/user', 401, '{}'];
curl::$queue[] = ['POST', '/login/oauth/access_token', 200, json(['access_token' => 'ghu_new', 'refresh_token' => 'ghr_new', 'expires_in' => 28800, 'token_type' => 'bearer'])];
$tok = token_manager::get_valid_token(5);
check($tok && $tok->accesstoken === 'ghu_new' && $tok->refreshtoken === 'ghr_new', '401 then refresh');
check(curl::$log[1][2]['refresh_token'] === 'ghr_refresh' && curl::$log[1][2]['grant_type'] === 'refresh_token', 'refresh request uses old refresh token');
check(\core\lock\lock_config::$held === false, 'lock released');

// 401 and refresh fails -> token deleted.
$DB->set_field('local_githubauth_tokens', 'lastvalidated', 0, ['userid' => 5]);
curl::$queue[] = ['GET', '/user', 401, '{}'];
curl::$queue[] = ['POST', '/login/oauth/access_token', 200, json(['error' => 'bad_refresh_token'])];
check(token_manager::get_valid_token(5) === false && !token_manager::is_linked(5), '401 + rejected refresh token: deleted');

// 401 + transient refresh failure: token kept (GitHub OAuth outage).
token_manager::save_token(5, 'ghu_a', 'octo', 'bearer', '', null, 'ghr_a', 28800);
$DB->set_field('local_githubauth_tokens', 'lastvalidated', 0, ['userid' => 5]);
curl::$queue[] = ['GET', '/user', 401, '{}'];
curl::$queue[] = ['POST', '/login/oauth/access_token', 502, '<html>Bad gateway</html>'];
check(token_manager::get_valid_token(5) === false && token_manager::is_linked(5), '401 + transient refresh failure: kept');
// A wrong client secret is a configuration error, not a dead token.
curl::$queue[] = ['GET', '/user', 401, '{}'];
curl::$queue[] = ['POST', '/login/oauth/access_token', 200, json(['error' => 'incorrect_client_credentials'])];
check(token_manager::get_valid_token(5) === false && token_manager::is_linked(5), 'incorrect client credentials: kept');

// Expired token is refreshed before use.
reset_env();
token_manager::save_token(7, 'ghu_old', 'octo', 'bearer', '', null, 'ghr_1', 100); // Expires within the buffer.
curl::$queue[] = ['POST', '/login/oauth/access_token', 200, json(['access_token' => 'ghu_fresh', 'expires_in' => 28800])];
$tok = token_manager::get_valid_token(7);
check($tok && $tok->accesstoken === 'ghu_fresh' && $tok->refreshtoken === 'ghr_1', 'expired: refreshed, refresh token kept when not rotated');

// Expiring (inside the safety margin) + transient refresh failure: still usable, kept.
reset_env();
token_manager::save_token(8, 'ghu_old', 'octo', 'bearer', '', null, 'ghr_1', 100);
curl::$queue[] = ['POST', '/login/oauth/access_token', 0, '', 'timeout'];
$tok = token_manager::get_valid_token(8);
check($tok && $tok->accesstoken === 'ghu_old' && count(curl::$log) === 1, 'expiring + refresh timeout: token still used');
// Really expired + transient failure: not usable now, but never deleted (original bug: unlinked during outages).
$DB->set_field('local_githubauth_tokens', 'expiresat', time() - 10, ['userid' => 8]);
curl::$queue[] = ['POST', '/login/oauth/access_token', 500, 'oops'];
check(token_manager::get_valid_token(8) === false && token_manager::is_linked(8), 'expired + refresh outage: kept for later');
curl::$queue[] = ['POST', '/login/oauth/access_token', 200, json(['error' => 'bad_refresh_token'])];
check(token_manager::get_valid_token(8) === false && !token_manager::is_linked(8), 'expired + rejected refresh: deleted');

// Concurrent refresh: token already replaced by another request -> no second refresh.
reset_env();
token_manager::save_token(9, 'ghu_current', 'octo', 'bearer', '', null, 'ghr_1', 28800);
check(token_manager::refresh_token(9, 'ghu_stale') === token_manager::REFRESH_OK && curl::$log === [], 'stale token already refreshed: skipped');
\core\lock\lock_config::$grant = false;
check(token_manager::refresh_token(9, 'ghu_current') === token_manager::REFRESH_FAILED, 'lock unavailable: transient failure');
\core\lock\lock_config::$grant = true;
token_manager::save_token(12, 'ghu_norefresh', 'octo');
check(token_manager::refresh_token(12) === token_manager::REFRESH_REJECTED, 'no refresh token: rejected');

// Revoke on unlink.
reset_env();
token_manager::save_token(10, 'ghu_x', 'octo');
curl::$queue[] = ['DELETE', '/applications/Iv1.test/token', 204, ''];
token_manager::delete_token(10, true);
check(!token_manager::is_linked(10) && json_decode(curl::$log[0][2])->access_token === 'ghu_x', 'unlink revokes then deletes');
check(token_manager::filter_linked_users([1, 2]) === [], 'filter_linked_users empty');
token_manager::save_token(11, 'a', 'b');
check(token_manager::filter_linked_users([11, 12]) === [11], 'filter_linked_users');

section('oauth_session');
$SESSION = new stdClass();
$state = oauth_session::new_state();
check(strlen($state) === 32 && !oauth_session::consume_state('wrong'), 'wrong state rejected');
check(!oauth_session::consume_state($state), 'state is single use (consumed by the failed attempt)');
$state = oauth_session::new_state();
check(oauth_session::consume_state($state), 'right state accepted');
check(!oauth_session::consume_state(''), 'empty state rejected');
oauth_session::set_return_url('/mod/githubsubmission/submit.php?id=3');
check(oauth_session::pop_return_url()->url === '/mod/githubsubmission/submit.php?id=3', 'return url');
check(oauth_session::pop_return_url()->url === '/local/githubauth/link.php', 'return url popped once');
$SESSION->local_githubauth_returnurl = 'https://evil.example';
check(oauth_session::pop_return_url()->url === '/local/githubauth/link.php', 'external return url refused');
check(oauth_session::register_restart() && oauth_session::register_restart() && !oauth_session::register_restart(), 'restart loop guard');
oauth_session::clear();
check(oauth_session::register_restart(), 'clear resets the guard');

section('github_links');
check(github_links::repository('octo', 'repo') === 'https://github.com/octo/repo', 'repository url');
check(github_links::repository('javascript:alert(1)//', 'x') === null, 'javascript owner rejected');
check(github_links::branch('o', 'r', 'feature/x y') === null, 'invalid branch -> null');
check(github_links::branch('o', 'r', 'feature/x') === 'https://github.com/o/r/tree/feature/x', 'branch url');
check(github_links::branch('o', 'r', '<svg/onload=1>') === 'https://github.com/o/r/tree/%3Csvg/onload%3D1%3E', 'branch url encoded');
check(github_links::commit('o', 'r', str_repeat('a', 40)) === 'https://github.com/o/r/commit/' . str_repeat('a', 40), 'commit url');
check(github_links::codespaces('o', 'r', 'main') === 'https://codespaces.new/o/r/tree/main', 'codespaces url');
check(github_links::link(null, '<b>x</b>') === '&lt;b&gt;x&lt;/b&gt;', 'link without url escapes text');
check(strpos(github_links::link('https://github.com/o/r', '<img onerror=1>'), '<img') === false, 'link text escaped');

section('submission_window');
$now = 1000000;
$i = (object)['allowsubmissionsfromdate' => 0, 'duedate' => 0, 'cutoffdate' => 0, 'allowlatesubmissions' => 0];
check(submission_window::get_status($i, $now) === 'open', 'no dates: open');
$i->allowsubmissionsfromdate = $now + 10;
check(submission_window::get_status($i, $now) === 'notyetopen', 'before opening');
$i->allowsubmissionsfromdate = 0; $i->duedate = $now - 10;
check(submission_window::get_status($i, $now) === 'closed', 'due passed, late not allowed: closed');
$i->allowlatesubmissions = 1;
check(submission_window::get_status($i, $now) === 'open', 'due passed, late allowed: open');
check(submission_window::is_late($i, $now) && !submission_window::is_late($i, $now - 20), 'is_late');
$i->cutoffdate = $now - 5;
check(submission_window::get_status($i, $now) === 'closed', 'cut-off passed: closed even with late allowed');
$i->cutoffdate = $now + 5;
check(submission_window::get_status($i, $now) === 'open' && submission_window::get_close_time($i) === $now + 5, 'before cut-off');
$i->allowlatesubmissions = 0;
check(submission_window::get_close_time($i) === $now - 10, 'late not allowed: closes at due date even if cut-off later');
$i = (object)['allowsubmissionsfromdate' => 0, 'duedate' => 0, 'cutoffdate' => $now - 1, 'allowlatesubmissions' => 0];
check(submission_window::get_status($i, $now) === 'closed', 'cut-off alone closes');

section('repository_browser helpers');
check(repository_browser::normalise_path('../../etc/./passwd') === 'etc/passwd', 'path traversal segments dropped');
check(repository_browser::normalise_path('/src//a b/') === 'src/a b', 'path normalised');
check(repository_browser::normalise_path("a/\x00b/c") === 'a/c', 'control chars dropped');
$sub = (object)['commitsha' => str_repeat('b', 40), 'branch' => 'main'];
check(repository_browser::normalise_ref($sub, '') === str_repeat('b', 40), 'default ref = submitted commit');
check(repository_browser::normalise_ref($sub, 'develop') === 'develop', 'branch ref allowed');
check(repository_browser::normalise_ref($sub, '--output=/tmp/x') === str_repeat('b', 40), 'invalid ref falls back');
check(repository_browser::normalise_ref((object)['commitsha' => null, 'branch' => 'main'], '') === 'main', 'no sha: branch');

archiver:
section('repository_archiver (real git)');
class test_archiver extends \mod_githubsubmission\local\repository_archiver {
    public $useauth = false;
    protected function auth_env(string $token): array { return $this->useauth ? parent::auth_env($token) : $this->base_env(); }
    public function env_for(string $token): array { return parent::auth_env($token); }
}
$a = new test_archiver();
check($a->is_available(), 'git available');
$env = $a->env_for('ghu_SECRET');
check($env['GITHUBSUBMISSION_GIT_TOKEN'] === 'ghu_SECRET' && !isset($env['GIT_ASKPASS']), 'token passed through env, no askpass');
check(strpos(implode(' ', \mod_githubsubmission\local\repository_archiver::SAFE_OPTIONS), 'ghu_') === false, 'token never in git arguments');
// Credential helper, as git runs it: "<helper> get" through the shell.
$helper = substr(\mod_githubsubmission\local\repository_archiver::CREDENTIAL_HELPER, 1);
$out = shell_exec('GITHUBSUBMISSION_GIT_TOKEN=ghu_SECRET sh -c ' . escapeshellarg($helper . ' get'));
check($out === "username=x-access-token\npassword=ghu_SECRET\n", 'credential helper answers get with x-access-token');
$out = shell_exec('GITHUBSUBMISSION_GIT_TOKEN=ghu_SECRET sh -c ' . escapeshellarg($helper . ' store'));
check($out === null || $out === '', 'credential helper ignores store/erase');
foreach ([
    "remote: Invalid username or token.\nfatal: Authentication failed for 'https://github.com/o/r.git/'" => 'error:clone:tokenrejected',
    "fatal: could not read Password for 'https://x@github.com': No such device or address" => 'error:clone:tokenrejected',
    "remote: Repository not found.\nfatal: repository 'https://github.com/o/r.git/' not found" => 'error:clone:notaccessible',
    "warning: Could not find remote branch feat to clone.\nfatal: Remote branch feat not found in upstream origin" => 'error:clone:branchgone',
    'fatal: unable to access: Could not resolve host' => 'error:clonefailed',
] as $output => $expected) {
    check(\mod_githubsubmission\local\repository_archiver::classify_failure($output) === $expected, "classify: $expected");
}
$tmp = sys_get_temp_dir() . '/ghs_test_' . getmypid();
@mkdir($tmp);
if (in_array('--network', $argv)) {
    $sub = (object)['repositoryowner' => 'octocat', 'repositoryname' => 'Hello-World', 'branch' => 'master', 'commitsha' => null];
    check($a->clone_submission($sub, 'unused', "$tmp/head") === false, 'clone without sha: not pinned');
    $log = trim(shell_exec('git -C ' . escapeshellarg("$tmp/head") . ' rev-list --max-count=3 HEAD'));
    $shas = explode("\n", $log);
    $sub->commitsha = end($shas);
    $pinned = "$tmp/Élodie Dupré-42";  // Non-ASCII target (escapeshellarg drops these bytes under the C locale).
    $oldlocale = setlocale(LC_CTYPE, 0);
    setlocale(LC_CTYPE, 'C');
    check($a->clone_submission($sub, 'unused', $pinned) === true, 'clone pinned to older commit (accented folder, C locale)');
    setlocale(LC_CTYPE, $oldlocale);
    check(trim(shell_exec('cd ' . escapeshellarg($pinned) . ' && git rev-parse HEAD')) === $sub->commitsha, 'HEAD is submitted commit');
    check(strpos(file_get_contents("$pinned/.git/config"), '@github.com') === false, '.git/config has no credentials');
    check(count(glob("$tmp/clone-*")) === 0, 'temporary clone directory renamed');
    $sub->commitsha = str_repeat('0', 40);
    check($a->clone_submission($sub, 'unused', "$tmp/missing") === false, 'unknown commit: falls back to branch head');
    $sub->branch = 'does-not-exist-xyz';
    try { $a->clone_submission($sub, 'unused', "$tmp/nobranch"); check(false, 'missing branch throws'); }
    catch (moodle_exception $e) { check($e->errorcode === 'error:clone:branchgone', 'missing branch: branchgone'); }
    // Private (here: nonexistent) repository with a bogus token: GitHub answers 401, the helper
    // supplies the credentials, git fails fast instead of waiting for a password prompt.
    $a->useauth = true;
    $start = time();
    $priv = (object)['repositoryowner' => 'zz-no-such-user-8812', 'repositoryname' => 'zz-private', 'branch' => 'main', 'commitsha' => null];
    try { $a->clone_submission($priv, 'ghu_bogus', "$tmp/private"); check(false, 'private repo with bogus token throws'); }
    catch (moodle_exception $e) {
        check(in_array($e->errorcode, ['error:clone:tokenrejected', 'error:clone:notaccessible'], true), 'private repo: explicit reason (' . $e->errorcode . ')');
    }
    check(time() - $start < 60, 'no hang on credentials');
    $a->useauth = false;
    $a->useauth = true;
    $sub->branch = 'master';
    // Inconclusive behind a proxy that injects its own GitHub credentials.
    try { $a->clone_submission($sub, 'ghu_invalid_token', "$tmp/badtoken"); echo "  INFO: invalid token accepted (proxy-managed auth?)\n"; }
    catch (moodle_exception $e) { check($e->errorcode === 'error:clonefailed', 'invalid token: clone fails cleanly (no prompt hang)'); }
    $a->useauth = false;
}
$sub = (object)['repositoryowner' => 'javascript:x', 'repositoryname' => 'r', 'branch' => 'main', 'commitsha' => null];
try { $a->clone_submission($sub, 't', "$tmp/x"); check(false, 'invalid owner throws'); }
catch (moodle_exception $e) { check($e->errorcode === 'error:invalidrepo', 'invalid owner refused before running git'); }
$sub = (object)['repositoryowner' => 'o', 'repositoryname' => 'r', 'branch' => '--upload-pack=touch /tmp/pwned', 'commitsha' => null];
try { $a->clone_submission($sub, 't', "$tmp/x"); check(false, 'option injection throws'); }
catch (moodle_exception $e) { check($e->errorcode === 'error:invalidrepo', 'option-like branch refused'); }

// Zip skips symlinks (no local file disclosure).
@mkdir("$tmp/zipsrc/repo/.git", 0777, true);
file_put_contents("$tmp/zipsrc/repo/README.md", 'hello');
file_put_contents("$tmp/zipsrc/repo/.git/HEAD", 'ref');
symlink('/etc/passwd', "$tmp/zipsrc/repo/leak");
$a->zip_directory("$tmp/zipsrc", "$tmp/out.zip");
$zip = new ZipArchive(); $zip->open("$tmp/out.zip");
$names = []; for ($k = 0; $k < $zip->numFiles; $k++) { $names[] = $zip->getNameIndex($k); }
check(in_array('repo/README.md', $names) && in_array('repo/.git/HEAD', $names), 'zip contains files and .git');
check(!in_array('repo/leak', $names), 'zip skips symlinks');
shell_exec('rm -rf ' . escapeshellarg($tmp));

echo "\n$count checks, $failures failure(s)\n";
exit($failures ? 1 : 0);
