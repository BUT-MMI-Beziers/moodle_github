# Moodle GitHub Submission Plugin

Ce projet contient deux plugins Moodle qui permettent aux étudiants de soumettre des dépôts GitHub au lieu de fichiers classiques.

## Plugins inclus

### 1. local_githubauth
Plugin d'authentification GitHub qui gère :
- Configuration de la GitHub App (Client ID et Secret)
- Authentification OAuth avec GitHub
- Liaison des comptes Moodle avec les comptes GitHub
- Stockage sécurisé des tokens d'accès

### 2. mod_githubsubmission
Module d'activité qui permet :
- Création d'activités "GitHub Submission"
- Sélection de dépôts GitHub par les étudiants
- Soumission de branches spécifiques
- Interface de notation pour les enseignants
- Visualisation des commits et de l'historique

## Compatibilité

- Moodle 3.11+ (4.5 LTS recommandé)
- PHP 7.3+ avec les extensions `curl`, `zip` et `sodium`
- Testé de bout en bout (novembre 2026) sur **Moodle 3.11.17+ / PHP 7.4 / MariaDB 10.6** et
  **Moodle 5.2.4 / PHP 8.3 / MariaDB 11.4** ; tests autonomes sur PHP 7.3 à 8.3 en CI
  (détails dans [docs/AUDIT.md](docs/AUDIT.md#compatibilité-vérifiée-novembre-2026))
- `git` sur le serveur, exécutable par PHP (`proc_open`), pour les téléchargements ZIP

## Installation

### 1. Installation des plugins

Copiez les dossiers dans votre installation Moodle :

```bash
# Plugin d'authentification GitHub
cp -r local/githubauth /path/to/moodle/local/

# Module d'activité GitHub Submission
cp -r mod/githubsubmission /path/to/moodle/mod/
```

### 2. Installation via l'interface Moodle

1. Connectez-vous en tant qu'administrateur
2. Accédez à **Administration du site > Notifications**
3. Suivez les instructions pour installer les deux plugins
4. Les tables de base de données seront créées automatiquement

## Configuration

### 1. Créer une GitHub App

1. Accédez à https://github.com/settings/apps/new
2. Remplissez les informations :
   - **GitHub App name** : Moodle GitHub Integration (ou un nom de votre choix)
   - **Homepage URL** : URL de votre site Moodle
   - **Callback URL** : `https://votremoodle.com/local/githubauth/callback.php`
   - **Request user authorization (OAuth) during installation** : **cochée**
   - **Webhook** : Décochez "Active"

3. **Permissions** :
   - Repository permissions > Contents : **Read-only** (indispensable : sans elle, les dépôts privés renvoient 404)
   - Repository permissions > Metadata : **Read-only** (ajoutée automatiquement)

4. **Where can this GitHub App be installed?** : **Any account**.
   Chaque étudiant installe l'application sur *son* compte et choisit les dépôts accessibles :
   un token d'étudiant n'atteint que les dépôts couverts par son installation. Avec « Only on this
   account », les étudiants ne peuvent pas l'installer et leurs dépôts privés restent inaccessibles.

5. Cliquez sur **Create GitHub App**

6. Après la création :
   - Notez le **slug** (dernière partie de l'URL de l'application, `github.com/apps/<slug>`)
   - Notez le **Client ID** (en haut de la page, section *About* : 20 caractères commençant par `Iv`, à ne confondre ni avec l'*App ID*, un nombre, ni avec le secret)
   - Générez un **Client Secret** et notez-le

### 2. Configurer le plugin dans Moodle

1. Accédez à **Administration du site > Plugins > Plugins locaux > GitHub Authentication**
2. Entrez le **slug** de votre GitHub App (sans slug, le plugin se comporte comme une ancienne « OAuth App »)
3. Entrez le **Client ID** de votre GitHub App
4. Entrez le **Client Secret** de votre GitHub App
5. Sauvegardez les paramètres : le bloc **Vérification de la configuration** en haut de la page interroge GitHub et signale une app privée (les étudiants tombent alors sur une 404 en l'installant), un slug faux ou un Client ID qui n'appartient pas à l'app

### Dépôts privés : qui accède à quoi ?

- Le visualiseur de dépôt et les téléchargements ZIP utilisent **l'autorisation GitHub de l'étudiant** :
  ils fonctionnent pour ses dépôts privés, à condition que l'application GitHub y ait accès
  (l'étudiant choisit les dépôts lors de l'installation, et peut les modifier depuis la page de son compte).
- Les liens « Ouvrir sur GitHub » et Codespaces s'ouvrent avec **le compte GitHub de l'enseignant** :
  pour un dépôt privé, ils ne fonctionnent que si l'étudiant a donné accès à l'enseignant sur GitHub.
- Si un dépôt devient inaccessible, le visualiseur et le fichier `_summary.txt` des ZIP indiquent pourquoi
  (autorisation rejetée, dépôt hors du périmètre de l'application, branche supprimée, GitHub indisponible).

## Utilisation

### Pour les étudiants

#### 1. Lier le compte GitHub

1. Accédez à votre profil utilisateur
2. Ou accédez directement à `/local/githubauth/link.php`
3. Cliquez sur **Link GitHub Account**
4. Autorisez l'application GitHub
5. Vous serez redirigé vers Moodle avec votre compte lié

#### 2. Soumettre un dépôt

1. Dans un cours, cliquez sur une activité "GitHub Submission"
2. Si votre compte n'est pas lié, suivez les instructions pour le lier
3. Cliquez sur **Submit repository**
4. Sélectionnez le dépôt dans la liste déroulante
5. Entrez le nom de la branche (par défaut : "main")
6. Cliquez sur **Submit repository**
7. Votre soumission est enregistrée avec le SHA du dernier commit

### Pour les enseignants

#### 1. Créer une activité GitHub Submission

1. Dans un cours, activez le mode édition
2. Cliquez sur **Ajouter une activité ou une ressource**
3. Sélectionnez **GitHub Submission**
4. Configurez :
   - Nom de l'activité
   - Description
   - Date limite (optionnel)
   - Date de fermeture (optionnel)
   - Autoriser les soumissions tardives
   - Note maximale
5. Sauvegardez

#### 2. Voir et noter les soumissions

1. Accédez à l'activité GitHub Submission
2. Cliquez sur **Submissions**
3. Vous verrez la liste de tous les étudiants inscrits
4. Pour chaque soumission :
   - Lien direct vers le dépôt GitHub
   - Branche soumise
   - Date de soumission
5. Cliquez sur **View submission** pour voir les détails :
   - Informations du dépôt
   - Liste des derniers commits
   - Lien vers le commit spécifique soumis

## Structure des fichiers

L'arborescence détaillée est décrite dans [CLAUDE.md](CLAUDE.md#directory-layout). En résumé :

- `local/githubauth/` : liaison du compte GitHub (OAuth / GitHub App), stockage chiffré des tokens ;
- `mod/githubsubmission/` : activité de rendu, visualiseur de dépôt, téléchargements ZIP, notation ;
- `scripts/` et `tests/` : version, contrôles et tests exécutables sans Moodle ;
- `docs/AUDIT.md` : rapport d'audit (novembre 2026) et dette technique restante.

## Règles de remise

- Avant la date d'ouverture : rendu impossible.
- Après la date de remise : rendu fermé, sauf si « Autoriser les remises en retard » est activé (le rendu est alors marqué « En retard »).
- Après la date limite : rendu fermé dans tous les cas.
- Au rendu, le dernier commit de la branche est enregistré : le visualiseur et les ZIP montrent **ce commit** par défaut. Un sélecteur permet de consulter l'état actuel des branches.

## Tables de base de données

### local_githubauth_tokens
Stocke les tokens OAuth des utilisateurs :
- `id` : ID unique
- `userid` : ID de l'utilisateur Moodle
- `githubusername` : Nom d'utilisateur GitHub
- `accesstoken` / `refreshtoken` : tokens chiffrés avec la clé du site (`\core\encryption`)
- `tokentype` : Type de token (bearer)
- `scope` : Portée du token
- `timecreated` : Date de création
- `timemodified` : Date de modification

### githubsubmission
Instances d'activités :
- `id` : ID unique
- `course` : ID du cours
- `name` : Nom de l'activité
- `intro` : Description
- `grade` : Note maximale (négatif = barème)
- `allowsubmissionsfromdate` : Date d'ouverture
- `completionsubmit` : Achèvement au rendu
- `duedate` : Date limite
- `cutoffdate` : Date de fermeture
- `allowlatesubmissions` : Autoriser les soumissions tardives

### githubsubmission_subs
Soumissions des étudiants :
- `id` : ID unique
- `githubsubmission` : ID de l'activité
- `userid` : ID de l'utilisateur
- `repositoryurl` : URL du dépôt
- `repositoryowner` : Propriétaire du dépôt
- `repositoryname` : Nom du dépôt
- `branch` : Branche soumise
- `commitsha` : SHA du commit
- `timesubmitted` / `timemodified` : Dates du premier et du dernier rendu

## Sécurité

### Tokens d'accès
- Les tokens sont chiffrés en base avec la clé du site (`$CFG->dataroot/secret/key`) : **conservez cette clé lors d'une migration de serveur**, sinon les étudiants devront relier leur compte
- Ils ne sont jamais placés dans une URL ni sur une ligne de commande (le ZIP téléchargé ne contient aucun identifiant)
- Un token n'est supprimé que si GitHub le rejette (HTTP 401) et qu'il ne peut pas être rafraîchi
- « Déconnecter le compte GitHub » révoque le token chez GitHub
- Portée minimale : lecture seule des dépôts
- Données personnelles déclarées à l'API Privacy de Moodle (export et suppression RGPD)

### Permissions Moodle
- `local/githubauth:manage` : Gérer la configuration (administrateurs)
- `local/githubauth:link` : Lier un compte GitHub (tous les utilisateurs)
- `mod/githubsubmission:addinstance` : Créer une activité (enseignants)
- `mod/githubsubmission:submit` : Soumettre un dépôt (étudiants)
- `mod/githubsubmission:view` : Voir l'activité (tous)
- `mod/githubsubmission:grade` : Noter les soumissions (enseignants)

## Améliorations futures possibles

- [ ] Sélection de branche via AJAX
- [ ] Webhook GitHub pour notifications de push
- [ ] Analyse automatique du code (linting, tests)
- [ ] Intégration avec GitHub Actions
- [ ] Export des soumissions
- [ ] Commentaires en ligne sur le code
- [ ] Support des GitHub Classroom
- [ ] Détection de plagiat via API GitHub

## Développement et Contribution

### 🤖 Système d'automation

Ce projet utilise **GitHub Actions** pour gérer automatiquement les versions et releases.

#### Fonctionnement automatique

Lorsque vous poussez vers la branche `main` :
1. ✅ Le système détecte vos commits
2. 🔢 Bump automatique de la version selon le type de commit
3. 🏷️ Création d'un tag Git
4. 📦 Génération des archives de plugins
5. 🚀 Publication d'une release GitHub

#### Conventional Commits

Utilisez ces préfixes de commit pour contrôler le versionnement :

| Type de commit | Description | Bump de version |
|---------------|-------------|-----------------|
| `feat:` | Nouvelle fonctionnalité | **Minor** (1.x.0) |
| `fix:` | Correction de bug | **Patch** (1.0.x) |
| `BREAKING CHANGE:` | Changement incompatible | **Major** (x.0.0) |
| `docs:` | Documentation | Aucun |
| `chore:` | Maintenance | Aucun |

**Exemples** :
```bash
# Minor bump (1.0.0 → 1.1.0)
git commit -m "feat(submission): add private repository support"

# Patch bump (1.0.0 → 1.0.1)
git commit -m "fix(auth): resolve token refresh issue"

# Major bump (1.0.0 → 2.0.0)
git commit -m "feat!: change API structure

BREAKING CHANGE: API endpoints have been restructured"
```

#### Versionnement synchronisé

Les deux plugins partagent toujours la **même version** :
- Format Git : `v1.2.3` (semantic versioning)
- Format Moodle : `2025111803` (YYYYMMDDXX)
- Dépendance maintenue automatiquement

#### Release manuelle

Pour créer une release manuellement :
1. Allez dans **Actions** > **Create Release**
2. Cliquez sur **Run workflow**
3. Choisissez le type : `patch`, `minor`, ou `major`
4. La release sera créée automatiquement

#### Documentation

- 📚 [Guide de contribution](.github/CONTRIBUTING.md) - Comment contribuer
- 🤖 [Documentation automation](.github/AUTOMATION.md) - Détails techniques
- 📝 [Changelog](CHANGELOG.md) - Historique des versions

### 🔧 Développement local

```bash
# Cloner le repo
git clone https://github.com/BUT-MMI-Beziers/moodle_github.git

# Créer une branche
git checkout -b feat/my-feature

# Faire vos modifications
# ...

# Vérifier (lint, schémas, chaînes de langue, tests autonomes)
scripts/check.sh

# Commit avec conventional commits
git commit -m "feat(scope): description"

# Pousser et créer une PR
git push origin feat/my-feature
```

Une fois votre PR mergée dans `main`, la release sera créée automatiquement !

## Support

Pour toute question ou problème :
1. Vérifiez que les deux plugins sont bien installés
2. Vérifiez la configuration de la GitHub App
3. Consultez les logs Moodle : **Administration du site > Rapports > Logs**
4. Vérifiez les permissions des utilisateurs
5. Ouvrez une [issue](https://github.com/BUT-MMI-Beziers/moodle_github/issues) sur GitHub

## Licence

GNU GPL v3 ou ultérieure

## Auteur

Développé pour Moodle 3.11+

---

**🌟 N'hésitez pas à contribuer !** Voir le [guide de contribution](.github/CONTRIBUTING.md)
