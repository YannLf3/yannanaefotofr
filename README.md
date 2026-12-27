# À Travers Nos Yeux

Site photo de Yann et Anaé, couple de photographes amateurs : galerie par catégories, projets (récit + série), blog, page « Nous », contact. Trois langues (français, anglais, espagnol). Un back office (BO) permet à Yann et Anaé de tout modifier sans toucher au code.

- Production prévue : **https://yannanaefoto.fr** (hébergement mutualisé Hostinger, sans SSH ni cron).
- Mise en ligne : voir **[docs/DEPLOIEMENT.md](docs/DEPLOIEMENT.md)**.

---

## Sommaire

1. [Choix techniques](#1-choix-techniques)
2. [Installation locale](#2-installation-locale)
3. [Commandes utiles](#3-commandes-utiles)
4. [Arborescence du projet](#4-arborescence-du-projet)
5. [Comment une page est servie](#5-comment-une-page-est-servie)
6. [Le code PHP en détail (`app/`)](#6-le-code-php-en-détail-app)
7. [Configuration (`config/`)](#7-configuration-config)
8. [Base de données (`database/`)](#8-base-de-données-database)
9. [Front : CSS, JS, 3D (`resources/`)](#9-front--css-js-3d-resources)
10. [Langues et URL](#10-langues-et-url)
11. [Back office](#11-back-office)
12. [Photos : import et traitement](#12-photos--import-et-traitement)
13. [Sécurité](#13-sécurité)
14. [SEO](#14-seo)
15. [Statistiques et tâches quotidiennes](#15-statistiques-et-tâches-quotidiennes)
16. [Logo et favicons](#16-logo-et-favicons)
17. [Tests](#17-tests)
18. [Documentation (`docs/`)](#18-documentation-docs)
19. [Règles du projet](#19-règles-du-projet)

---

## 1. Choix techniques

| Couche | Choix | Pourquoi |
|---|---|---|
| Serveur | **PHP 8.3**, MVC maison, sans framework | Hébergement mutualisé sans SSH : aucune commande à lancer sur le serveur, un zip suffit. Code court et lisible. |
| Base | **MariaDB / MySQL** via PDO | Fournie par Hostinger. Toutes les requêtes sont préparées. |
| Dépendance PHP | `symfony/html-sanitizer` | Nettoyage du texte riche (articles, projets). Seule dépendance en production. |
| Assets | **Vite 7** | Compile CSS et JS en fichiers avec hash (cache d'un an). Pas de Node en production. |
| Animation | **GSAP**, **Lenis** (défilement doux) | Chargés seulement si le visiteur accepte le mouvement (`prefers-reduced-motion`). |
| 3D | **three.js** | Hero de l'accueil : une photo de la Brenta découpée en calques de profondeur. |
| Éditeur du BO | **Editor.js** | Tous les textes longs (articles, projets, textes des pages, intros des catégories), stockés en JSON de blocs. |
| Polices | Cormorant Garamond (titres, SIL OFL, versionnée) et Satoshi (texte, licence ITF, **non versionnée**) | Voir §2 pour Satoshi. |

Pas de cookie sur le site public, pas de service tiers (ni Google Fonts, ni outil d'audience externe, ni CDN), pas d'envoi d'e-mail : les messages du formulaire arrivent dans le BO.

---

## 2. Installation locale

Prérequis (macOS, Homebrew) :

```bash
brew install php@8.3 composer mariadb node exiftool
```

Récupérer les dépendances et la police Satoshi :

```bash
npm install
```

```bash
composer install
```

```bash
bash bin/fetch-fonts.sh
```

> Satoshi est sous licence ITF Free Font License : l'auto-hébergement est permis, la redistribution par un dépôt public ne l'est pas. Le script la télécharge depuis Fontshare dans `resources/fonts/satoshi/`, dossier ignoré par git.

Créer la configuration locale, puis la remplir (base, `APP_KEY`) :

```bash
cp config/.env.example config/.env
```

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Créer une base vide dans MariaDB, puis les tables, le contenu de départ et un compte du BO :

```bash
php bin/migrate.php
```

```bash
php bin/seed.php
```

```bash
php bin/create-user.php
```

Compiler les assets et lancer le serveur :

```bash
npm run build
```

```bash
php -d upload_max_filesize=40M -d post_max_size=48M -d memory_limit=512M -S 127.0.0.1:8000 -t public public/index.php
```

Le site répond sur http://localhost:8000 et le BO sur http://localhost:8000/admin.

**Travail sur le CSS/JS avec rechargement à chaud** : lancer `npm run dev` et mettre `VITE_DEV_SERVER=http://localhost:5173` dans `config/.env`. Remettre la variable à vide pour revenir aux fichiers compilés.

Dans l'application Claude, la configuration `php-dev` de `.claude/launch.json` lance le même serveur PHP.

---

## 3. Commandes utiles

| Commande | Effet |
|---|---|
| `npm run dev` | Serveur Vite (rechargement à chaud), avec `VITE_DEV_SERVER` renseigné |
| `npm run build` | Compile `resources/` vers `public/build/` (+ `manifest.json`) |
| `npm run package` | Fabrique le zip de mise en ligne dans `deploy/` (voir DEPLOIEMENT §4) |
| `composer test` | Tests PHPUnit |
| `composer serve` | Serveur PHP intégré sur le port 8000 (sans les options de taille d'envoi) |
| `php bin/migrate.php` | Applique les migrations en attente |
| `php bin/migrate.php --status` | État des migrations |
| `php bin/migrate.php --export [N]` | SQL à importer dans phpMyAdmin (production), à partir de la migration N |
| `php bin/seed.php [--export]` | Contenu de départ ; ne remplace jamais un texte déjà modifié |
| `php bin/create-user.php [--export]` | Crée un compte du BO (mot de passe saisi masqué) |
| `bash bin/fetch-fonts.sh` | Télécharge Satoshi |

---

## 4. Arborescence du projet

```
Photo/
├── .htaccess              force HTTPS et le domaine nu, renvoie tout vers public/
├── app/                   Code PHP (espace de noms App\, autoload PSR-4)
│   ├── Controllers/
│   │   ├── Front/         Pages publiques
│   │   └── Admin/         Back office
│   ├── Core/              Noyau : routeur, requête/réponse, vues, sécurité, images…
│   ├── Middleware/        Filtres avant contrôleur (session, connexion, CSRF)
│   ├── Models/            Accès aux tables (SQL préparé, sans ORM)
│   ├── Views/             Gabarits PHP (layouts, partials, front, admin)
│   └── helpers.php        Fonctions globales : e(), t(), route(), brand()…
├── bin/                   Scripts en ligne de commande (migrations, seed, comptes, paquet)
├── config/                Configuration versionnée + .env (secrets, jamais commité)
├── database/
│   ├── migrations/        001 à 010, SQL pur, appliquées dans l'ordre
│   └── seeds/content.php  Contenu de départ (textes, catégories, réglages)
├── deploy/                Zips et SQL générés pour la mise en ligne (ignoré par git)
├── docs/                  Cadrage, design system, journal, déploiement, logo
├── public/                SEULE racine web
│   ├── index.php          Contrôleur frontal : toute requête passe par lui
│   ├── .htaccess          réécriture, en-têtes, cache, types MIME
│   ├── build/             Assets compilés par Vite (généré, ignoré par git)
│   ├── 3d/                Images de repli du hero 3D
│   ├── uploads/photos/    Photos importées (générées, ignorées par git)
│   ├── icons/             Icônes 192 et 512 px (manifeste)
│   ├── favicon.ico, favicon.svg, apple-touch-icon.png, site.webmanifest
│   └── logo.svg, logo-clair.svg
├── resources/
│   ├── css/               tokens.css, base.css, components/*.css, front.css, admin.css
│   ├── js/                front.js, admin.js, modules/*.js, admin/*.js
│   ├── fonts/             cormorant/ (versionnée), satoshi/ (téléchargée)
│   ├── lang/              fr.php, en.php, es.php : textes d'interface et segments d'URL
│   └── 3d/                traversee.glb (scène du hero) + pipeline/ (scripts Python/Blender)
├── storage/               Hors du web, ignoré par git
│   ├── logs/              Journal JSON par jour
│   ├── sessions/          Sessions du BO
│   ├── masters/           JPEG maîtres des photos (régénération des tailles)
│   └── tmp/               Fichiers temporaires (purgés chaque jour)
├── tests/                 PHPUnit
├── composer.json, package.json, vite.config.js, phpunit.xml
└── README.md
```

Ce qui n'est **pas** dans git : `config/.env`, `vendor/`, `node_modules/`, `public/build/`, `public/uploads/*`, `storage/*`, `resources/fonts/satoshi/`, `deploy/`.

---

## 5. Comment une page est servie

1. **Apache** (`.htaccess` racine puis `public/.htaccess`) force HTTPS en production, renvoie vers `public/`, sert directement un fichier qui existe (asset, photo, favicon) et envoie tout le reste à `public/index.php`.
2. **`public/index.php`** charge l'autoload Composer et démarre `App\Core\App`.
3. **`App::boot`** lit `config/.env` (`Env`), la configuration (`Config`), installe le gestionnaire d'erreurs (`ErrorHandler` : tout warning devient une exception) et le journal (`Logger`).
4. **`Router`** cherche la route dans `config/routes.php`. Les routes publiques sont préfixées par la langue (`/fr/…`) et leurs segments sont traduits (`/en/gallery`, `/es/galeria`). Une URL non normalisée reçoit une redirection 301 (`RedirectException`).
5. **Middlewares** (BO seulement) : `StartSession` → `RequireAuth` → `VerifyCsrf`.
6. **Contrôleur** : lit la requête (`Request`, immuable), interroge les modèles, renvoie une `Response`. Il n'écrit jamais lui-même d'en-tête ni de sortie.
7. **`View`** rend le gabarit dans son layout (`layouts/front.php`, `admin.php`, `admin-bare.php`, `minimal.php`). `Vite` insère les balises `<link>`/`<script>` d'après `public/build/.vite/manifest.json`.
8. **`App::send`** ajoute les en-têtes de sécurité (CSP avec nonce, etc.) et envoie la réponse. Après l'envoi, `Maintenance` lance au besoin les tâches du jour (§15).

Une erreur attendue (`HttpException` : 404, 405…) affiche la page d'erreur dans la langue du visiteur. Une erreur imprévue est journalisée avec un `request_id`, renvoyé dans l'en-tête `X-Request-Id`, et affiche une page 500 sans détail.

---

## 6. Le code PHP en détail (`app/`)

### `app/Core/` : le noyau

| Fichier | Rôle |
|---|---|
| `App.php` | Démarrage, routage, gestion des erreurs, envoi de la réponse et des en-têtes de sécurité |
| `Router.php` | Routes avec préfixe de langue et segments traduits ; génère aussi les URL (`route()`) |
| `Request.php` / `Response.php` | Requête figée ; réponse renvoyée par les contrôleurs (HTML, redirection, JSON, téléchargement) |
| `View.php` | Moteur de vues en PHP natif (layouts, partials, échappement par `e()`) |
| `Vite.php` | Pont PHP ↔ Vite (serveur de dev ou manifest compilé) |
| `Env.php` / `Config.php` | Lecture de `config/.env` et de `config/config.php` (notation pointée) |
| `Database.php` | Connexion PDO unique, ouverte à la première requête SQL |
| `I18n.php` | Langues, négociation `Accept-Language`, textes d'interface `t()` |
| `Session.php` | Session durcie, démarrée **uniquement** sur le BO |
| `Auth.php` | Connexion au BO, verrouillage après échecs, empreinte de session |
| `Csrf.php` | Jeton CSRF en session, vérifié sur tout POST |
| `RateLimiter.php` | Limite de débit par IP **sans stocker l'IP** (HMAC avec sel quotidien) |
| `Validator.php` | Validation en liste blanche des saisies du BO |
| `RichText.php` | Blocs Editor.js → HTML nettoyé (`symfony/html-sanitizer`) ; convertit aussi l'ancien format texte brut |
| `Slug.php` | « Paysages des Dolomites » → `paysages-des-dolomites` |
| `ImageProcessor.php` | Traitement des photos importées (§12) |
| `Picture.php` | Balise `<picture>` responsive (AVIF/WebP, `srcset`, couleur d'attente, point focal) |
| `Analytics.php` | Mesure d'audience maison, sans cookie (§15) |
| `Maintenance.php` | Tâches quotidiennes déclenchées par la première visite du jour (§15) |
| `Backup.php` | Sauvegardes téléchargeables depuis le BO (base en .sql, photos en .zip) |
| `Logger.php` | Une ligne JSON par événement dans `storage/logs/app-AAAA-MM-JJ.log` |
| `ErrorHandler.php`, `HttpException.php`, `RedirectException.php`, `ImageException.php` | Gestion des erreurs |

### `app/Middleware/`

| Fichier | Rôle |
|---|---|
| `StartSession.php` | Ouvre la session (BO uniquement) |
| `RequireAuth.php` | Sans session valide → page de connexion |
| `VerifyCsrf.php` | Tout POST doit porter le jeton CSRF (et venir de la bonne origine) |

### `app/Models/`

Une classe par table ou thème, SQL écrit à la main et toujours préparé.

| Fichier | Contenu |
|---|---|
| `User.php` | Comptes du BO (Yann, Anaé) |
| `Setting.php` | Réglages clé/valeur : lien Patreon, réseaux sociaux… |
| `Section.php` | Blocs de texte éditables des pages (déclarés dans `config/sections.php`), repli sur le français |
| `Category.php` | Les catégories fixes de la galerie et leur photo de couverture |
| `Photo.php` | Médiathèque (fichiers produits par `ImageProcessor`) |
| `Project.php` | Projets : récit + série de photos ordonnée |
| `Post.php` / `Tag.php` | Blog (visible si publié **et** date passée) et ses tags |
| `Message.php` | Messages du formulaire de contact (lus dans le BO) |
| `Stats.php` | Lecture des statistiques |
| `Ordering.php` | Tri manuel (photos, projets, série d'un projet) |
| `Translation.php` | Outils communs aux tables `*_translations` (une ligne par langue) |

### `app/Controllers/Front/` : site public

| Fichier | Pages |
|---|---|
| `FrontController.php` | Base commune : langue, méta SEO, image de partage par défaut |
| `LocaleRedirectController.php` | `/` → `/fr/`, `/en/` ou `/es/` selon le navigateur |
| `HomeController.php` | Accueil (hero 3D, grille, présentation, galerie, citation) + JSON-LD |
| `PageController.php` | Nous, mentions légales, confidentialité |
| `GalleryController.php` | Galerie et pages catégories |
| `ProjectController.php` | Liste et fiche projet (+ aperçu depuis le BO) |
| `BlogController.php` | Blog, tags, article (+ aperçu depuis le BO) |
| `ContactController.php` | Formulaire (pot de miel, jeton HMAC, limite de débit) |
| `SeoController.php` | `sitemap.xml`, `robots.txt` |
| `BeaconController.php` | Compte les clics « Soutenir sur Patreon » (`sendBeacon`, sans cookie) |

### `app/Controllers/Admin/` : back office

`AuthController` (connexion), `DashboardController` (tableau de bord), `SectionController` (textes des pages), `CategoryController`, `PhotoController` (import, tri, point focal, déplacement), `ProjectController`, `PostController`, `TagController`, `MessageController`, `StatsController`, `SettingsController` (réseaux, Patreon), `BackupController`, `UserController` (comptes), `AccountController` (mon compte, mot de passe). Tous héritent d'`AdminController`.

### `app/Views/`

| Dossier | Contenu |
|---|---|
| `layouts/` | `front.php` (site), `admin.php` (BO avec menu), `admin-bare.php` (connexion), `minimal.php` (pages d'erreur) |
| `partials/` | En-tête, pied de page, menu des langues, logo, favicons (`head-icons.php`), grille photo… |
| `front/` | Une vue par page publique (`home.php`, `gallery/`, `projects/`, `blog/`, `pages/`, `errors/`) |
| `admin/` | Une vue par écran du BO, et `admin/partials/` (icônes, messages flash, champs) |

### `app/helpers.php`

Fonctions disponibles partout : `e()` (échappement HTML), `t()` (texte traduit), `route()` (URL d'une route nommée dans la langue courante), `brand()` (nom et slogans modifiables dans le BO), etc.

---

## 7. Configuration (`config/`)

| Fichier | Contenu | Versionné |
|---|---|---|
| `.env` | Secrets et réglages d'environnement (base, `APP_KEY`, URL) | **Non** |
| `.env.example` | Modèle commenté de `.env` | Oui |
| `config.php` | Langues, base, Vite… (lit `.env`) | Oui |
| `routes.php` | Toutes les routes (public + BO) | Oui |
| `sections.php` | Pages et blocs de texte éditables : champs, limites, champs obligatoires | Oui |
| `settings.php` | Réglages du BO (réseaux sociaux, Patreon) et leur validation | Oui |

Variables de `.env` :

| Variable | Local | Production |
|---|---|---|
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `APP_URL` | `http://localhost:8000` | `https://yannanaefoto.fr` |
| `APP_KEY` | 64 caractères hexadécimaux | **une autre clé**, propre à la production |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | base locale | base Hostinger |
| `VITE_DEV_SERVER` | vide ou `http://localhost:5173` | vide |
| `TRANSLATOR_URL`, `TRANSLATOR_KEY` | facultatif (vide = pas de traduction) | script Google Apps Script |

---

## 8. Base de données (`database/`)

Migrations SQL pures, une par thème, appliquées dans l'ordre par `bin/migrate.php`. Les migrations déjà passées sont notées dans la table `schema_migrations`.

| Migration | Tables |
|---|---|
| `001_users_settings.sql` | `users`, `settings` |
| `002_gallery.sql` | `categories`, `category_translations`, `photos`, `photo_translations` |
| `003_sections.sql` | `sections`, `section_translations` |
| `004_projects.sql` | `projects`, `project_translations`, `project_photos` |
| `005_blog.sql` | `posts`, `post_translations`, `tags`, `tag_translations`, `post_tags` |
| `006_messages.sql` | `messages` |
| `007_stats.sql` | `daily_salts`, `visits`, `events`, `stats_daily` |
| `008_system.sql` | `rate_limits`, `system_state` |
| `009_photo_captions.sql` | lieu et date des photos (colonnes) |
| `010_photo_focal.sql` | point focal des photos (colonnes) |

Principe des traductions : une table principale (données communes) et une table `*_translations` (une ligne par langue). Un contenu non traduit s'affiche en français ; la page met alors son URL canonique sur la version française et n'entre pas dans le sitemap pour cette langue.

Le contenu de départ (`database/seeds/content.php`) est inséré avec `INSERT IGNORE` : rejouer le seed ne remplace jamais un texte modifié dans le BO.

---

## 9. Front : CSS, JS, 3D (`resources/`)

### CSS

- `tokens.css` : couleurs, polices, espacements, durées et courbes d'animation. **Seule source** des valeurs (voir `docs/design-system.md`).
- `base.css` : remise à zéro, typographie, focus, `.visually-hidden`.
- `components/` : `header`, `logo`, `lang-menu`, `footer`, `page`, `sections`, `home`, `gallery`, `content`, `motion`.
- `front.css` et `admin.css` : points d'entrée compilés par Vite.

Aucun attribut `style=""` dans le HTML : la CSP l'interdit.

### JS du site (`resources/js/front.js` + `modules/`)

Tout fonctionne sans JavaScript ; les modules améliorent l'expérience.

| Module | Rôle |
|---|---|
| `site-nav.js` | Menu en ligne s'il tient, sinon replié derrière « Menu » |
| `lang-menu.js` (+ `popover-polyfill.js`) | Menu des langues (API Popover) |
| `hero-3d.js` | Scène three.js du hero ; image fixe tant qu'elle charge ou si WebGL manque |
| `motion.js` | GSAP + Lenis, chargés seulement si le mouvement est accepté |
| `letter-roll.js` | Effet de « roulement » des lettres au survol |
| `cursor.js` | Curseur personnalisé (souris uniquement) |
| `photo-grid.js` | Grille justifiée des photos |
| `gallery-webgl.js` | Effet WebGL des pages catégories |
| `lightbox.js` | Visionneuse plein écran |
| `donate-beacon.js` | Compte les clics Patreon sans retarder la navigation |

### JS du BO (`resources/js/admin.js` + `admin/`)

`csrf.js` (jeton pour les requêtes `fetch`), `dropzone.js` (import par glisser-déposer), `editor.js` (Editor.js), `focal.js` (point focal), `sortable.js` (tri par glisser-déposer natif), `lang-tabs.js` (onglets de langue accessibles), `forms.js`.

### 3D

`resources/3d/traversee.glb` est la scène du hero, importée par Vite. `resources/3d/pipeline/` contient les scripts qui l'ont produite à partir d'une photo (découpe du ciel, profondeur, calques, construction dans Blender) ; la méthode est décrite dans `docs/JOURNAL.md`. Les images de repli sont dans `public/3d/`.

---

## 10. Langues et URL

- Langues : `fr` (par défaut et langue de repli), `en`, `es`, déclarées dans `config/config.php`.
- Textes d'interface et segments d'URL : `resources/lang/{fr,en,es}.php` (clé `routes`).
- Textes éditoriaux : en base, saisis par langue dans le BO (onglets FR / EN / ES).
- `/` redirige selon `Accept-Language`. Chaque page porte ses `hreflang` (dont `x-default`) et son `canonical`.

| Page | FR | EN | ES |
|---|---|---|---|
| Accueil | `/fr/` | `/en/` | `/es/` |
| Nous | `/fr/nous` | `/en/about` | `/es/nosotros` |
| Galerie | `/fr/galerie` | `/en/gallery` | `/es/galeria` |
| Projets | `/fr/projets` | `/en/projects` | `/es/proyectos` |
| Blog / tag | `/fr/blog`, `/fr/blog/tag/…` | `/en/blog`, `/en/blog/tag/…` | `/es/blog`, `/es/blog/etiqueta/…` |
| Contact | `/fr/contact` | `/en/contact` | `/es/contacto` |
| Mentions légales | `/fr/mentions-legales` | `/en/legal-notice` | `/es/aviso-legal` |
| Confidentialité | `/fr/confidentialite` | `/en/privacy` | `/es/privacidad` |

Le BO est en français uniquement, sous `/admin`.

---

## 11. Back office

Adresse : `/admin` (connexion `/admin/connexion`).

| Écran | Ce qu'on y fait |
|---|---|
| Tableau de bord | Messages non lus, traductions manquantes, état technique du site (dernier passage de la maintenance) |
| Textes des pages | Tous les blocs de texte, par page et par langue, avec aperçu ; les textes longs avec Editor.js (intertitres, listes, gras, italique, liens) |
| Catégories | Nom, description, photo de couverture des 6 catégories |
| Photos | Import, description par langue (obligatoire en français pour être visible), lieu, date, point focal, tri |
| Projets | Récit (Editor.js), série de photos ordonnée, publication, aperçu |
| Articles / Tags | Blog, brouillons, date de publication, aperçu |
| Messages | Messages reçus par le formulaire (conservés 12 mois) |
| Statistiques | Pages vues et visiteurs par jour, pages les plus vues, appareils… |
| Réglages | Lien Patreon, Instagram, Facebook, X |
| Sauvegarde | Télécharger la base (.sql) et les photos (.zip) |
| Comptes / Mon compte | Créer un compte, changer de mot de passe |

---

## 12. Photos : import et traitement

À l'import (`App\Core\ImageProcessor`, extension GD) :

1. Type réel vérifié (`finfo` + `getimagesize`) : ni l'extension ni le type annoncé ne sont crus.
2. Orientation EXIF appliquée, puis image **entièrement ré-encodée** : toutes les métadonnées (GPS, appareil) disparaissent et un fichier piégé est neutralisé.
3. Variantes WebP (et AVIF si le serveur sait l'encoder) en 640, 1280 et 2400 px, sans jamais agrandir.
4. Couleur moyenne gardée comme fond d'attente.
5. Un JPEG maître (3200 px max, sans EXIF) est rangé dans `storage/masters/`, hors du web.

Les fichiers publics vont dans `public/uploads/photos/`, dont le `.htaccess` interdit toute exécution de script. Écriture atomique : en cas d'échec, rien n'est laissé.

---

## 13. Sécurité

- **Seul `public/` est exposé.** Le `.htaccess` à la racine du projet renvoie toute requête dans `public/` (et refuse tout si la réécriture est absente).
- **Secrets** uniquement dans `config/.env` (droits 600 en production), jamais dans git.
- **En-têtes** : CSP stricte avec nonce (scripts et styles), HSTS en production, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `X-Frame-Options: DENY`. Pas de `X-Powered-By`.
- **BO** : session durcie (cookie `__Host-` en production, `HttpOnly`, `Secure`, `SameSite=Lax`), mots de passe Argon2id (bcrypt en repli), 5 échecs / 15 min par IP + e-mail (et verrou du compte après 50 échecs), temps de réponse constant (pas d'énumération des comptes), CSRF + vérification de l'origine sur tout POST, `Cache-Control: no-store` et `X-Robots-Tag: noindex`.
- **SQL** : toujours des requêtes préparées.
- **Contenu** : tout affichage passe par `e()` ; le texte riche est nettoyé en liste blanche.
- **Formulaire de contact** : pot de miel, jeton HMAC horodaté, limite de débit sans stockage d'IP.
- **Envois de fichiers** : ré-encodage complet, dossier sans exécution.
- **Erreurs** : jamais de trace à l'écran en production ; détail dans `storage/logs/`.

---

## 14. SEO

- Titre, description et image de partage propres à chaque page et à chaque langue (Open Graph, Twitter).
- `canonical` et `hreflang` (dont `x-default`) sur chaque page.
- `sitemap.xml` (pages publiées et traduites seulement) et `robots.txt` (BO exclu).
- JSON-LD : `WebSite` et `Organization` (logo, comptes sociaux en `sameAs`) sur l'accueil, `ImageGallery` sur la galerie, `CreativeWork` sur les projets, `BlogPosting` sur les articles.
- Images responsives (`<picture>`, AVIF/WebP, `width`/`height`, chargement différé hors écran).

---

## 15. Statistiques et tâches quotidiennes

**Statistiques** (`App\Core\Analytics`) : conformes au RGPD sans bandeau de consentement. Aucun cookie, aucune IP stockée. Un visiteur est reconnu pour la journée par un HMAC (IP + navigateur + sel du jour) ; le sel est détruit le lendemain, ce qui rend tout rapprochement impossible.

**Tâches quotidiennes sans cron** (`App\Core\Maintenance`) : la première visite du jour les lance après l'envoi de la page, une seule fois grâce à un verrou en base (`GET_LOCK`) :

- suppression du sel de la veille ;
- agrégation des statistiques ;
- purge des visites de plus de 13 mois et des messages de plus de 12 mois ;
- purge des fichiers temporaires (dont les sauvegardes de plus de 24 h) et des journaux de plus de 30 jours.

---

## 16. Logo et favicons

- Logo du site : texte réel (`app/Views/partials/logo.php` + `resources/css/components/logo.css`), « À Travers » / ligne de crête terracotta / « Nos Yeux » en italique.
- Fichiers figés dans `public/` : `logo.svg`, `logo-clair.svg`, `favicon.svg`, `favicon.ico`, `apple-touch-icon.png`, `icons/icon-192.png`, `icons/icon-512.png`, `site.webmanifest`.
- Régénération : `docs/brand/build-logo.py` (voir `docs/design-system.md` §3 bis).

---

## 17. Tests

```bash
composer test
```

PHPUnit couvre les parties les plus sensibles (`tests/`) : lecture du `.env`, langues, routeur, nettoyage du texte riche, traitement des images.

---

## 18. Documentation (`docs/`)

| Fichier | Contenu |
|---|---|
| `DEPLOIEMENT.md` | Mise en ligne sur Hostinger : ajout du site, base, paquet, mises à jour, vérifications |
| `design-system.md` | Couleurs, typographie, espacements, mouvement, logo. Source de vérité visuelle |
| `CADRAGE.md` | Décisions de cadrage (questions Q1…), test d'utilisabilité du BO |
| `JOURNAL.md` | Journal de bord daté, entrée la plus récente en haut |
| `INVENTAIRE-TEXTES.md` | Inventaire des textes du site |
| `schema-propose.sql` | Schéma de base proposé au départ (référence) |
| `brand/` | Script et sources du logo et des favicons |

---

## 19. Règles du projet

- **Sources de vérité**, dans l'ordre : `docs/design-system.md`, puis le cadrage, puis les maquettes. Aucune couleur, police ou courbe d'animation hors du design system.
- **Aucun contenu inventé** : un texte manquant est marqué `[À REMPLIR]`.
- **Un commit par sous-étape**, message en français : `type(portée): description` (`feat`, `fix`, `docs`, `content`, `refactor`…).
- **`docs/JOURNAL.md`** est tenu à jour à chaque étape.
- **Jamais de secret dans le dépôt** ; jamais la police Satoshi dans le dépôt public.
- **Pas de cookie sur le site public**, pas de service tiers. Le seul e-mail possible est l'avertissement « nouveau message », sans donnée du visiteur.
