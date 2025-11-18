# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Initial implementation of GitHub submission plugins for Moodle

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
