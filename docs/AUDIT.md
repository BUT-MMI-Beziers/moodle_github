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
| C1 | Le clone se faisait avec `https://TOKEN@github.com/...` : git écrit cette URL dans `.git/config`, qui était zippé et **envoyé à l'enseignant**. Le token apparaissait aussi dans `ps` et dans les messages de debug. | Fuite du token d'accès GitHub de chaque étudiant (accès à ses dépôts privés). | Le token passe par l'environnement de git (`GIT_CONFIG_COUNT`, git ≥ 2.31) ; l'URL distante est propre. Vérifié par test réel. |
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

## Changements de comportement à communiquer

- **Enseignants** : le visualiseur et les ZIP montrent par défaut le **commit rendu**. Les rendus après
  la date de remise sont marqués « En retard » ; sans « retards autorisés », les rendus ferment à la
  date de remise. Un badge signale les étudiants dont le lien GitHub a expiré.
- **Étudiants** : la branche est vérifiée (laisser vide = branche par défaut). L'action « Désinstaller
  l'application » devient « Déconnecter le compte GitHub ».
- **Administrateurs** :
  - les tokens sont chiffrés avec la clé du site (`$CFG->dataroot/secret/key`) : **la conserver lors
    d'une migration de serveur**, sinon les étudiants devront relier leur compte ;
  - git ≥ 2.31 est requis sur le serveur pour télécharger les dépôts privés ;
  - dans les ZIP, les liens symboliques sont des fichiers texte contenant leur cible.

## Dette restante et recommandations

1. **Relever le minimum à Moodle 4.1+ (idéalement 4.5 LTS)** : 3.11 n'est plus maintenu depuis 2023.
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

- [ ] Mise à jour depuis 1.1.0 : tokens chiffrés en base, étudiants toujours liés.
- [ ] Liaison avec slug d'App (installation) et sans slug (OAuth) ; lien forgé `callback.php?code=x` sans `state` → pas de liaison.
- [ ] Rendu d'un dépôt privé ; branche vide ; branche inexistante (erreur).
- [ ] Rendu impossible avant ouverture, après échéance (retards interdits), après date limite.
- [ ] Visualiseur : commit rendu par défaut, bascule sur une branche, fichier nommé `<b>x</b>.txt` affiché littéralement.
- [ ] ZIP individuel et global : `.git/config` sans token, `_summary.txt`, homonymes, étudiant au nom accentué.
- [ ] Annuler l'autorisation sur GitHub : retour sur la page du compte avec un message, sans boucle.
- [ ] Notation sur 20 avec virgule (`12,5`), note 0, barème, effacement.
- [ ] Achèvement « rendre un dépôt » et « consulter » seul.
- [ ] Sauvegarde/restauration et copie du cours, avec et sans données utilisateur.
- [ ] Export et suppression RGPD (outil Confidentialité).
- [ ] Réinitialisation du cours.
