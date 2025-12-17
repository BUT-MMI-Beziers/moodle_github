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
 * Chaînes de langue françaises pour mod_githubsubmission
 *
 * @package    mod_githubsubmission
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Soumission GitHub';
$string['modulename'] = 'Soumission GitHub';
$string['modulenameplural'] = 'Soumissions GitHub';
$string['pluginadministration'] = 'Administration de la soumission GitHub';

// Capabilities
$string['githubsubmission:addinstance'] = 'Ajouter une nouvelle activité de soumission GitHub';
$string['githubsubmission:submit'] = 'Soumettre un dépôt GitHub';
$string['githubsubmission:view'] = 'Voir l\'activité de soumission GitHub';
$string['githubsubmission:grade'] = 'Évaluer les soumissions GitHub';

// Settings
$string['githubsubmissionname'] = 'Nom de l\'activité';
$string['githubsubmissionname_help'] = 'Le nom de cette activité de soumission GitHub';
$string['description'] = 'Description';
$string['allowsubmissionsfromdate'] = 'Autoriser les soumissions à partir de';
$string['allowsubmissionsfromdate_help'] = 'Si activé, les étudiants ne pourront pas soumettre avant cette date';
$string['allowlatesubmissions'] = 'Autoriser les soumissions tardives';
$string['allowlatesubmissions_help'] = 'Si activé, les étudiants peuvent soumettre des dépôts après la date limite';
$string['duedate'] = 'Date limite';
$string['duedate_help'] = 'La date à laquelle les dépôts doivent être soumis';
$string['cutoffdate'] = 'Date de clôture';
$string['cutoffdate_help'] = 'Si définie, aucune soumission ne sera acceptée après cette date';

// Submission
$string['selectrepository'] = 'Sélectionner un dépôt';
$string['repository'] = 'Dépôt';
$string['repositoryurl'] = 'URL du dépôt';
$string['branch'] = 'Branche';
$string['selectbranch'] = 'Sélectionner une branche';
$string['defaultbranch'] = 'Branche par défaut';
$string['commitsha'] = 'SHA du commit';
$string['submitrepository'] = 'Soumettre le dépôt';
$string['submissionstatus'] = 'État de la soumission';
$string['submitted'] = 'Soumis';
$string['notsubmitted'] = 'Non soumis';
$string['submissiondate'] = 'Date de soumission';
$string['resubmit'] = 'Soumettre à nouveau';
$string['submissionsnotopen'] = 'Les soumissions ouvriront le {$a}';

// GitHub account
$string['githubnotlinked'] = 'Votre compte GitHub n\'est pas lié';
$string['linkgithubaccount'] = 'Lier un compte GitHub';
$string['nogithubauth'] = 'Le plugin d\'authentification GitHub n\'est pas installé ou configuré';

// Repository selection
$string['chooserepository'] = 'Choisir un dépôt';
$string['loading'] = 'Chargement...';
$string['norepositories'] = 'Aucun dépôt trouvé';
$string['repositoryinfo'] = 'Informations sur le dépôt';
$string['owner'] = 'Propriétaire';
$string['visibility'] = 'Visibilité';
$string['private'] = 'Privé';
$string['public'] = 'Public';
$string['lastupdated'] = 'Dernière mise à jour';

// Grading
$string['submissions'] = 'Soumissions';
$string['viewsubmission'] = 'Voir la soumission';
$string['grade'] = 'Note';
$string['gradeoutof'] = 'Note sur {$a}';
$string['nosubmissions'] = 'Aucune soumission pour le moment';
$string['submissionsummary'] = 'Résumé des soumissions';
$string['numberofparticipants'] = 'Participants';
$string['numberofsubmissions'] = 'Soumis';
$string['numberofsubmittedsubmissions'] = '{$a->submitted} / {$a->total}';
$string['downloadrepo'] = 'Télécharger ZIP';
$string['downloadrepowithgit'] = 'Télécharger ZIP';
$string['downloadallzip'] = 'Télécharger tout en ZIP';
$string['openincodespaces'] = 'Ouvrir dans Codespaces';
$string['gradesubmission'] = 'Évaluer';
$string['viewallsubmissions'] = 'Voir toutes les soumissions';
$string['submissionstatussubmitted'] = 'Soumis';
$string['submissionstatusnotsubmitted'] = 'Non soumis';

// Repository Viewer
$string['repositoryviewer'] = 'Visionneuse de dépôt';
$string['githistory'] = 'Historique Git';
$string['branches'] = 'Branches';
$string['commithistory'] = 'Historique des commits';
$string['fileschanged'] = 'Fichiers modifiés';
$string['andmore'] = 'et {$a} de plus';
$string['nocommits'] = 'Aucun commit trouvé';
$string['binaryfile'] = 'Fichier binaire - impossible de prévisualiser';
$string['filetoolargetopreview'] = 'Le fichier est trop volumineux pour être prévisualisé';

// Errors
$string['error:repositorynotselected'] = 'Veuillez sélectionner un dépôt';
$string['error:branchnotselected'] = 'Veuillez sélectionner une branche';
$string['error:submitfailed'] = 'Échec de la soumission du dépôt';
$string['error:norepoaccess'] = 'Impossible d\'accéder au dépôt';
$string['error:invalidrepo'] = 'Dépôt invalide';
$string['error:studenttokennotfound'] = 'Jeton GitHub de l\'étudiant non trouvé';
$string['error:studentneedsrelink'] = 'L\'étudiant {$a} doit reconnecter son compte GitHub. Veuillez lui demander d\'aller dans les paramètres de son profil et de lier à nouveau son compte GitHub.';
$string['error:cannotloadrepository'] = 'Impossible de charger le contenu du dépôt';
$string['error:cannotloadcommits'] = 'Impossible de charger l\'historique des commits';

// Events
$string['eventsubmissioncreated'] = 'Soumission GitHub créée';
$string['eventsubmissionupdated'] = 'Soumission GitHub mise à jour';
$string['eventsubmissionviewed'] = 'Soumission GitHub consultée';

// Privacy
$string['privacy:metadata:githubsubmission_subs'] = 'Informations sur les soumissions de dépôts GitHub';
$string['privacy:metadata:githubsubmission_subs:userid'] = 'L\'ID de l\'utilisateur qui a effectué la soumission';
$string['privacy:metadata:githubsubmission_subs:repositoryurl'] = 'L\'URL du dépôt GitHub soumis';
$string['privacy:metadata:githubsubmission_subs:branch'] = 'La branche du dépôt soumis';
$string['privacy:metadata:githubsubmission_subs:timesubmitted'] = 'L\'heure à laquelle la soumission a été effectuée';

// Completion
$string['completionsubmit'] = 'L\'étudiant doit soumettre un dépôt pour compléter cette activité';

// Other
$string['noinstances'] = 'Aucune activité de soumission GitHub dans ce cours';
