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

- Moodle 3.11+
- PHP 7.3+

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
   - **Webhook** : Décochez "Active"

3. **Permissions** :
   - Repository permissions > Contents : **Read-only**
   - Repository permissions > Metadata : **Read-only**
   - Account permissions > Email addresses : **Read-only**

4. **Where can this GitHub App be installed?** : Choisissez selon vos besoins
   - "Only on this account" pour usage interne
   - "Any account" pour usage public

5. Cliquez sur **Create GitHub App**

6. Après la création :
   - Notez le **Client ID**
   - Générez un **Client Secret** et notez-le

### 2. Configurer le plugin dans Moodle

1. Accédez à **Administration du site > Plugins > Plugins locaux > GitHub Authentication**
2. Entrez le **Client ID** de votre GitHub App
3. Entrez le **Client Secret** de votre GitHub App
4. Sauvegardez les paramètres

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

```
moodle_github/
├── local/
│   └── githubauth/
│       ├── classes/
│       │   ├── github_api.php      # API GitHub
│       │   └── token_manager.php   # Gestion des tokens
│       ├── db/
│       │   ├── access.php          # Permissions
│       │   └── install.xml         # Schéma BDD
│       ├── lang/
│       │   └── en/
│       │       └── local_githubauth.php
│       ├── callback.php            # Callback OAuth
│       ├── link.php                # Page de liaison de compte
│       ├── settings.php            # Configuration
│       └── version.php
│
└── mod/
    └── githubsubmission/
        ├── classes/
        │   ├── event/
        │   │   └── course_module_viewed.php
        │   └── submit_form.php     # Formulaire de soumission
        ├── db/
        │   ├── access.php
        │   └── install.xml
        ├── lang/
        │   └── en/
        │       └── githubsubmission.php
        ├── grading.php             # Interface de notation
        ├── index.php               # Liste des instances
        ├── lib.php                 # Fonctions principales
        ├── mod_form.php            # Formulaire de configuration
        ├── submit.php              # Page de soumission
        ├── view.php                # Vue principale
        ├── view_submission.php     # Vue d'une soumission
        └── version.php
```

## Tables de base de données

### local_githubauth_tokens
Stocke les tokens OAuth des utilisateurs :
- `id` : ID unique
- `userid` : ID de l'utilisateur Moodle
- `githubusername` : Nom d'utilisateur GitHub
- `accesstoken` : Token d'accès (crypté)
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
- `grade` : Note maximale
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
- `timesubmitted` : Date de soumission

## Sécurité

### Tokens d'accès
- Les tokens sont stockés en base de données
- Accès restreint aux API GitHub selon les permissions OAuth
- Portée minimale : lecture seule des dépôts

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
