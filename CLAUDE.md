# CLAUDE.md - AI Assistant Guide for Moodle GitHub Plugins

This document provides comprehensive guidance for AI assistants (like Claude) working on this codebase. It explains the project structure, development workflows, and key conventions to follow.

## Table of Contents

1. [Project Overview](#project-overview)
2. [Codebase Structure](#codebase-structure)
3. [Development Workflows](#development-workflows)
4. [Moodle Conventions](#moodle-conventions)
5. [Version Management](#version-management)
6. [Database Schema](#database-schema)
7. [Security Considerations](#security-considerations)
8. [Testing Guidelines](#testing-guidelines)
9. [Common Tasks](#common-tasks)
10. [Troubleshooting](#troubleshooting)

---

## Project Overview

### What This Is

A **Moodle plugin monorepo** containing two interdependent plugins that enable students to submit GitHub repositories as assignments:

1. **`local_githubauth`** - Local plugin for GitHub OAuth authentication
2. **`mod_githubsubmission`** - Activity module for GitHub repository submissions

### Technology Stack

- **Language**: PHP 7.3+
- **Platform**: Moodle 3.11+
- **APIs**: GitHub REST API v3
- **Database**: Moodle XMLDB (supports MySQL, PostgreSQL, etc.)
- **License**: GNU GPL v3

### Key Features

- GitHub OAuth integration for secure authentication
- Repository selection and branch submission tracking
- Teacher grading interface with commit history
- Completion tracking
- Full Moodle permissions system integration

---

## Codebase Structure

### Directory Layout

```
moodle_github/
├── .github/
│   ├── workflows/
│   │   ├── ci.yml                # Lint (PHP 7.3-8.3), static checks, standalone tests
│   │   ├── auto-release.yml      # Automatic releases on push to main
│   │   └── release.yml           # Manual release workflow
│   ├── AUTOMATION.md             # Automation documentation
│   └── CONTRIBUTING.md           # Contribution guidelines
│
├── local/githubauth/             # GitHub Authentication Plugin
│   ├── classes/
│   │   ├── github_api.php        # GitHub REST client (status handling, pagination, validators)
│   │   ├── token_manager.php     # Token storage (encrypted), refresh (locked), validation
│   │   ├── oauth_session.php     # OAuth state / return URL kept in the session
│   │   ├── observer.php          # Deletes tokens of deleted users
│   │   └── privacy/provider.php  # GDPR provider
│   ├── db/                       # access.php, events.php, install.xml, upgrade.php
│   ├── lang/{en,fr}/             # Language strings (keep both in sync)
│   ├── callback.php              # OAuth / GitHub App installation callback
│   ├── link.php                  # Account linking page
│   ├── lib.php                   # User preferences navigation
│   ├── settings.php              # Admin settings page
│   └── version.php               # Plugin metadata
│
├── mod/githubsubmission/         # GitHub Submission Activity Module
│   ├── amd/{src,build}/gitgraph.js   # Commit graph (build = copy of src, ES5)
│   ├── backup/moodle2/           # Backup / restore
│   ├── classes/
│   │   ├── completion/custom_completion.php
│   │   ├── dates.php             # Activity dates on the course page
│   │   ├── event/                # Viewed, instance list viewed, submission created/updated
│   │   ├── form/                 # submit_form, grade_form
│   │   ├── local/
│   │   │   ├── github_links.php        # Safe https://github.com URL builders
│   │   │   ├── repository_archiver.php # git clone + ZIP (token via credential helper + env, no symlinks)
│   │   │   ├── repository_browser.php  # Files / history rendering (escaped)
│   │   │   ├── submission_window.php   # Opening / due / cut-off rules
│   │   │   ├── submissions.php         # Submission persistence, events, completion
│   │   │   └── ui.php                  # Shared rendering helpers
│   │   └── privacy/provider.php  # GDPR provider
│   ├── db/                       # access.php, install.xml, upgrade.php
│   ├── lang/{en,fr}/             # Language strings (keep both in sync)
│   ├── download_all.php          # ZIP of every submission
│   ├── download_repo.php         # ZIP of one submission (pinned to the submitted commit)
│   ├── grade.php                 # Grade one student
│   ├── grading.php               # Submissions list for teachers
│   ├── index.php                 # List of instances in course
│   ├── lib.php                   # Moodle callbacks (grades, completion, reset...)
│   ├── mod_form.php              # Activity configuration form
│   ├── repository_viewer.php     # Repository viewer (files / history)
│   ├── styles.css                # Plugin styles (auto-loaded by Moodle)
│   ├── submit.php                # Student submission page
│   ├── view.php                  # Main activity view
│   └── version.php               # Plugin metadata
│
├── docs/AUDIT.md                 # Audit report (2026-11) and remaining technical debt
├── scripts/
│   ├── check.sh                  # All checks that do not need Moodle (run before committing)
│   ├── check_strings.py          # Language string consistency
│   └── version-bump.sh           # Automated version management script
├── tests/
│   ├── standalone/run.php        # Plugin classes tested against Moodle stubs
│   └── js/gitgraph_test.js       # Commit graph layout tests
│
├── CHANGELOG.md                  # Project changelog
├── README.md                     # User documentation
└── CLAUDE.md                     # This file
```

### Plugin Interdependency

**Important**: `mod_githubsubmission` depends on `local_githubauth`:

```php
// In mod/githubsubmission/version.php
$plugin->dependencies = array(
    'local_githubauth' => 2026110100  // Minimum version, kept equal by version-bump.sh
);
```

**Both plugins must always have identical version numbers.**

---

## Development Workflows

### Conventional Commits (CRITICAL)

This project uses **Conventional Commits** for automatic versioning. All commits MUST follow this format:

```
<type>(<scope>): <subject>

[optional body]

[optional footer]
```

#### Commit Types and Version Bumps

| Type | Description | Version Bump | Example |
|------|-------------|--------------|---------|
| `feat:` | New feature | **Minor** (1.x.0) | `feat(submission): add branch filtering` |
| `fix:` | Bug fix | **Patch** (1.0.x) | `fix(auth): handle token expiry` |
| `docs:` | Documentation | None | `docs: update installation guide` |
| `style:` | Code formatting | None | `style: fix indentation` |
| `refactor:` | Code refactoring | None | `refactor(api): simplify error handling` |
| `perf:` | Performance | **Patch** | `perf(api): cache repository list` |
| `test:` | Tests | None | `test: add API integration tests` |
| `chore:` | Maintenance | None | `chore: update dependencies` |
| `BREAKING CHANGE:` | Breaking changes | **Major** (x.0.0) | See below |

#### Commit Scopes

Common scopes for this project:

- `auth` - Authentication and OAuth
- `submission` - Submission functionality
- `grading` - Grading interface
- `api` - GitHub API integration
- `db` - Database changes
- `ui` - User interface
- `config` - Configuration

#### Examples

```bash
# New feature (minor bump)
git commit -m "feat(submission): add support for private repositories"

# Bug fix (patch bump)
git commit -m "fix(auth): prevent duplicate token creation"

# Breaking change (major bump)
git commit -m "feat(api)!: migrate to GitHub API v4

BREAKING CHANGE: Minimum PHP version is now 7.4.
All custom API extensions must be updated."

# No version bump
git commit -m "docs: add troubleshooting section to README"
```

### Automated Release Process

#### On Push to Main

When code is pushed to `main` branch:

1. **Auto-release workflow** (`auto-release.yml`) triggers
2. Analyzes commits since last tag
3. Determines version bump type (major/minor/patch)
4. Runs `scripts/version-bump.sh` to update versions
5. Commits version changes with `[skip ci]` flag
6. Creates Git tag (e.g., `v1.2.3`)
7. Generates categorized changelog
8. Creates 3 plugin archives:
   - `local_githubauth_X.Y.Z.zip`
   - `mod_githubsubmission_X.Y.Z.zip`
   - `moodle_github_plugins_X.Y.Z.zip`
9. Publishes GitHub release

#### Skip Conditions

Workflow will NOT run if:
- Commit message starts with `chore: bump version`
- Only `version.php` files changed
- Not on `main` branch

#### Manual Release

To manually trigger a release:

1. Go to **Actions** > **Create Release**
2. Click **Run workflow**
3. Select version type: `patch`, `minor`, or `major`
4. Workflow creates release immediately

### Branch Strategy

- **`main`** - Stable branch, protected
  - All releases happen from here
  - Requires PR reviews (recommended)
  - Triggers automatic releases

- **Feature branches** - `feat/description` or `fix/description`
  - Create from `main`
  - Submit via Pull Request
  - Use conventional commit format

### Pull Request Workflow

```bash
# 1. Create feature branch
git checkout -b feat/my-feature

# 2. Make changes
# ... edit files ...

# 3. Commit with conventional format
git add .
git commit -m "feat(scope): description of change"

# 4. Push to feature branch
git push origin feat/my-feature

# 5. Create PR to main
# 6. After merge, automatic release happens
```

---

## Moodle Conventions

### General PHP Standards

#### File Header (REQUIRED)

Every PHP file must start with:

```php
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
 * Brief description of file
 *
 * @package    plugin_name
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
```

#### Security Check (REQUIRED)

**Every file** must include:

```php
defined('MOODLE_INTERNAL') || die();
```

This prevents direct access to PHP files.

#### PHPDoc Comments (REQUIRED)

All functions and classes must have PHPDoc:

```php
/**
 * Brief description of function
 *
 * Longer description if needed.
 *
 * @param string $param1 Description of param1
 * @param int $param2 Description of param2
 * @return bool True on success, false otherwise
 * @throws moodle_exception If something fails
 */
function my_function($param1, $param2) {
    // Implementation
}
```

### Moodle-Specific Patterns

#### Database Access

Always use the global `$DB` object:

```php
global $DB;

// Insert
$id = $DB->insert_record('tablename', $dataobject);

// Update
$DB->update_record('tablename', $dataobject);

// Select
$record = $DB->get_record('tablename', ['id' => $id]);
$records = $DB->get_records('tablename', ['field' => 'value']);

// Delete
$DB->delete_records('tablename', ['id' => $id]);
```

**Never use raw SQL unless absolutely necessary.**

#### Capability Checks

Always check permissions:

```php
// Check if user has capability
require_capability('mod/githubsubmission:submit', $context);

// Check without exception
if (has_capability('mod/githubsubmission:grade', $context)) {
    // Allow grading
}
```

#### Context Objects

Always work with context:

```php
// Course module context
$context = context_module::instance($cm->id);

// Course context
$context = context_course::instance($courseid);

// System context
$context = context_system::instance();
```

#### Language Strings

Use `get_string()` for all user-facing text:

```php
// Format: get_string('identifier', 'component', $a)
echo get_string('pluginname', 'mod_githubsubmission');

// With variable substitution
$a = new stdClass();
$a->name = 'John';
$a->grade = 95;
echo get_string('gradereport', 'mod_githubsubmission', $a);
```

Define strings in `lang/en/pluginname.php`:

```php
$string['pluginname'] = 'GitHub Submission';
$string['gradereport'] = '{$a->name} received {$a->grade}%';
```

#### Forms (moodleform)

Use Moodle's form API:

```php
class my_form extends moodleform {
    public function definition() {
        $mform = $this->_form;

        // Add elements
        $mform->addElement('text', 'name', get_string('name'));
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        $this->add_action_buttons();
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (empty($data['name'])) {
            $errors['name'] = get_string('required');
        }

        return $errors;
    }
}
```

#### URL Building

Use `moodle_url`:

```php
$url = new moodle_url('/mod/githubsubmission/view.php', ['id' => $cm->id]);
redirect($url);

// Output URL
echo $OUTPUT->single_button($url, get_string('submit'));
```

#### Page Setup

Standard page setup pattern:

```php
require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);  // Course module ID

$cm = get_coursemodule_from_id('githubsubmission', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$githubsubmission = $DB->get_record('githubsubmission', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/githubsubmission:view', $context);

$PAGE->set_url('/mod/githubsubmission/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($githubsubmission->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

echo $OUTPUT->header();
// ... content ...
echo $OUTPUT->footer();
```

### Activity Module Required Functions

All activity modules (`mod_*`) must define these functions in `lib.php`:

```php
// Feature support
function pluginname_supports($feature) { }

// CRUD operations
function pluginname_add_instance($data, $mform = null) { }
function pluginname_update_instance($data, $mform = null) { }
function pluginname_delete_instance($id) { }

// Grading (if FEATURE_GRADE_HAS_GRADE)
function pluginname_grade_item_update($instance, $grades = null) { }
function pluginname_grade_item_delete($instance) { }
function pluginname_update_grades($instance, $userid = 0, $nullifnone = true) { }

// Completion (if FEATURE_COMPLETION_HAS_RULES)
function pluginname_get_completion_state($course, $cm, $userid, $type) { }
```

### Namespaces and Autoloading

Classes in `classes/` directory are autoloaded:

```
File: local/githubauth/classes/github_api.php
Namespace: local_githubauth
Class: github_api
Full name: \local_githubauth\github_api

Usage:
$api = new \local_githubauth\github_api($token);
```

**Pattern**: `{component}\{optional_subnamespace}\{classname}`

### Database Schema (XMLDB)

Database schemas are defined in `db/install.xml`:

```xml
<?xml version="1.0" encoding="UTF-8" ?>
<XMLDB PATH="component/db" VERSION="YYYYMMDD">
  <TABLES>
    <TABLE NAME="tablename">
      <FIELDS>
        <FIELD NAME="id" TYPE="int" LENGTH="10" NOTNULL="true" SEQUENCE="true"/>
        <FIELD NAME="name" TYPE="char" LENGTH="255" NOTNULL="true"/>
        <FIELD NAME="timecreated" TYPE="int" LENGTH="10" NOTNULL="true"/>
      </FIELDS>
      <KEYS>
        <KEY NAME="primary" TYPE="primary" FIELDS="id"/>
      </KEYS>
      <INDEXES>
        <INDEX NAME="name_idx" UNIQUE="false" FIELDS="name"/>
      </INDEXES>
    </TABLE>
  </TABLES>
</XMLDB>
```

**Table naming**:
- Activity modules: `{modulename}` and `{modulename}_{suffix}`
- Local plugins: `local_{pluginname}_{suffix}`

### Events

Trigger events for logging:

```php
// In classes/event/course_module_viewed.php
namespace mod_githubsubmission\event;

class course_module_viewed extends \core\event\course_module_viewed {
    protected function init() {
        $this->data['objecttable'] = 'githubsubmission';
        parent::init();
    }
}

// Triggering the event
$event = \mod_githubsubmission\event\course_module_viewed::create([
    'objectid' => $githubsubmission->id,
    'context' => $context
]);
$event->add_record_snapshot('githubsubmission', $githubsubmission);
$event->trigger();
```

---

## Version Management

### Dual Versioning System

This project maintains two version formats:

1. **Semantic Version** (Git tags): `v1.2.3`
   - Human-readable
   - Used in Git tags and GitHub releases
   - Stored in `$plugin->release`

2. **Moodle Version** (Numeric): `2025111803`
   - Format: `YYYYMMDDXX` where XX is patch counter (00-99)
   - Required by Moodle
   - Stored in `$plugin->version`

### Version File Structure

```php
// local/githubauth/version.php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_githubauth';
$plugin->version = 2025111803;           // Moodle version YYYYMMDDXX
$plugin->requires = 2021051700;          // Requires Moodle 3.11.0
$plugin->maturity = MATURITY_STABLE;
$plugin->release = 'v1.2.3';             // Semantic version
```

```php
// mod/githubsubmission/version.php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'mod_githubsubmission';
$plugin->version = 2025111803;           // Must match local_githubauth
$plugin->requires = 2021051700;
$plugin->maturity = MATURITY_STABLE;
$plugin->release = 'v1.2.3';
$plugin->dependencies = array(
    'local_githubauth' => 2025111803     // Minimum version (kept equal by the bump script)
);
```

### Version Bump Script

Location: `scripts/version-bump.sh`

**Usage**:

```bash
# Automatic detection from commits
./scripts/version-bump.sh

# Manual specification
./scripts/version-bump.sh patch   # 1.0.0 → 1.0.1
./scripts/version-bump.sh minor   # 1.0.0 → 1.1.0
./scripts/version-bump.sh major   # 1.0.0 → 2.0.0
```

**What it does**:

1. Reads current version from Git tags
2. Bumps version according to type
3. Converts to Moodle format (YYYYMMDDXX)
4. Updates both `version.php` files
5. Updates dependency in `mod_githubsubmission`
6. Exports variables for GitHub Actions

**IMPORTANT**: Version numbers are synchronized automatically by the CI/CD system. Do NOT manually edit `version.php` files, **except** when adding a `db/upgrade.php` step: bump `$plugin->version` (both plugins and the dependency, same value) to the savepoint so the upgrade runs. `scripts/check.sh` fails if a savepoint is higher than the plugin version.

### Maturity Levels

```php
$plugin->maturity = MATURITY_ALPHA;      // Alpha quality
$plugin->maturity = MATURITY_BETA;       // Beta quality
$plugin->maturity = MATURITY_RC;         // Release candidate
$plugin->maturity = MATURITY_STABLE;     // Production ready
```

---

## Database Schema

### Tables Overview

#### `local_githubauth_tokens`

Stores GitHub OAuth tokens for users.

| Field | Type | Description |
|-------|------|-------------|
| `id` | int(10) | Primary key |
| `userid` | int(10) | Foreign key to `mdl_user.id` |
| `githubusername` | varchar(255) | GitHub username |
| `accesstoken` | text | Access token, encrypted with `\core\encryption` |
| `refreshtoken` | text | Refresh token (expiring GitHub App tokens), encrypted |
| `expiresat` | int(10) | Access token expiry (NULL = never) |
| `lastvalidated` | int(10) | Last successful validation (1 h cache) |
| `installationid` | int(10) | GitHub App installation ID |
| `tokentype` | varchar(50) | Token type (usually "bearer") |
| `scope` | text | OAuth scopes granted |
| `timecreated` | int(10) | Unix timestamp |
| `timemodified` | int(10) | Unix timestamp |

**Indexes**:
- Unique index on `userid` (one token per user)

#### `githubsubmission`

Activity instances.

| Field | Type | Description |
|-------|------|-------------|
| `id` | int(10) | Primary key |
| `course` | int(10) | Foreign key to `mdl_course.id` |
| `name` | varchar(255) | Activity name |
| `intro` | text | Activity description |
| `introformat` | int(4) | Text format (0=Moodle, 1=HTML, etc.) |
| `grade` | int(10) | Maximum points (> 0), scale id (< 0), 0 = no grading |
| `allowsubmissionsfromdate` | int(10) | Opening date (0 = none) |
| `duedate` | int(10) | Due date (Unix timestamp, 0 = no due date) |
| `cutoffdate` | int(10) | Cut-off date (Unix timestamp, 0 = none) |
| `allowlatesubmissions` | int(2) | Allow late submissions (0 or 1) |
| `completionsubmit` | int(1) | Completion requires a submission |
| `timecreated` | int(10) | Unix timestamp |
| `timemodified` | int(10) | Unix timestamp |

#### `githubsubmission_subs`

Student submissions.

| Field | Type | Description |
|-------|------|-------------|
| `id` | int(10) | Primary key |
| `githubsubmission` | int(10) | Foreign key to `githubsubmission.id` |
| `userid` | int(10) | Foreign key to `mdl_user.id` |
| `repositoryurl` | varchar(512) | Canonical URL rebuilt from owner/name (never rendered: use `github_links`) |
| `repositoryowner` | varchar(255) | Repository owner (user/org) |
| `repositoryname` | varchar(255) | Repository name |
| `branch` | varchar(255) | Submitted branch name |
| `commitsha` | varchar(40) | Commit SHA at submission time (viewer and ZIPs are pinned to it) |
| `timesubmitted` | int(10) | Unix timestamp |
| `timemodified` | int(10) | Unix timestamp |

**Indexes**:
- Unique composite index on `(githubsubmission, userid)` - one submission per user per activity

---

## Security Considerations

### Critical Security Patterns

#### 1. Input Validation

Always validate and clean input:

```php
// Required parameter with type validation
$id = required_param('id', PARAM_INT);
$name = required_param('name', PARAM_TEXT);
$url = required_param('url', PARAM_URL);

// Optional parameter
$page = optional_param('page', 0, PARAM_INT);

// PARAM types:
// PARAM_INT, PARAM_TEXT, PARAM_ALPHA, PARAM_ALPHANUMEXT
// PARAM_EMAIL, PARAM_URL, PARAM_RAW (use carefully!)
```

#### 2. SQL Injection Prevention

**Never concatenate SQL**. Use placeholders:

```php
// WRONG - SQL Injection vulnerability
$DB->get_record_sql("SELECT * FROM {user} WHERE username = '$username'");

// CORRECT - Use placeholders
$DB->get_record_sql(
    "SELECT * FROM {user} WHERE username = :username",
    ['username' => $username]
);

// BETTER - Use high-level methods
$DB->get_record('user', ['username' => $username]);
```

#### 3. Cross-Site Scripting (XSS) Prevention

Clean output:

```php
// For HTML output
echo s($usertext);                    // HTML entities
echo format_string($text);            // Moodle formatting
echo format_text($text, $format);     // Rich text with format

// For JavaScript
echo json_encode($data);              // JSON encoding
```

#### 4. Cross-Site Request Forgery (CSRF) Prevention

Use sesskey:

```php
// In form
$mform->addElement('hidden', 'sesskey', sesskey());

// In link
$url = new moodle_url('/path/to/action.php', [
    'id' => $id,
    'sesskey' => sesskey()
]);

// In action handler
require_sesskey();  // Throws exception if invalid
```

#### 5. Capability Checks

**Always** check permissions:

```php
// Required capability (throws exception)
require_capability('mod/githubsubmission:submit', $context);

// Optional check
if (has_capability('mod/githubsubmission:grade', $context)) {
    // Show grading interface
}

// Check for specific user
has_capability('mod/githubsubmission:view', $context, $userid);
```

#### 6. Token Storage

Tokens are encrypted at rest with `\core\encryption` (site key in `$CFG->dataroot/secret/key`).
Always go through `token_manager`, never read `local_githubauth_tokens` directly:

```php
// Valid (refreshed if needed) token record of a user, false if not linked.
$token = \local_githubauth\token_manager::get_valid_token($userid);

// API client authenticated as the student (teachers pass the student's id).
$api = \local_githubauth\token_manager::get_api_for_user($studentid);
```

Only an HTTP 401 makes a token invalid: rate limits and network errors must never delete it.
Never put a token in a URL or on a command line (see `repository_archiver`).

A GitHub App user token only reaches repositories covered by the student's installation of the app.
Everything a teacher opens on github.com uses the teacher's own GitHub session (404 on private repos):
teacher-facing links must go through the repository viewer (`ui::viewer_url()`), which uses the student's token.

#### 7. Untrusted GitHub Data

File names, branch names, commit messages and GitHub profile fields are attacker controlled
(git allows `<` and `>` in names). Escape everything with `s()`, build GitHub links with
`\mod_githubsubmission\local\github_links` and validate names with the `github_api::is_valid_*`
helpers.

### Security Capabilities

Defined in `db/access.php`:

```php
// local/githubauth/db/access.php
$capabilities = [
    'local/githubauth:manage' => [
        'riskbitmask' => RISK_CONFIG,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW
        ]
    ],
    'local/githubauth:link' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'user' => CAP_ALLOW
        ]
    ],
];

// mod/githubsubmission/db/access.php
$capabilities = [
    'mod/githubsubmission:addinstance' => [
        'riskbitmask' => RISK_XSS,
        'captype' => 'write',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes' => [
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW
        ]
    ],
    'mod/githubsubmission:submit' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_MODULE,
        'archetypes' => [
            'student' => CAP_ALLOW
        ]
    ],
    'mod/githubsubmission:grade' => [
        'riskbitmask' => RISK_XSS,
        'captype' => 'write',
        'contextlevel' => CONTEXT_MODULE,
        'archetypes' => [
            'teacher' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW
        ]
    ],
    'mod/githubsubmission:view' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_MODULE,
        'archetypes' => [
            'student' => CAP_ALLOW,
            'teacher' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW
        ]
    ],
];
```

---

## Testing Guidelines

### Automated Checks

Run before every commit (also run by `.github/workflows/ci.yml`):

```bash
scripts/check.sh            # lint, XMLDB, version sync, language strings, JS and standalone tests
scripts/check.sh --lint-only
php tests/standalone/run.php --network   # also clones a public repository with real git
```

The standalone suite runs the plugin classes against Moodle stubs: it does not replace PHPUnit /
Behat tests inside Moodle (recommended next step: `moodle-plugin-ci`).

### Manual Testing Checklist

Before committing any changes, test these workflows:

#### Authentication Flow
- [ ] Link GitHub account as student
- [ ] Unlink GitHub account
- [ ] OAuth callback works correctly
- [ ] Token is stored securely
- [ ] Test with expired/invalid token
- [ ] Error messages are user-friendly

#### Submission Flow
- [ ] Create new submission activity as teacher
- [ ] Configure activity settings (dates, grade)
- [ ] View activity as student
- [ ] Select repository from dropdown
- [ ] Submit repository with default branch
- [ ] Submit with custom branch
- [ ] Re-submit (update existing submission)
- [ ] Test submission after due date (if late submissions disabled)

#### Grading Flow
- [ ] View submissions list as teacher
- [ ] Click on individual submission
- [ ] Verify repository link works
- [ ] Verify branch link works
- [ ] Verify commit SHA link works
- [ ] View commit history
- [ ] Assign grade (if grading enabled)

#### Permission Testing
- [ ] Guest cannot access activity
- [ ] Student can submit but not grade
- [ ] Teacher can grade but not reconfigure
- [ ] Admin can do everything

#### Edge Cases
- [ ] User with no GitHub account linked
- [ ] User with no repositories
- [ ] Repository with no branches
- [ ] Private repositories (requires proper OAuth scope)
- [ ] Network errors from GitHub API
- [ ] Invalid OAuth credentials in settings
- [ ] Submission before activity is published
- [ ] Browser back button after submission

### Moodle Environment Testing

Test in multiple Moodle versions:

- **Moodle 3.11** (minimum requirement)
- **Moodle 4.0+** (latest LTS)
- **Moodle 4.5+** (latest stable)

Test in multiple PHP versions:

- **PHP 7.3** (minimum requirement)
- **PHP 7.4**
- **PHP 8.0+**

### Browser Testing

Test in multiple browsers:

- Chrome/Chromium
- Firefox
- Safari
- Edge

### Database Testing

Test with multiple databases:

- MySQL/MariaDB
- PostgreSQL
- (Moodle handles compatibility via XMLDB)

---

## Common Tasks

### Adding a New Feature

1. **Create feature branch**:
   ```bash
   git checkout -b feat/description-of-feature
   ```

2. **Implement the feature**:
   - Follow Moodle conventions (see above)
   - Add PHPDoc comments
   - Add language strings to `lang/en/`
   - Add database changes to `db/install.xml` (if needed)
   - Add capabilities to `db/access.php` (if needed)

3. **Test thoroughly** using checklist above

4. **Commit with conventional format**:
   ```bash
   git add .
   git commit -m "feat(scope): description of feature

   More detailed explanation if needed."
   ```

5. **Push and create PR**:
   ```bash
   git push origin feat/description-of-feature
   # Create PR to main branch
   ```

6. **After merge**: Automatic release will be created

### Adding a Database Table

1. **Edit `db/install.xml`**:
   ```xml
   <TABLE NAME="tablename">
     <FIELDS>
       <FIELD NAME="id" TYPE="int" LENGTH="10" NOTNULL="true" SEQUENCE="true"/>
       <!-- Add more fields -->
     </FIELDS>
     <KEYS>
       <KEY NAME="primary" TYPE="primary" FIELDS="id"/>
     </KEYS>
   </TABLE>
   ```

2. **For existing installations**, create `db/upgrade.php`:
   ```php
   function xmldb_local_githubauth_upgrade($oldversion) {
       global $DB;
       $dbman = $DB->get_manager();

       if ($oldversion < 2025111901) {
           // Define table
           $table = new xmldb_table('tablename');
           // Add fields...

           if (!$dbman->table_exists($table)) {
               $dbman->create_table($table);
           }

           upgrade_plugin_savepoint(true, 2025111901, 'local', 'githubauth');
       }

       return true;
   }
   ```

3. **Update version number** in `version.php`

4. **Test**: Uninstall and reinstall plugin, or run upgrade

### Adding a Language String

1. **Add to `lang/en/pluginname.php`**:
   ```php
   $string['identifier'] = 'English text';
   $string['with_variable'] = 'Hello {$a->name}';
   ```

2. **Use in code**:
   ```php
   echo get_string('identifier', 'mod_githubsubmission');

   $a = new stdClass();
   $a->name = 'John';
   echo get_string('with_variable', 'mod_githubsubmission', $a);
   ```

### Adding a Capability

1. **Define in `db/access.php`**:
   ```php
   $capabilities = [
       'mod/githubsubmission:newcapability' => [
           'riskbitmask' => RISK_XSS,
           'captype' => 'write',
           'contextlevel' => CONTEXT_MODULE,
           'archetypes' => [
               'teacher' => CAP_ALLOW,
               'editingteacher' => CAP_ALLOW,
           ]
       ],
   ];
   ```

2. **Add language string**:
   ```php
   $string['githubsubmission:newcapability'] = 'Description of capability';
   ```

3. **Use in code**:
   ```php
   require_capability('mod/githubsubmission:newcapability', $context);
   ```

4. **Bump plugin version** and reinstall/upgrade

### Adding a New Page

1. **Create PHP file** (e.g., `newpage.php`):
   ```php
   <?php
   require_once(__DIR__ . '/../../config.php');

   // Parameters
   $id = required_param('id', PARAM_INT);

   // Load data
   $cm = get_coursemodule_from_id('githubsubmission', $id);
   $course = $DB->get_record('course', ['id' => $cm->course]);
   $githubsubmission = $DB->get_record('githubsubmission', ['id' => $cm->instance]);

   // Security
   require_login($course, true, $cm);
   $context = context_module::instance($cm->id);
   require_capability('mod/githubsubmission:view', $context);

   // Page setup
   $PAGE->set_url('/mod/githubsubmission/newpage.php', ['id' => $cm->id]);
   $PAGE->set_title(get_string('pagetitle', 'mod_githubsubmission'));
   $PAGE->set_heading($course->fullname);
   $PAGE->set_context($context);

   // Output
   echo $OUTPUT->header();
   echo $OUTPUT->heading(get_string('pageheading', 'mod_githubsubmission'));
   // ... content ...
   echo $OUTPUT->footer();
   ```

2. **Add language strings**

3. **Link from other pages**:
   ```php
   $url = new moodle_url('/mod/githubsubmission/newpage.php', ['id' => $cm->id]);
   echo html_writer::link($url, get_string('linktext', 'mod_githubsubmission'));
   ```

### Debugging

Enable debugging in Moodle:

1. **Site administration** > **Development** > **Debugging**
2. Set "Debug messages" to **DEVELOPER**
3. Set "Display debug messages" to **Yes**

Use Moodle's debugging functions:

```php
// Development debugging (only shown if debugging enabled)
debugging('Debug message', DEBUG_DEVELOPER);

// Log to error log
error_log('Error message');

// Dump variable
print_object($variable);

// Die with debug info
print_error('erroridentifier', 'mod_githubsubmission', $url, $a);
```

---

## Troubleshooting

### Common Issues and Solutions

#### Plugin not appearing after installation

**Cause**: Cache not cleared or version issue

**Solution**:
```bash
# Clear all caches
php admin/cli/purge_caches.php

# Or via web interface:
# Site administration > Development > Purge all caches
```

#### Database schema not created

**Cause**: Syntax error in `db/install.xml`

**Solution**:
1. Check XML syntax (must be valid)
2. Validate with Moodle's XMLDB editor
3. Check Moodle error logs
4. Uninstall and reinstall plugin

#### OAuth callback fails

**Possible causes**:
- Incorrect GitHub App callback URL
- Client ID/Secret mismatch
- Session issues

**Solution**:
1. Verify callback URL in GitHub App matches:
   `https://yourmoodle.com/local/githubauth/callback.php`
2. Check Client ID and Secret in plugin settings
3. Check PHP session configuration
4. Check error logs for specific error messages

#### GitHub API returns 401 Unauthorized

**Cause**: Token expired or invalid

**Solution**:
1. Check token exists in database
2. Test token manually with curl:
   ```bash
   curl -H "Authorization: Bearer TOKEN" https://api.github.com/user
   ```
3. Re-link GitHub account
4. Tokens are refreshed automatically when GitHub App token expiration is enabled

#### Version dependency error

**Error**: "mod_githubsubmission requires local_githubauth version X"

**Solution**:
1. Ensure both plugins have **identical** version numbers
2. Run version bump script:
   ```bash
   ./scripts/version-bump.sh patch
   ```
3. Reinstall both plugins

#### Permission denied errors

**Cause**: Missing capability check or wrong capability

**Solution**:
1. Verify capability exists in `db/access.php`
2. Check role assignments in Moodle
3. Verify context level is correct
4. Reset role permissions: Site administration > Users > Permissions > Define roles

#### Language strings not appearing

**Cause**: Cache or syntax error

**Solution**:
1. Purge all caches
2. Check syntax in `lang/en/pluginname.php`
3. Verify file encoding (UTF-8)
4. Check string identifier matches code

### Useful Moodle CLI Commands

```bash
# Purge caches
php admin/cli/purge_caches.php

# Upgrade database
php admin/cli/upgrade.php

# Install plugin
php admin/cli/upgrade.php --non-interactive

# Check requirements
php admin/cli/check_database_schema.php

# Uninstall plugin
php admin/cli/uninstall_plugins.php --plugins=mod_githubsubmission

# List plugins
php admin/cli/uninstall_plugins.php --show-all
```

### Checking Logs

1. **Moodle logs**: Site administration > Reports > Logs
2. **PHP error log**: Check server error logs
3. **Database logs**: Check database query logs
4. **GitHub API logs**: Check network tab in browser dev tools

---

## Additional Resources

### Official Documentation

- **Moodle Developer Docs**: https://moodledev.io/
- **Moodle Coding Style**: https://moodledev.io/general/development/policies/codingstyle
- **GitHub API Docs**: https://docs.github.com/en/rest
- **Conventional Commits**: https://www.conventionalcommits.org/
- **Semantic Versioning**: https://semver.org/

### Project Documentation

- **README.md** - User installation and setup guide
- **CHANGELOG.md** - Version history and changes
- **CONTRIBUTING.md** - Contribution guidelines
- **.github/AUTOMATION.md** - CI/CD automation details

### Useful Moodle APIs

- **Database API**: https://moodledev.io/docs/apis/core/dml
- **Form API**: https://moodledev.io/docs/apis/subsystems/form
- **Access API**: https://moodledev.io/docs/apis/subsystems/access
- **Grading API**: https://moodledev.io/docs/apis/subsystems/grade
- **Event API**: https://moodledev.io/docs/apis/core/events

---

## Quick Reference

### File Checklist for New Plugin

- [ ] `version.php` - Plugin metadata
- [ ] `lang/en/pluginname.php` - Language strings
- [ ] `db/access.php` - Capability definitions
- [ ] `db/install.xml` - Database schema (if needed)
- [ ] `classes/` - Autoloaded classes
- [ ] `README.md` - User documentation
- [ ] GPL headers on all PHP files

### Activity Module Checklist

All of the above, plus:

- [ ] `lib.php` - Required Moodle functions
- [ ] `mod_form.php` - Activity configuration form
- [ ] `view.php` - Main activity page
- [ ] `index.php` - List of activity instances in course

### Pre-Commit Checklist

- [ ] Code follows Moodle conventions
- [ ] All functions have PHPDoc comments
- [ ] Language strings defined for all user-facing text
- [ ] Security checks in place (require_login, require_capability)
- [ ] Input validated with PARAM_* types
- [ ] Output escaped (s(), format_string(), etc.)
- [ ] Tested manually with checklist
- [ ] Commit message follows Conventional Commits
- [ ] No debugging code left in (print_r, var_dump, etc.)
- [ ] GPL headers present on all files

### Release Checklist

- [ ] All tests pass
- [ ] Documentation updated (README, CHANGELOG)
- [ ] Version numbers synchronized
- [ ] Conventional commit format used
- [ ] PR reviewed and approved
- [ ] Merge to main branch
- [ ] Automatic release created successfully
- [ ] GitHub release notes reviewed
- [ ] Plugin archives downloadable

---

## Contact and Support

**Issues**: https://github.com/BUT-MMI-Beziers/moodle_github/issues
**Discussions**: https://github.com/BUT-MMI-Beziers/moodle_github/discussions

---

*Last Updated: 2026-11-01*
*Version: 1.1*
