# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Audit and refactoring, see [docs/AUDIT.md](docs/AUDIT.md) for the full report.

### Security
- Student access tokens no longer leak into downloaded ZIPs (`.git/config`), process lists or debug output:
  git receives the token through its environment.
- Stored XSS fixed in the repository viewer (file and branch names) and in submission links
  (user supplied repository URL).
- OAuth login CSRF fixed: an authorization code is only exchanged with the session's single-use state.
- Symlinks committed in a repository can no longer make the server package local files.
- Access and refresh tokens are encrypted at rest with the site key (existing tokens are migrated).
- Capability checks added to the account linking pages; repository downloads require a sesskey.

### Fixed
- Linking a GitHub account crashed on Moodle 5.x (`Undefined constant core\encryption::METHOD_OPENSSL`):
  the OpenSSL encryption method no longer exists there.
- A client secret or a token pasted in the Client ID setting is now refused with an explanation, instead of
  sending users to a GitHub 404 page when they link their account. Client ID and secret are trimmed.
- Course backup, import and copy crashed on courses containing the activity (backup code was missing).
- Tokens were deleted on GitHub rate limits and network errors; a token is now discarded only when
  GitHub rejects both the token and its refresh token. Concurrent refreshes are serialised.
- ZIP downloads of private repositories always failed: the token was passed as a user name without
  password, so git tried to prompt for a password on GitHub's 401 and died without a terminal.
  A credential helper now provides it (works with every git version).
- Teachers get an explicit reason when a repository cannot be read (authorisation rejected,
  repository outside the GitHub App installation, branch deleted, GitHub unavailable).
- Due date, cut-off date and "allow late submissions" are enforced; the opening date is enforced on
  the submission page too. Late submissions are flagged.
- The repository viewer and downloads show the commit recorded at submission time instead of the
  current branch head.
- Activity completion: the "submit a repository" rule is stored and evaluated, completion is updated
  on submission and view-only completion works.
- GitHub error documents are no longer treated as data; branches are verified on submission;
  repositories and branches are paginated.
- Grading: input validation (localised decimals), grade 0 displayed, scales supported, regrading no
  longer wipes grades.
- Branch selector, Codespaces link, duplicate and accented student names in downloads, redirect after
  output on the account page, redirect loop when linking fails, HTTP timeouts.
- Minimum Moodle version is really 3.11 (it was declared as 3.10).

### Added
- Configuration check on the settings page: the saved slug and Client ID are checked against GitHub, which
  reports a private app (students get a GitHub 404 page when installing it), a wrong slug, a Client ID of
  another app or a missing Contents permission.
- Privacy API providers (GDPR export and deletion) for both plugins; tokens of deleted users are removed.
- Backup/restore and course reset support.
- Submission created/updated events, instance list viewed event.
- Activity dates on the course page, "Submissions" entry in the activity navigation.
- "Disconnect GitHub account" button (revokes the token on GitHub).
- `scripts/check.sh`, standalone test suite and CI workflow.

### Changed
- Account linking uses the OAuth authorisation (which always redirects back to Moodle) and only sends
  the user to the GitHub App installation page when the app is installed nowhere.
- Teacher links to repositories, branches and commits open the repository viewer (student's
  authorisation); GitHub links are flagged as using the teacher's own account.
- Repository viewer rewritten (AMD commit graph, no inline JavaScript or CSS).
- Unused page `view_submission.php` and dead code removed.

## [1.0.0] - 2025-11-18

### Added
- `local_githubauth` plugin for GitHub OAuth authentication
  - GitHub App configuration (Client ID and Secret)
  - OAuth callback handler
  - User account linking interface
  - Token management and secure storage
  - GitHub API integration for repositories, branches, and commits

- `mod_githubsubmission` activity module
  - Activity configuration form with due dates and grading
  - Repository selection from user's GitHub account
  - Branch selection and commit tracking
  - Submission management and history
  - Grading interface for teachers
  - View submission details with commit history
  - Completion tracking

### Technical Details
- Compatible with Moodle 3.11+
- PHP 7.3+ required
- Full capability/permission system
- Database schemas for tokens and submissions
- Event tracking for submissions
- Privacy API metadata declarations

### Documentation
- Complete README with installation instructions
- GitHub App setup guide
- Usage documentation for students and teachers
- Security considerations

---

## How to Maintain This Changelog

This project uses automated releases based on commit messages. Follow the [Conventional Commits](https://www.conventionalcommits.org/) specification:

### Commit Message Format

```
<type>(<scope>): <subject>

<body>

<footer>
```

### Types

- `feat`: A new feature (triggers **minor** version bump)
- `fix`: A bug fix (triggers **patch** version bump)
- `docs`: Documentation only changes
- `style`: Code style changes (formatting, etc.)
- `refactor`: Code refactoring
- `perf`: Performance improvements
- `test`: Adding or updating tests
- `chore`: Maintenance tasks
- `BREAKING CHANGE`: Breaking API changes (triggers **major** version bump)

### Examples

#### New Feature (minor bump)
```
feat(submission): add support for private repositories

Students can now select and submit private repositories
if they have granted the necessary permissions.
```

#### Bug Fix (patch bump)
```
fix(auth): resolve token refresh issue

Fixed an issue where expired tokens were not properly
refreshed, causing API calls to fail.
```

#### Breaking Change (major bump)
```
feat(api)!: change GitHub API integration method

BREAKING CHANGE: The GitHub API client has been completely
rewritten. Custom extensions need to be updated.
```

### Automatic Releases

When you push to the `main` branch:
1. The workflow detects your commit type
2. Automatically bumps the version
3. Updates both plugin version files
4. Creates a git tag
5. Generates a GitHub release with:
   - Categorized changelog
   - Downloadable plugin archives
   - Installation instructions

### Manual Release

To manually create a release:
1. Go to Actions > Create Release
2. Click "Run workflow"
3. Select version type (major/minor/patch)
4. The release will be created automatically

---

[Unreleased]: https://github.com/BUT-MMI-Beziers/moodle_github/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/BUT-MMI-Beziers/moodle_github/releases/tag/v1.0.0
