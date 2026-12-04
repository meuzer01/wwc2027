# WWC – World Wide Company

[![Licence : AGPL v3](https://img.shields.io/badge/licence-AGPL--3.0--or--later-blue.svg)](LICENSE)

**Jeu de simulation d'entreprise** pour l'enseignement, joué en classe et en équipes.
Chaque équipe dirige une petite **agence web** : elle répond à des appels d'offres, recrute,
s'équipe, réalise des projets et suit ses comptes (compte de résultat, bilan, trésorerie)
mois après mois. Un **maître du jeu** (l'enseignant) pilote la partie, attribue les projets
et peut revenir en arrière si une équipe s'est trompée.

![Page d'une équipe : bannière 3D de l'agence et indicateurs](docs/captures/joueur-banniere-3d.jpg)

> Version 2027, reprise du projet d'origine [Dannebicque/wwc](https://github.com/Dannebicque/wwc)
> de David Annebicque : correctifs de sécurité, temps réel, retour arrière, aide à la décision,
> bannière 3D.

---

## Sommaire

- [Le jeu](#le-jeu)
- [Captures](#captures)
- [Technologies](#technologies)
- [Structure du dépôt](#structure-du-dépôt)
- [Installation locale](#installation-locale)
- [Documents des offres (PDF) : absents du dépôt](#documents-des-offres-pdf--absents-du-dépôt)
- [Bannière 3D](#bannière-3d)
- [Déploiement](#déploiement)
- [Sécurité](#sécurité)
- [Limites connues](#limites-connues)
- [Crédits et licence](#crédits-et-licence)

---

## Le jeu

### Les rôles

| Rôle | Ce qu'il fait |
|---|---|
| **Maître du jeu** | Publie les appels d'offres, rythme les étapes, attribue les projets, peut revenir à l'étape précédente, gère les équipes et les comptes |
| **Équipe (joueurs)** | Une agence : répond aux offres, chiffre les projets, recrute (CDD, freelances), loue du matériel et des bureaux, affecte ses salariés aux projets |

### Un mois de jeu, en 5 étapes

Chaque mois de jeu se déroule en cinq étapes. Le maître passe à l'étape suivante avec le bouton
**Suivant**, en fixant la **durée** de l'étape (15 minutes par défaut). Les joueurs voient un compte
à rebours et suivent les changements **en temps réel**.

| Étape | Joueurs | Ce qui se passe |
|---|---|---|
| **1A – Appel d'offres** | en pause | Le maître choisit les offres (projets clients) proposées ce mois-ci |
| **1B – Propositions** | actifs | Les équipes répondent : prix, type de projet, jours estimés par métier |
| **2A – Résultats de la consultation** | en pause | Le maître attribue (ou refuse) chaque projet, aidé par un classement des prix et des alertes |
| **2B – Affectation des ressources** | actifs | Les équipes recrutent (CDD, freelances), louent du matériel et des bureaux, affectent leurs salariés aux projets |
| **3 – Résultats du mois** | actifs | Calcul de fin de mois : chiffre d'affaires, charges, pénalités, bilan, trésorerie, médailles |

### Ce que gère une équipe

- **Commercial** : répondre aux offres au bon prix, dans la fourchette du client, sans vendre à perte.
- **Ressources humaines** : trois métiers (chef de projet, intégrateur/infographiste, développeur),
  en CDD (salaire mensuel) ou en freelance (à la journée).
- **Moyens** : un ordinateur par salarié, des bureaux assez grands pour l'effectif (sinon pénalités).
- **Production** : affecter des jours de travail aux projets pour les livrer avant l'échéance
  (sinon des freelances sont imposés, avec pénalité).
- **Gestion** : compte de résultat, bilan, trésorerie et graphiques mis à jour chaque mois ;
  médailles pour les meilleures équipes (chiffre d'affaires, effectif, résultat, projets).

### Outils du maître

- **Retour à l'étape précédente** : chaque changement d'étape enregistre un instantané complet de la
  partie (2 mois conservés). Un clic restaure les saisies et les chiffres d'avant, pour toutes les
  équipes, et leurs pages se rechargent automatiquement.
- **Aide à la décision (étape 2A)** : propositions classées par prix (moins-disant en vert foncé,
  deuxième en vert clair) ; alertes si le prix est hors de la fourchette du client, très au-dessus,
  ou sous le **coût de production** réel (vente à perte) ; type de projet erroné ; jours estimés
  comparés aux jours nécessaires.
- **Historique des offres (étape 1A)** : mois où chaque offre a déjà été proposée, et à quelles
  équipes elle a été attribuée (au survol).
- **Back-office** (EasyAdmin) : offres, types de projet, équipes, utilisateurs. Les **mots de passe
  des joueurs** sont consultables et peuvent être générés en lot, avec ou sans envoi par mail
  (choix pédagogique pour simplifier la logistique, voir [Sécurité](#sécurité)).
- **Bannière 3D** des joueurs activable ou désactivable en direct.

---

## Captures

**Étape 2A – aide à la décision du maître** : classement des prix, fourchette, coût de production.

![Étape 2A : décision du maître](docs/captures/maitre-phase-2a.jpg)

**Étape 1A – choix des offres** : durée de l'étape suivante, retour arrière, bannière 3D,
historique des offres déjà proposées.

![Étape 1A : appel d'offres](docs/captures/maitre-phase-1a.jpg)

---

## Technologies

| Domaine | Technologies |
|---|---|
| Application web | **PHP 8.2 / 8.3** (pas 8.4 : incompatible avec Symfony 6.0), **Symfony 6.0**, Doctrine ORM 2.16, Twig |
| Base de données | **MariaDB** 10.5+ ou MySQL 5.7+ ; migrations Doctrine (dossier `migrations/`) |
| Administration | EasyAdmin 4 |
| Interface | Webpack Encore, Bootstrap 4, jQuery, Chart.js, Moment.js, FOSJsRouting |
| Temps réel | **Node.js 20+**, **socket.io 4** (`server.js`), connexions authentifiées par jeton signé (HMAC) |
| Bannière 3D | **Unity 6** (6000.3 LTS) compilé en **WebGL** – sources dans un dépôt séparé |
| Serveur (production) | Apache 2.4 + PHP-FPM 8.2, proxy WebSocket, Let's Encrypt |

---

## Structure du dépôt

```
wwc2027/
├── assets/                 # Sources front (compilées par Webpack Encore dans public/build/)
│   ├── js/joueur.js        #   page des équipes : formulaires, temps réel, compte à rebours, bannière
│   ├── js/maitre.js        #   page du maître : étapes, durée, retour arrière, décisions, bannière
│   ├── js/socket.js        #   connexion au serveur temps réel (jeton signé)
│   └── css/                #   styles (Bootstrap 4, thème)
├── config/                 # Configuration Symfony (sécurité, services, Doctrine…)
├── docs/captures/          # Captures d'écran de ce README
├── migrations/             # Migrations Doctrine (historique, mots de passe joueurs, bannière)
├── public/
│   ├── index.php           # Point d'entrée Symfony
│   ├── banniere/           # Bannière 3D compilée (WebGL) + données de démonstration (demo/)
│   └── documents/          # PDF des offres – ABSENT DU DÉPÔT (voir plus bas)
├── src/
│   ├── Controller/         # Maître, joueur, API (lecture et saisies), administration (admin/)
│   ├── Entity/             # Modèle : Game, Equipe, Offre, Proposition, Role, Sauvegarde…
│   ├── Repository/         # Requêtes Doctrine
│   ├── MesClasses/MyEquipe.php        # Moteur de calcul de fin de mois (comptes d'une équipe)
│   ├── Service/GestionPhases.php      # Enchaînement des étapes (calculs faits une seule fois)
│   ├── Service/HistoriquePartie.php   # Instantanés et retour arrière (2 mois)
│   ├── Service/AnalysePropositions.php # Aide à la décision de l'étape 2A
│   ├── Service/MotsDePasseJoueurs.php  # Mots de passe joueurs chiffrés, consultables par le maître
│   ├── Security/LoginAuthenticator.php
│   └── Twig/               # Extensions Twig (format monétaire, configuration du temps réel)
├── templates/              # Vues Twig (maitre/, joueur/, api/, admin/…)
├── server.js               # Serveur temps réel socket.io
├── wwc.sql                 # Base de départ (partie, offres, équipes, comptes de démonstration)
├── .env                    # Valeurs par défaut, SANS secret (les vrais vont dans .env.local)
└── .claude/                # Lancement local (serveur PHP intégré + routeur, serveur temps réel)
```

---

## Installation locale

### Prérequis

- PHP **8.2 ou 8.3** avec les extensions `pdo_mysql`, `intl`, `mbstring`, `xml`, `sodium`
- Composer 2
- Node.js 20+ (et Yarn 1, ou `npx yarn@1`)
- MariaDB ou MySQL (par exemple via Docker)

### Étapes

```bash
git clone https://github.com/meuzer01/wwc2027.git
cd wwc2027

# Dépendances
composer install
npx yarn@1 install --frozen-lockfile
npx yarn@1 encore dev            # ou : encore production
```

Créez un fichier **`.env.local`** (jamais versionné) :

```dotenv
APP_ENV=dev
APP_SECRET=<32 caractères hexadécimaux aléatoires>
DATABASE_URL="mysql://wwc:motdepasse@127.0.0.1:3306/wwc?serverVersion=mariadb-10.11.0&charset=utf8mb4"
MAILER_DSN=null://null

# Temps réel (même secret pour Symfony et server.js)
SOCKET_SECRET=<64 caractères hexadécimaux aléatoires>
SOCKET_URL=http://localhost:8081
SOCKET_ALLOWED_ORIGINS=http://localhost:8010
SOCKET_PORT=8081
```

Générer un secret : `php -r "echo bin2hex(random_bytes(32));"`.

Base de données :

```bash
mysql -u wwc -p wwc < wwc.sql                    # données de départ
php bin/console doctrine:migrations:migrate      # tables et colonnes ajoutées depuis
```

Lancement (deux terminaux) :

```bash
php -S 127.0.0.1:8010 -t public .claude/router.php   # ou : symfony serve
```

```bash
node server.js                                       # serveur temps réel
```

Puis ouvrir http://localhost:8010.

### Comptes de démonstration

Le fichier `wwc.sql` contient un maître (`maitre`) et des joueurs (`joueur`, `licence01` à
`licence08`). **Tous ont le mot de passe `wwc-demo`**, à changer dès l'installation : le maître
peut régénérer les mots de passe des joueurs depuis le back-office (Utilisateurs → Initialiser).
`licence07` et `licence08` n'ont pas d'équipe : créez-en une dans le back-office (Équipes).

---

## Documents des offres (PDF) : absents du dépôt

Chaque offre renvoie vers un document (cahier des charges, et pour certaines un fichier audio ou
vidéo) attendu dans **`public/documents/`**. **Ces fichiers ne sont pas dans le dépôt** : ils
appartiennent au contenu pédagogique, pas au code.

- Déposez-les dans `public/documents/` sous les noms indiqués dans le champ « fichier » de chaque
  offre (visible dans le back-office). Sans eux, les liens des offres mènent à une erreur 404.
- La documentation générale du menu joueur est attendue sous `public/documents/presentationgenerale.pdf`.
- Lors d'une mise à jour par synchronisation (`rsync --delete`), **excluez ce dossier**, sinon les
  documents sont effacés.

---

## Bannière 3D

Les équipes voient leur agence en 3D en haut de leur page : un personnage par salarié, un décor
qui évolue avec l'effectif, une lumière verte ou rouge selon la trésorerie.

- **Commandes** : glisser pour tourner, clic droit (ou Maj + glisser) pour se déplacer, molette
  pour zoomer, double-clic pour recentrer ; sur écran tactile, un doigt pour tourner et deux doigts
  pour zoomer et se déplacer.
- **Accordéon** repliable ; repliée ou désactivée par le maître, la bannière est déchargée et ne
  consomme rien.
- **Test hors du jeu** : `/banniere/index.html?demo` (agence fictive, données dans `public/banniere/demo/`).
- **Données** : la bannière lit `/api/game` et `/aide-memoire.json` avec la session du joueur, et se
  met à jour à chaque changement d'étape.

Le dossier `public/banniere/` ne contient que la **version compilée** (WebGL, Gzip, environ 16 Mo).
Les **sources Unity** sont dans le dépôt séparé **`meuzer01/wwc3d`**, branche **`unity6-webgl`**
(Unity 6000.3). Pour la recompiler :

```bash
# dans le projet Unity wwc3d
unity build . --target WebGL --execute-method ConstruireWebGL.Construire
# (ou menu « WWC → Construire la bannière WebGL » dans l'éditeur)
# puis copier Build/WebGL/banniere/ dans public/banniere/ (en gardant demo/)
```

---

## Déploiement

Résumé de la mise en production (Apache sur Debian) :

1. Code dans `/var/www/wwc` ; `.env.local` de production (`APP_ENV=prod`, secrets propres au serveur).
2. `composer install --no-dev --optimize-autoloader`, assets compilés avec `encore production`.
3. `php bin/console doctrine:migrations:migrate` à chaque mise à jour.
4. Hôte virtuel Apache : `DocumentRoot` sur `public/`, `FallbackResource /index.php`, PHP via
   **PHP-FPM 8.2**, `/socket.io/` relayé vers `server.js` (module `proxy_wstunnel`), HTTPS Let's Encrypt.
5. `server.js` lancé en service (systemd, ou pm2) ; `SOCKET_URL` = l'adresse publique du site.
6. Bannière : envoyer `Content-Encoding: gzip` pour `public/banniere/Build/*.unityweb`
   (le navigateur décompresse alors lui-même, plus vite).
7. Dossier `var/` inscriptible par l'utilisateur de PHP-FPM ; `public/documents/` à déposer à part.

---

## Sécurité

- Espace maître, administration et API protégés par rôle (`ROLE_MAITRE`, `ROLE_JOUEUR`), actions
  sensibles en POST avec jeton anti-CSRF, saisies validées, journal de calcul échappé (XSS).
- Temps réel : chaque connexion présente un jeton signé (rôle, partie, équipe) ; seul le maître peut
  changer d'étape, et une équipe ne peut pas écrire au nom d'une autre.
- Aucun secret dans le dépôt : `.env` ne contient que des valeurs par défaut ; les secrets vont dans
  `.env.local` (ignoré par Git).
- **Mots de passe des joueurs consultables par le maître** (choix pédagogique) : ils sont stockés
  **chiffrés** (libsodium, clé dérivée d'`APP_SECRET`), jamais en clair, et jamais pour un compte
  maître. Changer `APP_SECRET` les rend illisibles : il suffit alors de réinitialiser les joueurs.

---

## Limites connues

- Une seule partie à la fois (partie n° 1).
- Envoi de mails désactivé par défaut (`MAILER_DSN=null://null`).
- Symfony 6.0 n'est plus maintenu : une montée de version (Symfony 6.4 / 7.4 LTS) est à prévoir.
- Interface pensée pour ordinateur ; la page joueur n'est pas encore adaptée aux mobiles.

---

## Crédits et licence

### Crédits

- Projet d'origine : **WWC** de David Annebicque ([Dannebicque/wwc](https://github.com/Dannebicque/wwc)).
- Version 2027 : reprise, correctifs et nouvelles fonctionnalités décrites dans ce README.
- Bannière 3D : projet Unity **wwc3d**.

### Licence

WWC est un **logiciel libre**, distribué sous la licence
**[GNU Affero General Public License v3.0 ou ultérieure](LICENSE)** (AGPL-3.0-or-later).

En résumé (seul le [texte de la licence](LICENSE) fait foi) :

- vous pouvez **utiliser** le jeu, y compris en classe ou dans un autre établissement ;
- vous pouvez **étudier** et **modifier** le code ;
- vous pouvez **redistribuer** le jeu, modifié ou non, sous la même licence ;
- si vous **mettez en ligne une version modifiée** (par exemple sur le serveur de votre
  établissement), vous devez en **publier le code source** pour ses utilisateurs : c'est ce qui
  distingue l'AGPL de la GPL et garantit que les améliorations restent partagées ;
- le logiciel est fourni **sans aucune garantie**.

### Éléments sous une autre licence

La licence AGPL ne s'applique pas aux éléments de tiers suivants, qui restent soumis à leur propre
licence :

| Élément | Emplacement | Licence |
|---|---|---|
| Modèles 3D *POLYGON Office* (Synty Studios), inclus sous forme compilée | `public/banniere/Build/` | Licence commerciale Synty Studios : ils ne peuvent pas être extraits ni réutilisés hors de ce jeu |
| Polices d'icônes Font Awesome, Material Design Iconic Font, Glyphicons | `assets/fonts/` | SIL OFL 1.1 et MIT (voir `assets/fonts/LICENSE.txt`) |
| Dépendances PHP et JavaScript | installées par Composer et Yarn | Licences respectives de chaque paquet |

Les documents des offres (`public/documents/`) ne font pas partie du dépôt.
