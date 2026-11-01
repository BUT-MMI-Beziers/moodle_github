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
 * Chaînes de langue françaises pour local_githubauth
 *
 * @package    local_githubauth
 * @copyright  2025 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Authentification GitHub';
$string['githubauth:manage'] = 'Gérer les paramètres d\'authentification GitHub';
$string['githubauth:link'] = 'Lier un compte GitHub';

// Settings
$string['settings'] = 'Paramètres de l\'application GitHub';
$string['appslug'] = 'Slug de l\'application GitHub';
$string['appslug_desc'] = 'Saisissez le slug de votre application GitHub (le nom compatible URL de votre application). Cela permet aux utilisateurs de personnaliser la sélection des dépôts lors de l\'installation. Laissez vide pour utiliser le flux OAuth hérité.';
$string['clientid'] = 'ID client de l\'application GitHub';
$string['clientid_desc'] = 'Saisissez l\'ID client de votre application GitHub';
$string['clientsecret'] = 'Secret client de l\'application GitHub';
$string['clientsecret_desc'] = 'Saisissez le secret client de votre application GitHub';
$string['githubappsetup'] = 'Configuration de l\'application GitHub';
$string['githubappsetup_desc'] = 'Pour utiliser ce plugin, vous devez créer une application GitHub. <a href="https://github.com/settings/apps/new" target="_blank">Créer une application GitHub ici</a>.<br>
<strong>URL de redirection d\'autorisation :</strong> {$a}<br>
<strong>Permissions requises :</strong> Contenu du dépôt (lecture), Email utilisateur (lecture)<br>
Après avoir créé l\'application, saisissez le Slug de l\'application (depuis l\'URL de l\'application), l\'ID client et le Secret client ci-dessous.';

// Account linking
$string['linkaccount'] = 'Installer l\'application GitHub';
$string['unlinkaccount'] = 'Déconnecter le compte GitHub';
$string['accountlinked'] = 'L\'application GitHub est installée et connectée à votre compte';
$string['accountnotlinked'] = 'L\'application GitHub n\'est pas installée';
$string['githubusername'] = 'Nom d\'utilisateur GitHub';
$string['linkgithub'] = 'Installez l\'application GitHub pour accorder l\'accès à vos dépôts. Vous pouvez personnaliser les dépôts à partager lors de l\'installation.';
$string['linkedas'] = 'Connecté en tant que : {$a}';
$string['linksuccess'] = 'Application GitHub installée et liée avec succès';
$string['linkerror'] = 'Erreur lors de l\'installation de l\'application GitHub';
$string['unlinksuccess'] = 'Votre compte GitHub a été déconnecté de Moodle';

// User preferences page
$string['linkgithubaccount'] = 'Installer l\'application GitHub';
$string['managegithubaccount'] = 'Gérer l\'application GitHub';
$string['githubaccountlinked'] = 'Application GitHub (installée)';

// GitHub profile display
$string['viewongithub'] = 'Voir sur GitHub';
$string['configureapp'] = 'Configurer l\'application';
$string['publicrepos'] = '{$a} dépôts publics';

// Errors
$string['error:noclientid'] = 'ID client de l\'application GitHub non configuré';
$string['error:noclientsecret'] = 'Secret client de l\'application GitHub non configuré';
$string['error:oauth'] = 'Échec de l\'authentification OAuth';
$string['error:apiconnection'] = 'Impossible de se connecter à l\'API GitHub';
$string['error:tokeninvalid'] = 'Votre jeton GitHub n\'est plus valide. Veuillez reconnecter votre compte GitHub.';
$string['error:notlinked'] = 'Vous devez d\'abord installer et lier l\'application GitHub.';
$string['appuninstalled'] = 'Votre autorisation GitHub n\'est plus valide (application désinstallée ou accès révoqué). Veuillez lier à nouveau votre compte.';

// Token validation
$string['tokenvalidated'] = 'Jeton GitHub validé avec succès';
$string['tokenvalidation'] = 'Validation du jeton GitHub...';

$string['unlinkconfirm'] = 'Déconnecter votre compte GitHub de Moodle ? Les enseignants ne pourront plus consulter ni télécharger les dépôts que vous avez rendus tant que vous ne l\'aurez pas lié à nouveau.';

// Confidentialité.
$string['privacy:metadata:tokens'] = 'Autorisation GitHub de l\'utilisateur, utilisée pour accéder aux dépôts qu\'il rend.';
$string['privacy:metadata:tokens:userid'] = 'L\'identifiant de l\'utilisateur Moodle.';
$string['privacy:metadata:tokens:githubusername'] = 'L\'identifiant GitHub de l\'utilisateur.';
$string['privacy:metadata:tokens:accesstoken'] = 'Le jeton d\'accès GitHub (chiffré).';
$string['privacy:metadata:tokens:refreshtoken'] = 'Le jeton de rafraîchissement GitHub (chiffré).';
$string['privacy:metadata:tokens:scope'] = 'Les permissions accordées à l\'application.';
$string['privacy:metadata:tokens:installationid'] = 'L\'identifiant d\'installation de l\'application GitHub.';
$string['privacy:metadata:tokens:timecreated'] = 'La date à laquelle le compte a été lié.';
$string['privacy:metadata:tokens:timemodified'] = 'La date de dernière mise à jour de l\'autorisation.';
$string['privacy:metadata:github'] = 'Le plugin appelle l\'API GitHub pour le compte de l\'utilisateur afin de lister et lire ses dépôts.';
$string['privacy:metadata:github:accesstoken'] = 'Le jeton d\'accès est envoyé à GitHub pour authentifier chaque requête.';
