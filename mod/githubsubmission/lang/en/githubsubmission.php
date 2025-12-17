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
 * Language strings for mod_githubsubmission
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'GitHub Submission';
$string['modulename'] = 'GitHub Submission';
$string['modulenameplural'] = 'GitHub Submissions';
$string['pluginadministration'] = 'GitHub Submission administration';

// Capabilities
$string['githubsubmission:addinstance'] = 'Add a new GitHub submission activity';
$string['githubsubmission:submit'] = 'Submit a GitHub repository';
$string['githubsubmission:view'] = 'View GitHub submission activity';
$string['githubsubmission:grade'] = 'Grade GitHub submissions';

// Settings
$string['githubsubmissionname'] = 'Activity name';
$string['githubsubmissionname_help'] = 'The name of this GitHub submission activity';
$string['description'] = 'Description';
$string['allowsubmissionsfromdate'] = 'Allow submissions from';
$string['allowsubmissionsfromdate_help'] = 'If enabled, students will not be able to submit before this date';
$string['allowlatesubmissions'] = 'Allow late submissions';
$string['allowlatesubmissions_help'] = 'If enabled, students can submit repositories after the due date';
$string['duedate'] = 'Due date';
$string['duedate_help'] = 'The date by which repositories should be submitted';
$string['cutoffdate'] = 'Cut-off date';
$string['cutoffdate_help'] = 'If set, no submissions will be accepted after this date';

// Submission
$string['selectrepository'] = 'Select repository';
$string['repository'] = 'Repository';
$string['repositoryurl'] = 'Repository URL';
$string['branch'] = 'Branch';
$string['selectbranch'] = 'Select branch';
$string['defaultbranch'] = 'Default branch';
$string['commitsha'] = 'Commit SHA';
$string['submitrepository'] = 'Submit repository';
$string['submissionstatus'] = 'Submission status';
$string['submitted'] = 'Submitted';
$string['notsubmitted'] = 'Not submitted';
$string['submissiondate'] = 'Submission date';
$string['resubmit'] = 'Re-submit';
$string['submissionsnotopen'] = 'Submissions will open on {$a}';

// GitHub account
$string['githubnotlinked'] = 'Your GitHub account is not linked';
$string['linkgithubaccount'] = 'Link GitHub account';
$string['nogithubauth'] = 'GitHub authentication plugin is not installed or configured';

// Repository selection
$string['chooserepository'] = 'Choose a repository';
$string['loading'] = 'Loading...';
$string['norepositories'] = 'No repositories found';
$string['repositoryinfo'] = 'Repository information';
$string['owner'] = 'Owner';
$string['visibility'] = 'Visibility';
$string['private'] = 'Private';
$string['public'] = 'Public';
$string['lastupdated'] = 'Last updated';

// Grading
$string['submissions'] = 'Submissions';
$string['viewsubmission'] = 'View submission';
$string['grade'] = 'Grade';
$string['gradeoutof'] = 'Grade out of {$a}';
$string['nosubmissions'] = 'No submissions yet';
$string['submissionsummary'] = 'Submissions summary';
$string['numberofparticipants'] = 'Participants';
$string['numberofsubmissions'] = 'Submitted';
$string['numberofsubmittedsubmissions'] = '{$a->submitted} / {$a->total}';
$string['downloadrepo'] = 'Download ZIP';
$string['downloadrepowithgit'] = 'Download ZIP';
$string['downloadallzip'] = 'Download All ZIP';
$string['openincodespaces'] = 'Open in Codespaces';
$string['gradesubmission'] = 'Grade';
$string['viewallsubmissions'] = 'View all submissions';
$string['submissionstatussubmitted'] = 'Submitted';
$string['submissionstatusnotsubmitted'] = 'Not submitted';

// Repository Viewer
$string['repositoryviewer'] = 'Repository Viewer';
$string['githistory'] = 'Git History';
$string['branches'] = 'Branches';
$string['commithistory'] = 'Commit History';
$string['fileschanged'] = 'Files changed';
$string['andmore'] = 'and {$a} more';
$string['nocommits'] = 'No commits found';
$string['binaryfile'] = 'Binary file - cannot preview';
$string['filetoolargetopreview'] = 'File is too large to preview';

// Errors
$string['error:repositorynotselected'] = 'Please select a repository';
$string['error:branchnotselected'] = 'Please select a branch';
$string['error:submitfailed'] = 'Failed to submit repository';
$string['error:norepoaccess'] = 'Could not access repository';
$string['error:invalidrepo'] = 'Invalid repository';
$string['error:studenttokennotfound'] = 'Student GitHub token not found';
$string['error:studentneedsrelink'] = 'The student {$a} needs to re-link their GitHub account. Please ask them to go to their profile settings and link their GitHub account again.';
$string['error:cannotloadrepository'] = 'Cannot load repository contents';
$string['error:cannotloadcommits'] = 'Cannot load commit history';

// Events
$string['eventsubmissioncreated'] = 'GitHub submission created';
$string['eventsubmissionupdated'] = 'GitHub submission updated';
$string['eventsubmissionviewed'] = 'GitHub submission viewed';

// Privacy
$string['privacy:metadata:githubsubmission_subs'] = 'Information about GitHub repository submissions';
$string['privacy:metadata:githubsubmission_subs:userid'] = 'The ID of the user who made the submission';
$string['privacy:metadata:githubsubmission_subs:repositoryurl'] = 'The URL of the submitted GitHub repository';
$string['privacy:metadata:githubsubmission_subs:branch'] = 'The branch of the submitted repository';
$string['privacy:metadata:githubsubmission_subs:timesubmitted'] = 'The time when the submission was made';

// Completion
$string['completionsubmit'] = 'Student must submit a repository to complete this activity';

// Other
$string['noinstances'] = 'No GitHub submission activities in this course';
