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
$string['clientid_desc'] = 'Affiché en haut de la page de réglages de l\'application GitHub (General, section About) : 20 caractères commençant par « Iv », par exemple Iv23li… Ce n\'est ni l\'App ID (un nombre) ni un secret client.';
$string['clientsecret'] = 'Secret client de l\'application GitHub';
$string['clientsecret_desc'] = 'Saisissez le secret client de votre application GitHub';
$string['configcheck'] = 'Vérification de la configuration';
$string['configcheck:incomplete'] = 'Saisissez l\'ID client et un secret client de l\'application GitHub.';
$string['configcheck:legacy'] = 'Pas de slug : le plugin fonctionne comme une ancienne OAuth App, et la configuration ne peut pas être vérifiée auprès de GitHub.';
$string['configcheck:unreachable'] = 'La configuration n\'a pas pu être vérifiée : GitHub n\'a pas répondu.';
$string['configcheck:notfound'] = 'GitHub ne connaît aucune application publique avec le slug « {$a} ». Soit le slug est faux (copiez-le depuis le lien public de l\'application, github.com/apps/&lt;slug&gt;), soit l\'application est privée : seul le compte propriétaire peut l\'installer, et les étudiants tombent sur une page 404 de GitHub après avoir lié leur compte. Pour la rendre publique : réglages de l\'application, Advanced, Make public.';
$string['configcheck:clientidmismatch'] = 'L\'ID client n\'appartient pas à l\'application « {$a} » : copiez-le depuis le haut de la page de réglages de l\'application.';
$string['configcheck:nocontents'] = 'L\'application « {$a} » n\'a pas la permission de dépôt « Contents » : les dépôts privés ne peuvent pas être lus. Réglez Contents sur Read-only dans les permissions de l\'application.';
$string['configcheck:ok'] = 'Application GitHub « {$a->name} » (propriétaire : {$a->owner}) trouvée : elle est publique et l\'ID client correspond.';
$string['githubappsetup'] = 'Configuration de l\'application GitHub';
$string['githubappsetup_desc'] = 'Créez une application GitHub (<a href="https://github.com/settings/apps/new" target="_blank">github.com/settings/apps/new</a>) avec :<ul><li><strong>Callback URL :</strong> {$a}</li><li><strong>Request user authorization (OAuth) during installation :</strong> cochée</li><li><strong>Repository permissions :</strong> Contents : Read-only (Metadata : Read-only est ajouté automatiquement)</li><li><strong>Where can this GitHub App be installed? :</strong> Any account</li></ul>Saisissez ensuite ci-dessous le slug de l\'application (dans son URL), le Client ID et un client secret. Le token d\'un étudiant n\'atteint que les dépôts couverts par son installation de l\'application : l\'étudiant les choisit à l\'installation et peut les modifier ensuite.';

// Account linking
$string['linkaccount'] = 'Lier le compte GitHub';
$string['unlinkaccount'] = 'Déconnecter le compte GitHub';
$string['accountlinked'] = 'Votre compte GitHub est lié';
$string['accountnotlinked'] = 'Votre compte GitHub n\'est pas lié';
$string['githubusername'] = 'Nom d\'utilisateur GitHub';
$string['linkgithub'] = 'Liez votre compte GitHub pour rendre des dépôts et permettre à vos enseignants de les consulter. Pour les dépôts privés, l\'application GitHub doit aussi y avoir accès : vous choisissez lesquels sur GitHub.';
$string['linkedas'] = 'Connecté en tant que : {$a}';
$string['linksuccess'] = 'Compte GitHub lié';
$string['linkerror'] = 'Le compte GitHub n\'a pas pu être lié';
$string['unlinksuccess'] = 'Votre compte GitHub a été déconnecté de Moodle';

// User preferences page
$string['linkgithubaccount'] = 'Lier le compte GitHub';
$string['managegithubaccount'] = 'Compte GitHub';
$string['githubaccountlinked'] = 'Application GitHub (installée)';

// GitHub profile display
$string['viewongithub'] = 'Voir sur GitHub';
$string['configureapp'] = 'Accès aux dépôts';
$string['publicrepos'] = '{$a} dépôts publics';

// Errors
$string['error:noclientid'] = 'ID client de l\'application GitHub non configuré';
$string['error:clientidinvalid'] = 'Un ID client GitHub ne contient que des lettres, des chiffres, des points, des tirets et des tirets bas.';
$string['error:clientidlookslikesecret'] = 'Cette valeur ressemble à un secret client ou à un jeton, pas à un ID client. L\'ID client est affiché en haut de la page de réglages de l\'application GitHub (General, section About) : 20 caractères commençant par « Iv ».';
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
$string['appnotinstalled'] = 'L\'application GitHub n\'est pas encore installée sur votre compte : Moodle ne voit pas vos dépôts privés. Installez-la et choisissez les dépôts que vous voulez rendre.';
$string['installapp'] = 'Installer l\'application GitHub';
$string['repositoryaccesshelp'] = 'Un dépôt manque ou est privé ? <a href="{$a}" target="_blank" rel="noopener noreferrer">Choisissez les dépôts accessibles à l\'application GitHub</a>.';
