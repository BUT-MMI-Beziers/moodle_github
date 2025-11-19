#!/bin/bash
# Version bump script for Moodle plugins
# Converts semantic version to Moodle version format and updates both plugins

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to print colored output
print_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

# Get version type from argument or detect from commit messages
VERSION_TYPE=${1:-""}

if [ -z "$VERSION_TYPE" ]; then
    print_info "Detecting version bump type from recent commits..."

    # Get commits since last tag
    LAST_TAG=$(git describe --tags --abbrev=0 2>/dev/null || echo "")

    if [ -z "$LAST_TAG" ]; then
        print_warning "No previous tag found, defaulting to patch"
        VERSION_TYPE="patch"
    else
        COMMITS=$(git log $LAST_TAG..HEAD --pretty=format:"%s")

        # Check for breaking changes
        if echo "$COMMITS" | grep -qiE "BREAKING CHANGE|!:"; then
            VERSION_TYPE="major"
            print_info "Detected BREAKING CHANGE - major version bump"
        # Check for new features
        elif echo "$COMMITS" | grep -qiE "^feat(\(.+\))?:"; then
            VERSION_TYPE="minor"
            print_info "Detected new features - minor version bump"
        # Default to patch
        else
            VERSION_TYPE="patch"
            print_info "Detected fixes/chores - patch version bump"
        fi
    fi
fi

# Get current version from git tags
TAG_VERSION=$(git describe --tags --abbrev=0 2>/dev/null | sed 's/^v//' || echo "0.0.0")

# Validate tag version format (must be X.Y.Z)
if ! echo "$TAG_VERSION" | grep -qE '^[0-9]+\.[0-9]+\.[0-9]+$'; then
    print_warning "Invalid or empty version tag '$TAG_VERSION', starting from 0.0.0"
    TAG_VERSION="0.0.0"
fi

print_info "Version from Git tag: $TAG_VERSION"

# Get current version from version.php file
if [ -f "local/githubauth/version.php" ]; then
    FILE_VERSION=$(grep "\$plugin->release = 'v" local/githubauth/version.php | sed "s/.*'v\([0-9.]*\)'.*/\1/" || echo "0.0.0")

    # Validate file version format
    if ! echo "$FILE_VERSION" | grep -qE '^[0-9]+\.[0-9]+\.[0-9]+$'; then
        print_warning "Invalid version in version.php: '$FILE_VERSION', using 0.0.0"
        FILE_VERSION="0.0.0"
    fi

    print_info "Version from version.php: $FILE_VERSION"
else
    FILE_VERSION="0.0.0"
    print_warning "version.php not found, using 0.0.0"
fi

# Function to compare versions (returns 0 if v1 >= v2, 1 otherwise)
version_compare() {
    local v1=$1
    local v2=$2

    IFS='.' read -r -a v1_parts <<< "$v1"
    IFS='.' read -r -a v2_parts <<< "$v2"

    for i in 0 1 2; do
        local part1=${v1_parts[$i]:-0}
        local part2=${v2_parts[$i]:-0}

        if [ "$part1" -gt "$part2" ]; then
            return 0
        elif [ "$part1" -lt "$part2" ]; then
            return 1
        fi
    done

    return 0  # Equal versions
}

# Use the higher version between tag and file
if version_compare "$FILE_VERSION" "$TAG_VERSION"; then
    CURRENT_VERSION="$FILE_VERSION"
    print_info "Using version from version.php (higher)"
else
    CURRENT_VERSION="$TAG_VERSION"
    print_info "Using version from Git tag (higher)"
fi

print_info "Current version: $CURRENT_VERSION"

# Parse semantic version
IFS='.' read -r -a VERSION_PARTS <<< "$CURRENT_VERSION"
MAJOR="${VERSION_PARTS[0]}"
MINOR="${VERSION_PARTS[1]}"
PATCH="${VERSION_PARTS[2]}"

# Bump version based on type
case $VERSION_TYPE in
    major)
        MAJOR=$((MAJOR + 1))
        MINOR=0
        PATCH=0
        ;;
    minor)
        MINOR=$((MINOR + 1))
        PATCH=0
        ;;
    patch)
        PATCH=$((PATCH + 1))
        ;;
    *)
        print_error "Invalid version type: $VERSION_TYPE (use: major, minor, or patch)"
        exit 1
        ;;
esac

NEW_VERSION="$MAJOR.$MINOR.$PATCH"
print_info "New version: $NEW_VERSION"

# Get current Moodle version from version.php
CURRENT_MOODLE_VERSION=0
if [ -f "local/githubauth/version.php" ]; then
    CURRENT_MOODLE_VERSION=$(grep "\$plugin->version = " local/githubauth/version.php | sed 's/.*= \([0-9]*\);.*/\1/' || echo "0")
    print_info "Current Moodle version: $CURRENT_MOODLE_VERSION"
fi

# Convert to Moodle version format (YYYYMMDDXX)
# XX is a counter based on semantic version
CURRENT_DATE=$(date +%Y%m%d)
COUNTER=$(printf "%02d" $PATCH)
MOODLE_VERSION="${CURRENT_DATE}${COUNTER}"

# Ensure new Moodle version is always higher than current
# If the generated version is not higher, increment the counter
while [ "$MOODLE_VERSION" -le "$CURRENT_MOODLE_VERSION" ]; do
    COUNTER=$((10#$COUNTER + 1))

    if [ "$COUNTER" -ge 100 ]; then
        print_error "Counter exceeded 99, cannot generate valid Moodle version for today"
        print_error "Current: $CURRENT_MOODLE_VERSION, Attempted: $MOODLE_VERSION"
        exit 1
    fi

    MOODLE_VERSION="${CURRENT_DATE}$(printf "%02d" $COUNTER)"
    print_warning "Incrementing counter to avoid rollback: $MOODLE_VERSION"
done

print_info "New Moodle version: $MOODLE_VERSION (counter: $COUNTER)"

# Update local/githubauth/version.php
print_info "Updating local/githubauth/version.php..."
sed -i "s/\$plugin->version = [0-9]\+;/\$plugin->version = $MOODLE_VERSION;/" local/githubauth/version.php
sed -i "s/\$plugin->release = 'v[0-9.]\+';/\$plugin->release = 'v$NEW_VERSION';/" local/githubauth/version.php

# Update mod/githubsubmission/version.php
print_info "Updating mod/githubsubmission/version.php..."
sed -i "s/\$plugin->version = [0-9]\+;/\$plugin->version = $MOODLE_VERSION;/" mod/githubsubmission/version.php
sed -i "s/\$plugin->release = 'v[0-9.]\+';/\$plugin->release = 'v$NEW_VERSION';/" mod/githubsubmission/version.php

# Update dependency in mod/githubsubmission/version.php
sed -i "s/'local_githubauth' => [0-9]\+/'local_githubauth' => $MOODLE_VERSION/" mod/githubsubmission/version.php

print_info "Version files updated successfully!"
print_info "Semantic version: v$NEW_VERSION"
print_info "Moodle version: $MOODLE_VERSION"

# Export for GitHub Actions
if [ -n "$GITHUB_OUTPUT" ]; then
    echo "version=$NEW_VERSION" >> $GITHUB_OUTPUT
    echo "moodle_version=$MOODLE_VERSION" >> $GITHUB_OUTPUT
    echo "tag=v$NEW_VERSION" >> $GITHUB_OUTPUT
fi

exit 0
