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
$string['allowlatesubmissions_help'] = 'Si activé, les étudiants peuvent encore rendre après la date de remise (jusqu\'à la date limite si elle est définie) et leur rendu est marqué en retard. Si désactivé, les rendus ferment à la date de remise.';
$string['duedate'] = 'Date limite';
$string['duedate_help'] = 'La date à laquelle les dépôts doivent être rendus. Les rendus effectués après cette date sont marqués en retard.';
$string['cutoffdate'] = 'Date de clôture';
$string['cutoffdate_help'] = 'Si définie, aucun rendu n\'est accepté après cette date, même si les rendus en retard sont autorisés.';

// Submission
$string['selectrepository'] = 'Sélectionner un dépôt';
$string['repository'] = 'Dépôt';
$string['repositoryurl'] = 'URL du dépôt';
$string['branch'] = 'Branche';
$string['defaultbranch'] = 'Branche par défaut';
$string['commitsha'] = 'SHA du commit';
$string['submitrepository'] = 'Soumettre le dépôt';
$string['submissionstatus'] = 'État de la soumission';
$string['notsubmitted'] = 'Non soumis';
$string['submissiondate'] = 'Date de soumission';
$string['resubmit'] = 'Soumettre à nouveau';
$string['submissionsnotopen'] = 'Les soumissions ouvriront le {$a}';

// GitHub account
$string['githubnotlinked'] = 'Votre compte GitHub n\'est pas lié';
$string['linkgithubaccount'] = 'Lier un compte GitHub';

// Repository selection
$string['chooserepository'] = 'Choisir un dépôt';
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
$string['downloadallzip'] = 'Télécharger tout en ZIP';
$string['openincodespaces'] = 'Ouvrir dans Codespaces';
$string['gradesubmission'] = 'Évaluer';
$string['viewallsubmissions'] = 'Voir toutes les soumissions';
$string['submissionstatussubmitted'] = 'Soumis';
$string['submissionstatusnotsubmitted'] = 'Non soumis';

// Repository Viewer
$string['repositoryviewer'] = 'Visionneuse de dépôt';
$string['githistory'] = 'Historique Git';
$string['nocommits'] = 'Aucun commit trouvé';
$string['binaryfile'] = 'Fichier binaire - impossible de prévisualiser';
$string['filetoolargetopreview'] = 'Le fichier est trop volumineux pour être prévisualisé';

// Errors
$string['error:repositorynotselected'] = 'Veuillez sélectionner un dépôt';
$string['error:norepoaccess'] = 'Impossible d\'accéder au dépôt';
$string['error:invalidrepo'] = 'Dépôt invalide';
$string['error:studentneedsrelink'] = 'L\'étudiant {$a} doit reconnecter son compte GitHub. Veuillez lui demander d\'aller dans les paramètres de son profil et de lier à nouveau son compte GitHub.';
$string['error:cannotloadrepository'] = 'Impossible de charger le contenu du dépôt';
$string['error:cannotloadcommits'] = 'Impossible de charger l\'historique des commits';

// Events
$string['eventsubmissioncreated'] = 'Soumission GitHub créée';
$string['eventsubmissionupdated'] = 'Soumission GitHub mise à jour';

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

