# 🤖 Automation Documentation

This document explains how the automated versioning and release system works for this Moodle plugin monorepo.

## 📋 Table of Contents

- [Overview](#overview)
- [Workflows](#workflows)
- [Version Management](#version-management)
- [Release Process](#release-process)
- [Troubleshooting](#troubleshooting)

## 🎯 Overview

This project uses **GitHub Actions** to automatically manage versions and create releases based on commit messages following the [Conventional Commits](https://www.conventionalcommits.org/) specification.

### Key Features

- ✅ **Automatic version bumping** based on commit types
- ✅ **Synchronized versioning** between both plugins
- ✅ **Automatic git tags** and GitHub releases
- ✅ **Plugin archives** ready for download
- ✅ **Generated changelogs** with categorized changes
- ✅ **Main branch only** - workflows only run on `main`

## 🔄 Workflows

### 1. Auto Release (`auto-release.yml`)

**Trigger**: Push to `main` branch with changes in `local/` or `mod/`

**What it does**:
1. ✅ Checks we're on `main` branch
2. 🔍 Detects commit types (feat, fix, etc.)
3. 📊 Determines version bump type (major/minor/patch)
4. 🔢 Bumps version in both plugins
5. 💾 Commits version changes
6. 🏷️ Creates git tag
7. 📝 Generates changelog
8. 📦 Creates plugin archives
9. 🚀 Publishes GitHub release

**Skip conditions**:
- Commits starting with `chore: bump version` (prevents loops)
- Only version file changes

**Example**:
```bash
# You push this to main
git commit -m "feat(submission): add branch filtering"
git push origin main

# Workflow automatically:
# - Detects "feat" → minor version bump
# - Updates 1.0.0 → 1.1.0
# - Creates tag v1.1.0
# - Publishes release
```

### 2. Manual Release (`release.yml`)

**Trigger**: Manual workflow dispatch from Actions tab

**What it does**:
Same as auto-release, but you manually choose the version bump type.

**Usage**:
1. Go to **Actions** > **Create Release**
2. Click **Run workflow**
3. Select branch: `main` (enforced)
4. Choose version type: `patch`, `minor`, or `major`
5. Click **Run workflow**

**Use cases**:
- Force a specific version bump
- Create a release without new commits
- Override automatic detection

## 📊 Version Management

### Semantic Versioning to Moodle Format

The project uses **dual versioning**:

1. **Semantic Version** (Git tags): `v1.2.3`
   - User-friendly
   - Follows semver rules
   - Used for GitHub releases

2. **Moodle Version** (version.php): `2025111803`
   - Moodle requirement
   - Format: `YYYYMMDDXX`
   - XX = patch number (00-99)

### Version Bump Script

Location: `scripts/version-bump.sh`

**Features**:
- Converts semver to Moodle format
- Updates both plugins simultaneously
- Maintains dependency sync
- Extracts version from git tags

**Algorithm**:
```bash
# Semantic version: 1.2.3
# Moodle version: 2025111803
#                 ^^^^^^^^-- Current date
#                         ^^ Patch number
```

### Version Synchronization

Both plugins always have the **same version**:

```php
// local/githubauth/version.php
$plugin->version = 2025111803;
$plugin->release = 'v1.2.3';

// mod/githubsubmission/version.php
$plugin->version = 2025111803;
$plugin->release = 'v1.2.3';
$plugin->dependencies = array(
    'local_githubauth' => 2025111803  // ← Auto-synced!
);
```

## 🚀 Release Process

### Automatic Flow

```mermaid
graph TD
    A[Push to main] --> B{On main branch?}
    B -->|No| C[Workflow stops]
    B -->|Yes| D{Version bump commit?}
    D -->|Yes| C
    D -->|No| E[Analyze commits]
    E --> F{Detect type}
    F -->|feat:| G[Minor bump]
    F -->|fix:| H[Patch bump]
    F -->|BREAKING| I[Major bump]
    G --> J[Update versions]
    H --> J
    I --> J
    J --> K[Commit changes]
    K --> L[Create tag]
    L --> M[Build archives]
    M --> N[Create release]
    N --> O[Publish]
```

### Release Artifacts

Each release includes **3 archives**:

1. **`local_githubauth_X.Y.Z.zip`**
   - Only the auth plugin
   - For separate installation

2. **`mod_githubsubmission_X.Y.Z.zip`**
   - Only the submission module
   - For separate installation

3. **`moodle_github_plugins_X.Y.Z.zip`**
   - Both plugins + README
   - Complete package

### Changelog Format

Auto-generated with sections:

```markdown
## What's Changed

### ✨ New Features
- feat(submission): add branch filtering (abc1234)
- feat(api): support GitHub Enterprise (def5678)

### 🐛 Bug Fixes
- fix(auth): resolve token refresh issue (ghi9012)

### 🔧 Other Changes
- docs: update installation guide (jkl3456)
- chore: update dependencies (mno7890)

## 📦 Moodle Version
- Version code: 2025111803
- Semantic version: 1.2.3
- Compatible with: Moodle 3.11+
```

## 🔧 Configuration

### Environment Variables

No special configuration needed! The workflows use:
- `GITHUB_TOKEN` - Automatically provided by GitHub Actions
- `GITHUB_OUTPUT` - Standard GitHub Actions variable

### Permissions

The workflows need these permissions (already configured):
```yaml
permissions:
  contents: write  # To create tags and releases
```

### Branch Protection (Recommended)

To ensure quality, configure branch protection on `main`:

1. Go to **Settings** > **Branches**
2. Add rule for `main`:
   - ✅ Require pull request before merging
   - ✅ Require status checks to pass
   - ✅ Require conversation resolution before merging

This forces all changes through PRs, giving you review control.

## 🐛 Troubleshooting

### Release Not Created

**Problem**: Pushed to main but no release created

**Checks**:
1. ✅ Are you on the `main` branch?
   ```bash
   git branch --show-current
   ```

2. ✅ Did you change plugin files?
   ```bash
   git diff HEAD~1 --name-only | grep -E "(local|mod)/"
   ```

3. ✅ Check workflow status:
   - Go to **Actions** tab
   - Find your commit
   - Check for errors

4. ✅ Was it a version bump commit?
   - Commits with `chore: bump version` are skipped

### Wrong Version Bump

**Problem**: Expected minor but got patch

**Cause**: Commit message format

**Solution**: Use correct prefix:
```bash
# ❌ Wrong (no version bump)
git commit -m "add new feature"

# ✅ Correct (minor bump)
git commit -m "feat: add new feature"
```

### Workflow Fails on Tag Creation

**Problem**: `tag already exists` error

**Solution**: Delete the tag and re-run:
```bash
# Delete local and remote tag
git tag -d v1.2.3
git push origin :refs/tags/v1.2.3

# Manually trigger release workflow
# It will recreate the tag
```

### Version Mismatch Between Plugins

**Problem**: Plugins have different versions

**Cause**: Manual editing of version.php

**Solution**: Run the bump script manually:
```bash
./scripts/version-bump.sh patch
git add local/githubauth/version.php mod/githubsubmission/version.php
git commit -m "chore: sync plugin versions"
git push
```

### Workflow Runs on Feature Branch

**Problem**: Workflow should only run on main

**Check**: The workflow has this guard:
```yaml
on:
  push:
    branches:
      - main  # ← Only main!
```

If it ran on another branch, check your workflow file.

## 📚 Advanced Usage

### Custom Version Format

Edit `scripts/version-bump.sh` if you need different Moodle version format:

```bash
# Current format: YYYYMMDDXX
MOODLE_VERSION="${CURRENT_DATE}${COUNTER}"

# Alternative: Add hour for multiple releases per day
HOUR=$(date +%H)
MOODLE_VERSION="${CURRENT_DATE}${HOUR}${COUNTER}"
```

### Skip CI

To push without triggering workflows:
```bash
git commit -m "docs: update readme [skip ci]"
git push
```

### Pre-release Testing

Test the version bump locally:
```bash
# Dry run (doesn't commit)
./scripts/version-bump.sh patch

# Check the changes
git diff local/githubauth/version.php mod/githubsubmission/version.php

# Reset if needed
git checkout -- local/githubauth/version.php mod/githubsubmission/version.php
```

## 🔗 Related Documentation

- [CONTRIBUTING.md](CONTRIBUTING.md) - Commit message guide
- [CHANGELOG.md](../CHANGELOG.md) - Version history
- [README.md](../README.md) - Project overview

## 💡 Tips

1. **Use conventional commits** - The automation depends on it
2. **Merge via PR** - Better tracking and review
3. **Test locally first** - Push when ready
4. **Check Actions tab** - Monitor workflow runs
5. **Read the changelog** - Generated automatically for each release

---

**Questions?** Open an issue with the `automation` label.
