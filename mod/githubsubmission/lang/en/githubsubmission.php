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
$string['allowlatesubmissions_help'] = 'If enabled, students can still submit after the due date (until the cut-off date, if set) and their submission is marked as late. If disabled, submissions close at the due date.';
$string['duedate'] = 'Due date';
$string['duedate_help'] = 'The date by which repositories should be submitted. Submissions made after this date are marked as late.';
$string['cutoffdate'] = 'Cut-off date';
$string['cutoffdate_help'] = 'If set, no submission is accepted after this date, even when late submissions are allowed.';

// Submission
$string['selectrepository'] = 'Select repository';
$string['repository'] = 'Repository';
$string['repositoryurl'] = 'Repository URL';
$string['branch'] = 'Branch';
$string['defaultbranch'] = 'Default branch';
$string['commitsha'] = 'Commit SHA';
$string['submitrepository'] = 'Submit repository';
$string['submissionstatus'] = 'Submission status';
$string['notsubmitted'] = 'Not submitted';
$string['submissiondate'] = 'Submission date';
$string['resubmit'] = 'Re-submit';
$string['submissionsnotopen'] = 'Submissions will open on {$a}';

// GitHub account
$string['githubnotlinked'] = 'Your GitHub account is not linked';
$string['linkgithubaccount'] = 'Link GitHub account';

// Repository selection
$string['chooserepository'] = 'Choose a repository';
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
$string['downloadallzip'] = 'Download All ZIP';
$string['openincodespaces'] = 'Open in Codespaces';
$string['gradesubmission'] = 'Grade';
$string['viewallsubmissions'] = 'View all submissions';
$string['submissionstatussubmitted'] = 'Submitted';
$string['submissionstatusnotsubmitted'] = 'Not submitted';

// Repository Viewer
$string['repositoryviewer'] = 'Repository Viewer';
$string['githistory'] = 'Git History';
$string['nocommits'] = 'No commits found';
$string['binaryfile'] = 'Binary file - cannot preview';
$string['filetoolargetopreview'] = 'File is too large to preview';

// Errors
$string['error:repositorynotselected'] = 'Please select a repository';
$string['error:norepoaccess'] = 'Could not access repository';
$string['error:invalidrepo'] = 'Invalid repository';
$string['error:studentneedsrelink'] = 'The student {$a} needs to re-link their GitHub account. Please ask them to go to their profile settings and link their GitHub account again.';
$string['error:cannotloadrepository'] = 'Cannot load repository contents';
$string['error:cannotloadcommits'] = 'Cannot load commit history';

// Events
$string['eventsubmissioncreated'] = 'GitHub submission created';
$string['eventsubmissionupdated'] = 'GitHub submission updated';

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

// Added in the 2026 refactoring.
$string['activitydate:cutoff'] = 'Cut-off:';
$string['activitydate:due'] = 'Due:';
$string['activitydate:opened'] = 'Opened:';
$string['activitydate:opens'] = 'Opens:';
$string['availability'] = 'Availability';
$string['branch_help'] = 'Name of the branch to submit. Leave empty to submit the default branch of the repository. The latest commit of the branch is recorded when you submit: push your work before submitting.';
$string['branchhead'] = 'Current state of branch {$a}';
$string['completiondetail:submit'] = 'Submit a repository';
$string['error:branchnotfound'] = 'Branch "{$a}" does not exist in this repository';
$string['error:cannotlistrepositories'] = 'Your repositories could not be loaded from GitHub. Please try again later.';
$string['error:clonefailed'] = 'The repository could not be cloned from GitHub.';
$string['error:cutoffbeforedue'] = 'The cut-off date cannot be earlier than the due date';
$string['error:cutoffbeforeopen'] = 'The cut-off date cannot be earlier than the "allow submissions from" date';
$string['error:duebeforeopen'] = 'The due date cannot be earlier than the "allow submissions from" date';
$string['error:gitnotavailable'] = 'Git is not available on the server, the repository cannot be downloaded. Ask your administrator to install git and to allow PHP to run it (proc_open).';
$string['error:gradeoutofrange'] = 'Enter a number between 0 and {$a}';
$string['error:invalidbranch'] = 'This is not a valid branch name';
$string['error:invalidgrade'] = 'Invalid grade';
$string['error:nosubmission'] = 'No submission found for this user';
$string['error:notastudent'] = 'This user cannot submit to this activity';
$string['error:zipfailed'] = 'The ZIP archive could not be created.';
$string['githubunlinked'] = 'GitHub link missing';
$string['gradeinput'] = 'Grade';
$string['gradeinput_help'] = 'Enter a number, decimals allowed. Leave empty to remove the grade.';
$string['gradelockedoroverridden'] = 'This grade is locked or overridden in the gradebook: changes made here will not be applied.';
$string['gradesaved'] = 'Grade saved';
$string['gradingdisabled'] = 'Grading is disabled for this activity';
$string['lastmodified'] = 'Last modified';
$string['late'] = 'Late';
$string['latesubmissionwarning'] = 'The due date has passed: your submission will be marked as late.';
$string['noparticipants'] = 'No students can submit to this activity';
$string['norepositorieshelp'] = 'No repository is available. Make sure the GitHub App has access to the repositories you want to submit (<a href="{$a}">manage your GitHub account</a>).';
$string['privacy:metadata:core_grades'] = 'Grades are stored in the gradebook.';
$string['privacy:metadata:githubsubmission_subs:commitsha'] = 'The commit recorded at submission time';
$string['privacy:metadata:githubsubmission_subs:repositoryname'] = 'The name of the submitted repository';
$string['privacy:metadata:githubsubmission_subs:repositoryowner'] = 'The owner of the submitted repository';
$string['privacy:metadata:githubsubmission_subs:timemodified'] = 'The time of the last resubmission';
$string['resetsubmissions'] = 'Delete all GitHub submissions';
$string['submissionsaved'] = 'Your repository has been submitted';
$string['submissionsclosed'] = 'Submissions are closed for this activity';
$string['submittedcommit'] = 'Submitted commit ({$a})';
$string['submittedmarker'] = 'Submitted';
$string['unsupportedentry'] = 'This entry (symbolic link or submodule) cannot be previewed.';
$string['viewinglive'] = 'You are viewing the current state of {$a}. It may include changes pushed after the submission.';
$string['viewingref'] = 'Version';
$string['viewingsubmitted'] = 'You are viewing the commit recorded at submission time (branch {$a}).';
$string['error:clone:branchgone'] = 'The submitted branch no longer exists in the repository.';
$string['error:clone:notaccessible'] = 'The student\'s GitHub authorisation does not give access to this repository any more (repository deleted or renamed, or the GitHub App no longer has access to it). Ask the student to grant the app access to the repository (GitHub > Settings > Applications > Installed GitHub Apps > Configure).';
$string['error:clone:tokenrejected'] = 'GitHub rejected the student\'s authorisation. The student must link their GitHub account again.';
$string['error:githubunavailable'] = 'GitHub could not be reached or refused the request (for example a rate limit). Try again in a few minutes.';
$string['githubaccessnote'] = 'Repository, branch and commit links, the repository viewer and the ZIP downloads use the student\'s GitHub authorisation: they work for private repositories. The GitHub and Codespaces links open with your own GitHub account: for a private repository they only work if the student gave you access to it on GitHub.';
$string['openongithub'] = 'Open on GitHub (with your own GitHub account)';