// Ajoutées lors de la refonte de 2026.
$string['activitydate:cutoff'] = 'Date limite :';
$string['activitydate:due'] = 'À rendre le :';
$string['activitydate:opened'] = 'Ouvert le :';
$string['activitydate:opens'] = 'Ouverture :';
$string['availability'] = 'Disponibilité';
$string['branch_help'] = 'Nom de la branche à rendre. Laissez vide pour rendre la branche par défaut du dépôt. Le dernier commit de la branche est enregistré au moment du rendu : poussez votre travail avant de rendre.';
$string['branchhead'] = 'État actuel de la branche {$a}';
$string['completiondetail:submit'] = 'Rendre un dépôt';
$string['error:branchnotfound'] = 'La branche « {$a} » n\'existe pas dans ce dépôt';
$string['error:cannotlistrepositories'] = 'Impossible de récupérer vos dépôts depuis GitHub. Veuillez réessayer plus tard.';
$string['error:clonefailed'] = 'Le dépôt n\'a pas pu être cloné depuis GitHub.';
$string['error:cutoffbeforedue'] = 'La date limite ne peut pas être antérieure à la date de remise';
$string['error:cutoffbeforeopen'] = 'La date limite ne peut pas être antérieure à la date d\'ouverture des remises';
$string['error:duebeforeopen'] = 'La date de remise ne peut pas être antérieure à la date d\'ouverture des remises';
$string['error:gitnotavailable'] = 'Git n\'est pas disponible sur le serveur, le dépôt ne peut pas être téléchargé. Demandez à votre administrateur d\'installer git et d\'autoriser PHP à l\'exécuter (proc_open).';
$string['error:gradeoutofrange'] = 'Saisissez un nombre entre 0 et {$a}';
$string['error:invalidbranch'] = 'Ce nom de branche n\'est pas valide';
$string['error:invalidgrade'] = 'Note invalide';
$string['error:nosubmission'] = 'Aucun rendu trouvé pour cet utilisateur';
$string['error:notastudent'] = 'Cet utilisateur ne peut pas rendre de travail dans cette activité';
$string['error:zipfailed'] = 'L\'archive ZIP n\'a pas pu être créée.';
$string['githubunlinked'] = 'Lien GitHub manquant';
$string['gradeinput'] = 'Note';
$string['gradeinput_help'] = 'Saisissez un nombre, les décimales sont autorisées. Laissez vide pour supprimer la note.';
$string['gradelockedoroverridden'] = 'Cette note est verrouillée ou modifiée dans le carnet de notes : les changements effectués ici ne seront pas appliqués.';
$string['gradesaved'] = 'Note enregistrée';
$string['gradingdisabled'] = 'La notation est désactivée pour cette activité';
$string['lastmodified'] = 'Dernière modification';
$string['late'] = 'En retard';
$string['latesubmissionwarning'] = 'La date de remise est dépassée : votre rendu sera marqué en retard.';
$string['noparticipants'] = 'Aucun étudiant ne peut rendre de travail dans cette activité';
$string['norepositorieshelp'] = 'Aucun dépôt disponible. Vérifiez que l\'application GitHub a accès aux dépôts que vous souhaitez rendre (<a href="{$a}">gérer votre compte GitHub</a>).';
$string['privacy:metadata:core_grades'] = 'Les notes sont enregistrées dans le carnet de notes.';
$string['privacy:metadata:githubsubmission_subs:commitsha'] = 'Le commit enregistré au moment du rendu';
$string['privacy:metadata:githubsubmission_subs:repositoryname'] = 'Le nom du dépôt rendu';
$string['privacy:metadata:githubsubmission_subs:repositoryowner'] = 'Le propriétaire du dépôt rendu';
$string['privacy:metadata:githubsubmission_subs:timemodified'] = 'La date du dernier rendu';
$string['resetsubmissions'] = 'Supprimer tous les rendus GitHub';
$string['submissionsaved'] = 'Votre dépôt a été rendu';
$string['submissionsclosed'] = 'Les rendus sont fermés pour cette activité';
$string['submittedcommit'] = 'Commit rendu ({$a})';
$string['submittedmarker'] = 'Rendu';
$string['unsupportedentry'] = 'Cet élément (lien symbolique ou sous-module) ne peut pas être prévisualisé.';
$string['viewinglive'] = 'Vous consultez l\'état actuel de {$a}. Il peut contenir des modifications poussées après le rendu.';
$string['viewingref'] = 'Version';
$string['viewingsubmitted'] = 'Vous consultez le commit enregistré au moment du rendu (branche {$a}).';
$string['error:clone:branchgone'] = 'La branche rendue n\'existe plus dans le dépôt.';
$string['error:clone:notaccessible'] = 'L\'autorisation GitHub de l\'étudiant ne donne plus accès à ce dépôt (dépôt supprimé ou renommé, ou l\'application GitHub n\'y a plus accès). Demandez à l\'étudiant d\'autoriser l\'application sur ce dépôt (GitHub > Settings > Applications > Installed GitHub Apps > Configure).';
$string['error:clone:tokenrejected'] = 'GitHub a rejeté l\'autorisation de l\'étudiant. L\'étudiant doit lier à nouveau son compte GitHub.';
$string['error:githubunavailable'] = 'GitHub est injoignable ou a refusé la requête (par exemple une limite de débit). Réessayez dans quelques minutes.';
$string['githubaccessnote'] = 'Les liens de dépôt, de branche et de commit, le visualiseur et les téléchargements ZIP utilisent l\'autorisation GitHub de l\'étudiant : ils fonctionnent pour les dépôts privés. Les liens GitHub et Codespaces s\'ouvrent avec votre propre compte GitHub : pour un dépôt privé, ils ne fonctionnent que si l\'étudiant vous a donné accès au dépôt sur GitHub.';
$string['openongithub'] = 'Ouvrir sur GitHub (avec votre propre compte GitHub)';
