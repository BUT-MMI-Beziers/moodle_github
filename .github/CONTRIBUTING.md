# Contributing to Moodle GitHub Plugins

Thank you for your interest in contributing! This document provides guidelines for contributing to this project.

## 📝 Commit Message Convention

This project uses [Conventional Commits](https://www.conventionalcommits.org/) for automatic versioning and changelog generation.

### Format

```
<type>(<scope>): <subject>

[optional body]

[optional footer]
```

### Types

| Type | Description | Version Bump |
|------|-------------|--------------|
| `feat` | New feature | **Minor** (1.x.0) |
| `fix` | Bug fix | **Patch** (1.0.x) |
| `docs` | Documentation changes | None |
| `style` | Code formatting | None |
| `refactor` | Code refactoring | None |
| `perf` | Performance improvements | **Patch** |
| `test` | Adding tests | None |
| `chore` | Maintenance | None |
| `BREAKING CHANGE` | Breaking changes | **Major** (x.0.0) |

### Scopes

Common scopes for this project:

- `auth` - Authentication and GitHub OAuth
- `submission` - Submission functionality
- `grading` - Grading interface
- `api` - GitHub API integration
- `db` - Database changes
- `ui` - User interface
- `config` - Configuration

### Examples

#### ✨ New Feature
```bash
git commit -m "feat(submission): add support for GitHub organizations

Allow students to submit repositories from organizations
they belong to, not just personal repositories."
```

#### 🐛 Bug Fix
```bash
git commit -m "fix(auth): prevent token expiration errors

Add automatic token refresh mechanism when GitHub API
returns 401 unauthorized errors."
```

#### 📚 Documentation
```bash
git commit -m "docs(readme): add installation troubleshooting section"
```

#### ⚡ Performance
```bash
git commit -m "perf(api): cache repository list for 5 minutes

Reduces API calls to GitHub and improves page load time."
```

#### 💥 Breaking Change
```bash
git commit -m "feat(api)!: update to GitHub API v4 (GraphQL)

BREAKING CHANGE: Minimum PHP version is now 7.4.
The GitHub API client has been rewritten to use GraphQL.
Custom extensions must update their API calls."
```

## 🔄 Development Workflow

### 1. Create a Feature Branch

```bash
# Create and checkout a new branch
git checkout -b feat/my-new-feature
# or
git checkout -b fix/bug-description
```

### 2. Make Your Changes

- Write clean, documented code
- Follow Moodle coding standards
- Test your changes thoroughly

### 3. Commit with Conventional Commits

```bash
# Stage your changes
git add .

# Commit with proper format
git commit -m "feat(scope): description"
```

### 4. Push to Your Branch

```bash
git push origin feat/my-new-feature
```

### 5. Create a Pull Request

- Open a PR to the `main` branch
- Describe your changes clearly
- Link any related issues
- Wait for review

### 6. Automatic Release (after merge to main)

Once your PR is merged to `main`:
1. ✅ The auto-release workflow triggers
2. 🔢 Version is automatically bumped based on commit type
3. 🏷️ Git tag is created
4. 📦 Release is published with archives
5. 📝 Changelog is auto-generated

## 🧪 Testing Guidelines

### Before Committing

- [ ] Test in Moodle 3.11 environment
- [ ] Verify database changes work correctly
- [ ] Test with different user roles (student, teacher, admin)
- [ ] Check GitHub API integration
- [ ] Verify OAuth flow works
- [ ] Test error handling

### Manual Testing Checklist

#### Authentication Flow
- [ ] Link GitHub account
- [ ] Unlink GitHub account
- [ ] OAuth callback works
- [ ] Token storage is secure

#### Submission Flow
- [ ] Create submission activity
- [ ] Select repository from list
- [ ] Submit with different branches
- [ ] Re-submit (update submission)
- [ ] View submission as teacher

#### Edge Cases
- [ ] No repositories available
- [ ] Private repositories
- [ ] Expired OAuth token
- [ ] Network errors
- [ ] Invalid repository URLs

## 🏗️ Code Standards

### PHP
- Follow [Moodle Coding Style](https://moodledev.io/general/development/policies/codingstyle)
- Use type hints where possible
- Document all functions with PHPDoc
- Handle errors gracefully

### Database
- Use XMLDB for schema changes
- Follow Moodle naming conventions
- Add indexes for performance

### Security
- Never store plain text secrets
- Validate all user inputs
- Use Moodle's built-in security functions
- Follow [OWASP guidelines](https://owasp.org/www-project-top-ten/)

## 🚀 Release Process

### Automatic (Recommended)

Just merge to `main` with proper conventional commits. The system handles the rest!

### Manual Release

If you need to manually trigger a release:

1. Go to **Actions** tab
2. Select **Create Release** workflow
3. Click **Run workflow**
4. Choose version type:
   - `patch` - Bug fixes (1.0.x)
   - `minor` - New features (1.x.0)
   - `major` - Breaking changes (x.0.0)
5. Click **Run workflow**

## 📚 Resources

- [Moodle Developer Documentation](https://moodledev.io/)
- [Conventional Commits](https://www.conventionalcommits.org/)
- [Semantic Versioning](https://semver.org/)
- [GitHub REST API](https://docs.github.com/en/rest)

## ❓ Questions?

- Open an [issue](https://github.com/BUT-MMI-Beziers/moodle_github/issues)
- Check existing [discussions](https://github.com/BUT-MMI-Beziers/moodle_github/discussions)

## 📄 License

By contributing, you agree that your contributions will be licensed under the GNU GPL v3 License.
