# Audit et refonte — novembre 2026

Audit de `local_githubauth` et `mod_githubsubmission` (v1.1.0), suivi d'une refonte qui corrige
l'ensemble des points listés ci-dessous sauf mention contraire.

## Méthode et limites

- Lecture intégrale du code (≈ 4 500 lignes PHP) et vérification des API Moodle utilisées contre
  le source de Moodle 4.5 (encryption, completion, backup, privacy, formulaires, sorties).
- Aucun Moodle n'a été exécuté pendant l'audit. La vérification repose sur :
  - `php -l` (PHP 8.3) et un contrôle manuel de la compatibilité PHP 7.3 ;
  - une suite de tests autonome (`tests/standalone/run.php`, 106 vérifications) qui exécute les
    vraies classes du plugin avec des bouchons Moodle (base en mémoire, faux client HTTP) ;
  - un test d'intégration réel de l'archiveur Git (`--network`) : clone d'un dépôt public GitHub,
    checkout du commit rendu, contrôle de `.git/config` et du contenu du ZIP ;
  - des tests unitaires du graphe de commits (`tests/js/gitgraph_test.js`) ;
  - une relecture indépendante de la version refondue. Elle a relevé six points, tous corrigés :
    une XSS introduite par la refonte dans le nouveau sélecteur de version (le template core
    `single_select` n'échappe pas les libellés), la suppression d'un token si le rafraîchissement
    échouait pendant une panne de GitHub, une boucle de redirection en cas d'échec de liaison, des
    noms accentués tronqués par `escapeshellarg()` en locale C (téléchargements en échec), un id
    d'installation non vérifié et des téléchargements déclenchables sans `sesskey`.
- **À faire avant mise en production** : la recette manuelle en fin de document, sur un Moodle réel
  (idéalement 4.5 LTS et la plus ancienne version encore utilisée).

## Constats

### Critiques

| # | Constat | Impact | Correction |
|---|---------|--------|------------|
| C1 | Le clone se faisait avec `https://TOKEN@github.com/...` : git écrit cette URL dans `.git/config`, qui était zippé et **envoyé à l'enseignant**. Le token apparaissait aussi dans `ps` et dans les messages de debug. | Fuite du token d'accès GitHub de chaque étudiant (accès à ses dépôts privés). | Le token est fourni à git par un *credential helper* qui le lit dans l'environnement (toutes versions de git) ; l'URL distante est propre. Vérifié par test réel. |
| C2 | Noms de fichiers et de branches affichés sans échappement dans le visualiseur (`html_writer::link($url, $item->name)`, `<option>`, badges, titre de fichier). Git accepte `<img src=x onerror=…>` comme nom de fichier et `<svg/onload=…>` comme nom de branche. | XSS stockée exécutée dans la session de l'enseignant (notes, données du cours…). | Tout ce qui vient de GitHub ou de la base est échappé ; affichage centralisé (`repository_browser`, `ui`). |
| C3 | Si la liste de dépôts de l'étudiant était vide, l'élément `select` de QuickForm acceptait **n'importe quelle valeur** ; une URL `javascript:…//github.com/a/b` passait la regex et était rendue en `href` dans les pages enseignant. | XSS stockée contre les enseignants. | Le dépôt est revalidé côté serveur contre la liste, puis lu via l'API ; propriétaire, nom et URL viennent de GitHub. Les liens sont reconstruits depuis des noms validés (`github_links`), jamais depuis l'URL stockée. L'upgrade réécrit les URL existantes. |
| C4 | Le ZIP suivait les liens symboliques (`ZipArchive::addFile`). Un étudiant pouvait committer `leak -> /var/www/moodle/config.php`. | Divulgation de fichiers du serveur (identifiants de base de données) dans le ZIP enseignant. | Checkout avec `core.symlinks=false` et liens ignorés à l'archivage. Protocoles git limités à https. |
| C5 | `FEATURE_BACKUP_MOODLE2` déclaré sans aucun fichier `backup/`. `backup_factory` instancie la classe sans vérifier qu'elle existe. | **Erreur fatale sur toute sauvegarde, import ou copie** d'un cours contenant l'activité. | Backup/restore implémentés (activité + rendus, décalage des dates, barèmes). |

### Élevés

| # | Constat | Impact | Correction |
|---|---------|--------|------------|
| E1 | `callback.php` ne vérifiait le `state` OAuth **que s'il était présent**. | CSRF de liaison : un lien forgé lie le compte Moodle d'une victime au GitHub de l'attaquant. | Un code n'est échangé qu'avec le `state` à usage unique de la session (`hash_equals`). Les retours d'installation de la GitHub App sans `state` relancent une autorisation OAuth propre (garde anti-boucle). |
| E2 | Toute réponse 403 (limite de débit) ou erreur réseau était interprétée comme « token invalide » et **supprimait le token**. | Étudiants déliés en masse quand l'API GitHub sature ; enseignants bloqués. | Seul un HTTP 401 invalide un token, et il n'est supprimé que si GitHub rejette aussi le refresh token (`bad_refresh_token`). Une panne de l'endpoint OAuth ou un mauvais secret client ne supprime rien. |
| E3 | Dates jamais appliquées : date limite et « retards autorisés » ignorés ; la date d'ouverture n'était vérifiée que dans `view.php`, pas dans `submit.php`. | Rendu possible à tout moment par URL directe. | Règles centralisées (`submission_window`) et appliquées dans `submit.php` ; rendus en retard signalés. |
| E4 | Le visualiseur et les téléchargements utilisaient la tête de branche, pas le commit enregistré au rendu. | Un étudiant pouvait pousser après l'échéance : l'enseignant évaluait le nouveau code. | Visualiseur et ZIP épinglés sur le commit rendu ; un sélecteur permet de voir l'état actuel des branches, avec avertissement. |
| E5 | Tokens d'accès et de rafraîchissement stockés en clair. | Une sauvegarde ou un dump SQL expose les accès GitHub de tous les étudiants. | Chiffrement au repos via `\core\encryption` (clé du site) ; l'upgrade chiffre les tokens existants. |
| E6 | Aucun privacy provider (le CHANGELOG l'annonçait), tokens des utilisateurs supprimés jamais nettoyés. | Non-conformité RGPD : données ni exportables ni supprimables via l'outil Moodle. | Providers pour les deux plugins, observateur `user_deleted`. |

### Moyens

| # | Constat | Correction |
|---|---------|------------|
| M1 | Achèvement cassé : le champ `completionsubmit` n'existait pas en base (règle jamais enregistrée) ; `get_completion_state` ignorait `$type`, donc une activité « achevée à la consultation » ne l'était jamais sans rendu ; état non mis à jour au rendu. | Champ ajouté, `custom_completion` (API 3.11+), `update_state()` au rendu, `data_postprocessing`, suffixe 4.3+. |
| M2 | Les documents d'erreur GitHub (`{"message": "Not Found"}`) étaient renvoyés comme des données. | Tout code HTTP hors 2xx renvoie `false`. |
| M3 | Branche non vérifiée : on pouvait rendre une branche inexistante (SHA nul). | Branche vérifiée via l'API ; vide = branche par défaut du dépôt. |
| M4 | Pas de pagination : au-delà de 100 dépôts ou 30 branches, la liste était tronquée. | Pagination bornée (1 000 éléments). |
| M5 | Notation : saisie non validée, note 0 affichée vide (`!empty`), barèmes proposés par le formulaire mais ignorés (aucune note possible), `update_grades` envoyait des notes nulles (risque d'effacement). | Formulaire validé (décimales localisées), barèmes gérés, `update_grades` ne touche plus aux notes, avertissement si la note est verrouillée/surchargée. |
| M6 | Rafraîchissements concurrents : les refresh tokens GitHub sont à usage unique, deux requêtes simultanées invalidaient le token. | Verrou par utilisateur et détection d'un rafraîchissement déjà effectué. |
| M7 | `link.php` : `redirect()` après l'en-tête, 3 appels `/user` par affichage, compte affiché « lié » après suppression du token, aucun contrôle de capacité sur `link.php`/`callback.php`. | Réécrit ; bouton « Déconnecter » (révoque le token chez GitHub). |
| M8 | Segments d'URL d'API non encodés (chemins avec espace, `?`, `#` cassés ; noms injectables dans le chemin). | Encodage segment par segment. |
| M9 | Sélecteur de branche : `selected=""` sur toutes les options (la dernière toujours sélectionnée). | `single_select` natif. |
| M10 | `requires = 2020110900` = Moodle **3.10**, alors que 3.11 est annoncé (et requis par les API utilisées). | `2021051700` (3.11.0). |
| M11 | « Tout télécharger » : deux homonymes → le second clone échouait ; échecs silencieux ; fichiers temporaires laissés en cas d'erreur. Téléchargements déclenchables par une requête intersite (GET sans `sesskey`). | Dossiers suffixés par l'id, `_summary.txt` dans l'archive, `make_request_directory()`, `sesskey` exigé. Les chemins ne passent plus par le shell (noms accentués). |
| M12 | Lien Codespaces invalide (le paramètre `repo` attend un id numérique). | `codespaces.new/{owner}/{repo}/tree/{branch}`. |
| M13 | Pas de timeout HTTP : une API GitHub lente bloquait les pages. | Timeouts 5 s / 20 s. |

### Faibles

- Requêtes N+1 dans la page de notation, le résumé et « tout télécharger » (2 requêtes par étudiant).
- `print_error()` déprécié, chaînes en anglais codées en dur.
- Code mort : `view_submission.php` (aucun lien), timeline dupliquée en `display:none`, méthodes d'API inutilisées, `get_user_grades()` vide.
- JS et CSS inline (incompatible avec une CSP stricte) → module AMD et `styles.css`.
- `require_once($CFG->…)` sans `global $CFG` dans une classe autoloadée.
- Documentation inexacte (événements et privacy annoncés mais absents, « version exacte » de dépendance).

## Accès aux dépôts privés (enquête de novembre 2026)

Symptôme remonté : un enseignant n'arrivait pas à récupérer les dépôts privés des étudiants.
Quatre causes indépendantes, de la plus probable à la moins probable :

1. **Téléchargement ZIP impossible pour tout dépôt privé (cause déterministe).** Le clone utilisait
   `https://TOKEN@github.com/…` : le token y est un *nom d'utilisateur sans mot de passe*. Un dépôt
   privé répond 401, git cherche alors à demander le mot de passe dans un terminal et, sous PHP
   (pas de TTY), échoue : `fatal: could not read Password … No such device or address`. Un dépôt public
   ne déclenche pas de 401, d'où l'impression que « seuls les privés » posaient problème.
   Reproduit avec git 2.43. **Corrigé** : un *credential helper* fournit `x-access-token` + le token
   (format documenté par GitHub pour les tokens d'application), lu dans l'environnement. Fonctionne
   avec toutes les versions de git (la première version de la refonte utilisait `GIT_CONFIG_COUNT`,
   ignoré silencieusement avant git 2.31, par exemple sur Debian 11).
2. **Liens ouverts avec le compte GitHub de l'enseignant.** Le bouton « Download ZIP » de la page de
   notation pointait vers l'archive github.com, comme les liens dépôt / branche / commit et
   Codespaces : ils s'ouvrent dans le navigateur avec la session GitHub *de l'enseignant*, qui
   n'a pas accès aux dépôts privés de l'étudiant (GitHub répond 404). Le serveur, lui, a toujours
   utilisé le token de l'étudiant. **Corrigé** : téléchargement via Moodle, liens principaux vers le
   visualiseur Moodle (token de l'étudiant), liens GitHub signalés comme utilisant votre compte et
   note explicative.
3. **Tokens perdus.** Les tokens des GitHub Apps expirent toutes les 8 h et sont rafraîchis
   automatiquement ; l'ancien code supprimait pourtant le token sur une limite de débit, une erreur
   réseau, un échec de rafraîchissement ou deux rafraîchissements concurrents (« l'étudiant doit
   relier son compte »). En relinkant, un étudiant dont l'application était déjà installée était
   envoyé sur la page d'installation, qui ne revient vers Moodle que si « Redirect on update » est
   coché : aucun nouveau token n'était créé. **Corrigé** : suppression uniquement sur rejet explicite,
   verrou de rafraîchissement, liaison par autorisation OAuth (revient toujours vers Moodle) puis
   installation de l'application seulement si elle n'est installée nulle part.
4. **Dépôt hors du périmètre de l'installation.** Un token utilisateur de GitHub App n'atteint que les
   dépôts accessibles à la fois à l'utilisateur et à l'installation de l'application. Si l'étudiant
   retire le dépôt de l'installation (« Only select repositories »), désinstalle l'application, ou
   rend un dépôt d'organisation où l'application n'est pas installée, GitHub répond 404 alors que le
   token est valide. **Désormais diagnostiqué** dans le visualiseur et les ZIP (message explicite
   indiquant quoi demander à l'étudiant) ; la page de rendu et la page du compte indiquent comment
   donner accès à un dépôt.

Configuration de l'application GitHub à vérifier : permission *Contents: Read-only* (sans elle,
l'API et git renvoient 404 sur les dépôts privés), *Request user authorization (OAuth) during
installation* cochée, callback `…/local/githubauth/callback.php`, slug renseigné dans Moodle.

Pour savoir laquelle vous a touché : visualiseur OK mais ZIP en échec → cause 1 ; page 404 sur
github.com → cause 2 ; « l'étudiant doit relier son compte » → cause 3 ; « impossible de charger le
dépôt » dans le visualiseur → cause 4.

## Changements de comportement à communiquer

- **Enseignants** : le visualiseur et les ZIP montrent par défaut le **commit rendu**. Les rendus après
  la date de remise sont marqués « En retard » ; sans « retards autorisés », les rendus ferment à la
  date de remise. Un badge signale les étudiants dont le lien GitHub a expiré.
- **Étudiants** : la branche est vérifiée (laisser vide = branche par défaut). L'action « Désinstaller
  l'application » devient « Déconnecter le compte GitHub ».
- **Administrateurs** :
  - les tokens sont chiffrés avec la clé du site (`$CFG->dataroot/secret/key`) : **la conserver lors
    d'une migration de serveur**, sinon les étudiants devront relier leur compte ;
  - git doit être installé sur le serveur et exécutable par PHP (`proc_open`) pour les téléchargements ZIP ;
  - vérifier la configuration de l'application GitHub (voir « Accès aux dépôts privés ») ;
  - dans les ZIP, les liens symboliques sont des fichiers texte contenant leur cible.

## Compatibilité vérifiée (novembre 2026)

| Environnement | Vérification |
|---|---|
| Moodle 3.11.17+ (Build 20231207), PHP 7.4.33, MariaDB 10.6, git 2.30 | Installation et scénario complet (ci-dessous) |
| Moodle 3.11.17+, mise à jour depuis la v1.1.0 (2025121703) | `upgrade.php` sans erreur, schéma conforme, tokens en clair chiffrés et déchiffrés à l'identique (étudiants toujours liés), `completionsubmit` ajouté, URL de rendu reconstruite, note et achèvement conservés, observateur de suppression d'utilisateur actif, pages sans erreur |
| Moodle 5.2.4, PHP 8.3.36, MariaDB 11.4 | Installation et recette manuelle (liaison OAuth, installation de l'app, rendu d'un dépôt privé) |
| PHP 7.3, 7.4, 8.0, 8.1, 8.2, 8.3 | CI : lint et suite autonome (150 vérifications, dont un clone git réel) |

**Analyse statique contre les sources de Moodle 3.11.18** (outil jetable, tokenizer PHP) : les 1 671
références du code (fonctions, classes, constantes de classe, méthodes statiques) existent en 3.11, à
deux exceptions près, protégées par `defined()` et `method_exists()` (`FEATURE_MOD_PURPOSE`, `get_suffix()`).
Les 59 méthodes qui surchargent une classe ou une interface du cœur ont la même signature qu'en 3.11.
Les 14 chaînes de langue du cœur utilisées existent en 3.11, ainsi que les icônes (Font Awesome).
Les classes CSS sont doublées Bootstrap 4/5 (`mr-2 me-2`, `badge-x bg-x`).

**Scénario sur Moodle 3.11** (`DEBUG_DEVELOPER`, affichage des erreurs activé, chaque page analysée
pour les notices PHP, messages `debugging()`, exceptions et chaînes manquantes) : installation CLI et
`check_database_schema` ; contrôle de configuration de la page de réglages ; création d'activité par
`create_module()` **et** par le formulaire (achèvement « rendre un dépôt », élément de note) ; vues
enseignant et étudiant, liste des instances, page de liaison, préférences ; liste des dépôts et rendu de
`Meika-ai/test-moodle` (privé) avec l'API GitHub réelle ; visualiseur (fichiers et historique) ;
notation 15/20 répercutée dans le carnet de notes ; achèvement passé à « terminé » ; ZIP individuel et
global (clone authentifié avec git 2.30, sesskey exigée) ; événements journalisés ; fournisseurs RGPD ;
suppression de l'activité (corbeille, aucun élément de note ni événement orphelin) ; sauvegarde et
restauration du cours avec le rendu ; réinitialisation ; cron. Résultat : aucune erreur ni notice.

**Non couvert sur 3.11** : la liaison OAuth elle-même (le jeton de test venait de l'instance 5.2, l'URL de
rappel de l'instance de test n'étant pas déclarée dans l'app ; ce code ne dépend pas de la version de
Moodle), PostgreSQL et le thème Classic.

## Dette restante et recommandations

1. **Relever le minimum à Moodle 4.1+ (idéalement 4.5 LTS) dès que les sites cibles auront migré** :
   3.11 n'est plus maintenu depuis 2023 et n'accepte que PHP 7.3 à 8.0, sans correctifs de sécurité.
   Cela permettrait de supprimer les adaptations de compatibilité (suffixe de complétion,
   `single_button`, en-tête d'activité < 4.0).
2. **Mettre en place `moodle-plugin-ci`** (phpcs `moodle-cs`, PHPUnit, Behat) sur un vrai Moodle.
   La suite autonome est un filet de sécurité, pas un remplacement.
3. Stocker note et **commentaire** dans une table du module (aujourd'hui pas de feedback écrit).
4. Événements de calendrier pour les dates de remise, prolongations individuelles.
5. « Tout télécharger » est synchrone : passer par une tâche adhoc pour les grosses promotions.
6. Mettre en cache (MUC) les réponses de l'API dans le visualiseur pour limiter la consommation du quota.
7. Remplacer `html_writer` par des templates Mustache / renderers.
8. Remplacer les en-têtes `@copyright 2025 Your Name` par le vrai titulaire.

## Recette manuelle (Moodle réel)

- [x] Mise à jour depuis 1.1.0 : tokens chiffrés en base, étudiants toujours liés (Moodle 3.11, novembre 2026).
- [ ] Liaison avec slug d'App (installation) et sans slug (OAuth) ; lien forgé `callback.php?code=x` sans `state` → pas de liaison.
- [ ] Rendu d'un dépôt privé ; branche vide ; branche inexistante (erreur).
- [ ] En enseignant : visualiseur **et** ZIP d'un dépôt privé ; liens de dépôt/branche/commit ouvrant le visualiseur.
- [ ] Re-liaison d'un étudiant dont l'application est déjà installée : retour direct dans Moodle.
- [ ] Dépôt retiré de l'installation de l'application : message « l'autorisation ne donne plus accès à ce dépôt ».
- [ ] Rendu impossible avant ouverture, après échéance (retards interdits), après date limite.
- [ ] Visualiseur : commit rendu par défaut, bascule sur une branche, fichier nommé `<b>x</b>.txt` affiché littéralement.
- [ ] ZIP individuel et global : `.git/config` sans token, `_summary.txt`, homonymes, étudiant au nom accentué.
- [ ] Annuler l'autorisation sur GitHub : retour sur la page du compte avec un message, sans boucle.
- [ ] Notation sur 20 avec virgule (`12,5`), note 0, barème, effacement.
- [ ] Achèvement « rendre un dépôt » et « consulter » seul.
- [ ] Sauvegarde/restauration et copie du cours, avec et sans données utilisateur.
- [ ] Export et suppression RGPD (outil Confidentialité).
- [ ] Réinitialisation du cours.
