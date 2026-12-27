# Cadrage — phase 0

> **Statut : proposition à valider par Yann.** Les points marqués **[Qn]** dépendent d'une question ouverte (§10).
> Rien n'est codé : ce document fixe l'arborescence, le modèle de données, les routes et le plan.
> Fichiers liés : [`schema-propose.sql`](schema-propose.sql) · [`INVENTAIRE-TEXTES.md`](INVENTAIRE-TEXTES.md) · [`JOURNAL.md`](JOURNAL.md)

---

## 1. Sources lues

| Fichier | Identification | Contenu |
|---|---|---|
| `design-system.md` (v1, 09/12/2026) | source de vérité visuelle | couleurs, typo, espacements, motion, 3 effets signature, a11y |
| `maquettes/V4.png` (1976 × 5759) | **V4** : menu des langues fermé « FR ▾ », variante taupe | ordre des sections, mise en page, textes |
| `maquettes/menu-lang.png` (1976 × 5794) | **menu-lang** : menu ouvert FR / ES / EN / IT + « X », variante bleu acier | forme du menu des langues |

Les deux maquettes ont la même structure et les mêmes textes. Seuls changent la palette (taupe contre bleu acier) et l'état du menu. Le prompt parle de `V4.png` et `menu-lang.png` : les fichiers ne portent pas ces noms **[Q1]**.

---

## 2. Pour qui on construit (jobs to be done)

**Visiteurs**
- *Proches et curieux* : « Je veux voir vos plus belles photos tout de suite, par thème, sans attendre. » → galerie en bandes dès l'accueil, pages catégories rapides.
- *Amateurs de photo et de montagne* : « Je veux savoir où et comment la photo a été prise. » → projets (récit + série) et blog.
- *Soutiens potentiels* : « Je veux comprendre ce que mon soutien change avant de cliquer. » → bloc dons clair, un seul bouton, lien externe annoncé.
- *Contacts* (collaboration, reportage) : « Je veux vous écrire sans créer de compte. » → formulaire simple qui fonctionne sans JavaScript.

**Administrateurs**
- *Yann* (technique) et *Anaé* (non technique) : « Au retour d'une sortie, je veux publier 20 photos dans la bonne catégorie en quelques minutes, sans penser aux formats ni au GPS caché dans les fichiers. » ; « Je veux voir ce qui manque en anglais et en espagnol. » ; « Je veux savoir si le site est visité et si le bouton Patreon est cliqué. »

**Validation prévue** (fin de phase 2) : test d'utilisabilité du BO avec Anaé, 5 tâches chronométrées sans aide :
1. importer 3 photos dans « Montagne » et les remettre dans l'ordre ;
2. modifier la citation en FR puis en EN ;
3. traduire en ES le résumé d'un projet ;
4. lire puis archiver un message ;
5. changer le lien Patreon.
Critère : chaque tâche réussie sans aide en moins de 3 minutes. Chaque blocage devient une correction avant la phase 3.

---

## 3. Conception back-end (méthode en 6 étapes)

**Type de composant** : application web rendue côté serveur (endpoints HTTP qui renvoient du HTML), un back office, une tâche planifiée quotidienne (stats, relances d'e-mail) et des scripts CLI (migrations, création de compte). Pas de file d'attente : sur un mutualisé, tout traitement est synchrone et borné en temps et en mémoire.

### 3.1 Données : invariants et cycle de vie
- **Le FR est la langue de repli** : tout contenu publié a une traduction FR complète. Le BO refuse la publication sinon.
- **Un slug est unique par langue et par type** de contenu (contraintes `UNIQUE (lang, slug)`).
- **Une photo n'existe en base que si toutes ses variantes existent sur le disque** : fichiers écrits d'abord (dossier temporaire puis `rename`), ligne SQL ensuite.
- **Aucune métadonnée EXIF n'est stockée ni servie** : chaque image est entièrement ré-encodée, jamais copiée.
- **Une langue vaut toujours une entrée de `config('langs')`** : vérifié en PHP. La base ne contrôle que le format.
- **Un seul sel de statistiques par jour**, supprimé le lendemain.
- Cycles de vie :
  - article : brouillon → publié (date future = programmé) → brouillon ;
  - message : non lu → lu → purgé après la durée de conservation ;
  - photo : importée → visible ou masquée → supprimée (fichiers effacés avec la ligne).

### 3.2 Modes de panne et réponse prévue
| Scénario | Réponse |
|---|---|
| Fichier trop lourd (`upload_max_filesize`, `post_max_size`) | envoi fichier par fichier en JS ; limites lues avec `ini_get` et affichées dans le BO ; message clair |
| Image géante qui ferait exploser la mémoire de GD | dimensions lues avec `getimagesize` **avant** décodage ; refus au-delà d'un plafond en mégapixels (réglé en phase 2) |
| Fichier non-image, ou image piégée (polyglotte) | `finfo` (type MIME réel) + `getimagesize` + ré-encodage complet |
| Disque plein, échec au milieu du traitement | écriture en dossier temporaire, nettoyage, aucune ligne en base, message d'erreur |
| Même photo importée deux fois | `source_sha256` unique → « déjà importée » |
| Message de contact | enregistré en base, compteur « non lus » sur le tableau de bord. Avertissement e-mail facultatif, sans données personnelles (Q8, revu le 27/12/2026) |
| Spam sur le formulaire | honeypot + délai minimal de saisie + limite de débit par IP hachée ; même réponse visible que pour un vrai envoi |
| Force brute sur la connexion | 5 échecs / 15 min par IP + e-mail (hachés), limite par IP, verrou de 15 min après 50 échecs ; message d'erreur générique |
| Cron jamais exécuté | « pseudo-cron » lancé au premier passage dans le BO du jour ; le tableau de bord affiche la date du dernier passage |
| Deux admins modifient le même contenu | verrou optimiste (`version`) → « modifié entre-temps », jamais d'écrasement silencieux |
| Traduction manquante | repli FR + `noindex` + page absente du sitemap et des `hreflang` pour cette langue |
| Base indisponible | page 503 sobre, erreur journalisée |

### 3.3 Autorisations
- **Visiteur anonyme** : lecture du contenu publié, envoi du formulaire de contact, signal « clic Patreon ».
- **Administrateur** (Yann, Anaé) : mêmes droits pour les deux, pas de rôles. Ajouter des rôles maintenant serait de la complexité sans besoin réel.
- **Points de contrôle** :
  - un middleware `auth` protège tout le groupe `/admin` (sauf la page de connexion) ;
  - un middleware `csrf` vérifie **tout** POST, formulaire de contact compris ;
  - les filtres « publié / visible » sont écrits dans les modèles, jamais dans les vues ;
  - chaque contrôleur liste explicitement les champs qu'il accepte (pas d'affectation de masse).

### 3.4 Idempotence et concurrence
- **Formulaires** : schéma PRG (POST → redirection → GET). Recharger la page ne renvoie pas le formulaire.
- **Contact** : même e-mail + même texte en moins de 10 min → ignoré en silence.
- **Upload** : empreinte du fichier unique.
- **Tri par glisser-déposer** : on envoie l'ordre complet (liste d'ID). Rejouer la requête donne le même résultat.
- **Agrégation des stats** : `DELETE` du jour puis `INSERT … SELECT` dans une transaction. On peut la relancer sans risque.
- **Sel du jour** : `INSERT IGNORE`. Deux visites à minuit pile ne créent qu'un seul sel.
- **Visites** : insertion seule, jamais d'`UPDATE` concurrent sur un compteur.

### 3.5 Observabilité
- **Journal applicatif** : `storage/logs/app-AAAA-MM-JJ.log`, une ligne JSON par événement (niveau, message, `request_id`, route, durée). Jamais de mot de passe, de jeton ni d'e-mail en clair.
- **Erreurs** : un gestionnaire global affiche une page 500 générique et journalise le détail. `display_errors=0` en production.
- **Santé** (tableau de bord du BO) : version de PHP, GD/AVIF, dossiers inscriptibles, dernier passage du cron, notifications e-mail en attente.
- **Pas de métriques RED** : le trafic est faible, les stats maison suffisent.

---

## 4. Arborescence

```
.
├── app/
│   ├── Controllers/
│   │   ├── Front/        HomeController, AboutController, GalleryController, ProjectController,
│   │   │                 BlogController, ContactController, LegalController, SitemapController,
│   │   │                 LocaleRedirectController, BeaconController (clic Patreon)
│   │   └── Admin/        AuthController, DashboardController, SectionController, CategoryController,
│   │                     PhotoController, ProjectController, PostController, TagController,
│   │                     MessageController, SettingController, StatsController, AccountController
│   ├── Models/           User, Setting, Section, Category, Photo, Project, Post, Tag, Message,
│   │                     Visit, Stats, RateLimit
│   ├── Views/
│   │   ├── layouts/      front.php, admin.php
│   │   ├── front/        home.php, about.php, gallery/{index,category}.php, project/{index,show}.php,
│   │   │                 blog/{index,show}.php, contact.php, legal.php, privacy.php, errors/{404,500,503}.php
│   │   ├── admin/        une vue par écran du BO
│   │   └── partials/     header, footer, lang-menu, picture (srcset), quote, donate, project-card, flash
│   └── Core/             Router, Database, View, Auth, Csrf, I18n, Validator, ImageProcessor
│                         + Request, Response, Session, RateLimiter, Mailer, Analytics, RichText, Vite, Logger
├── bin/                  migrate.php, seed.php, create-user.php, cron-daily.php
├── config/               config.php (lit .env), sections.php, settings.php, .env.example  (.env jamais commité)
├── database/
│   ├── migrations/       001_….sql, 002_….sql (découpage de schema-propose.sql)
│   └── seeds/            textes FR des maquettes (lus par bin/seed.php)
├── public/               ← document root du sous-domaine
│   ├── index.php         front controller (seul point d'entrée PHP)
│   ├── .htaccess         réécriture, HTTPS forcé, en-têtes de sécurité, cache
│   ├── build/            sortie de Vite (non versionnée, déployée)
│   ├── uploads/photos/   variantes WebP/AVIF ; .htaccess interdisant toute exécution PHP
│   └── robots.txt, favicon
├── resources/
│   ├── js/               front.js, admin.js, modules/ (lang-menu, lightbox, beacon, hero-3d, gallery-webgl…)
│   ├── css/              tokens.css (design system), base.css, components/, admin.css
│   ├── fonts/            Cormorant Garamond + Satoshi en woff2
│   ├── lang/             fr.php, en.php, es.php : textes d'interface (nav, boutons, erreurs, segments d'URL)
│   └── 3d/               traversee.glb (+ pipeline/), images de repli dans public/3d/
├── storage/              hors document root : logs/, sessions/, tmp/, masters/ (masters ré-encodés sans EXIF)
├── tests/                tests unitaires des pièces critiques (PHPUnit en dépendance de dev seulement)
├── docs/                 design-system.md, maquettes/, CADRAGE.md, INVENTAIRE-TEXTES.md, JOURNAL.md, DEPLOIEMENT.md
├── composer.json         autoload PSR-4 « App\\ » + petites dépendances justifiées
├── package.json, vite.config.js
└── .gitignore, .editorconfig
```

**Pourquoi ces choix**
- **Document root sur `public/`.** Le code, la config, les logs et les masters ne sont jamais accessibles par URL, même si un `.htaccess` saute. Un seul fichier PHP est exposé : `public/index.php`.
- **Ajouts au Core** (`Request`, `Response`, `Session`, `RateLimiter`, `Mailer`, `Analytics`, `RichText`, `Vite`, `Logger`). Ce sont de petites classes à responsabilité unique, plutôt que de tout loger dans `Router` ou `View`. Ils s'ajoutent à la liste du prompt sans la contredire : je le signale (écart E10).
- **`resources/lang/` contre la base.** Les libellés d'interface (« Accueil », « Envoyer », messages d'erreur, segments d'URL) sont de la **forme** : ils vivent dans le code. Les textes éditoriaux sont du **fond** : ils vivent en base et s'éditent dans le BO.
- **`storage/masters/`.** On garde un master ré-encodé (sans EXIF, sRGB) pour pouvoir régénérer d'autres tailles plus tard sans redemander les originaux. Les fichiers d'origine (avec GPS) ne sont jamais conservés.
- **Vite + PHP.** En développement, la vue charge les modules depuis le serveur Vite (rechargement à chaud). En production, un helper lit `public/build/.vite/manifest.json` pour écrire les bonnes balises `<script>` et `<link>` avec hash. three.js n'est importé qu'en `import()` dynamique : il reste dans un chunk séparé, chargé seulement par l'accueil et les pages catégories.
- **Langues** : une seule constante `config('langs')`, par exemple `['fr' => […], 'en' => […], 'es' => […]`. Le routeur génère les routes de chaque langue en bouclant sur cette constante. Les seeds et le BO lisent la même constante. Aucune autre liste de langues n'existe dans le code.

---

## 5. Modèle de données

SQL complet et commenté : [`schema-propose.sql`](schema-propose.sql).

```mermaid
erDiagram
  users ||--o{ photos : "importe"
  users ||--o{ posts : "écrit"
  categories ||--o{ category_translations : "traduit"
  categories ||--o{ photos : "contient"
  categories |o--o| photos : "image de bande"
  photos ||--o{ photo_translations : "alt + légende"
  sections ||--o{ section_translations : "contenu JSON par langue"
  sections |o--o| photos : "image du bloc"
  projects ||--o{ project_translations : "traduit"
  projects ||--o{ project_photos : "série ordonnée"
  photos ||--o{ project_photos : ""
  posts ||--o{ post_translations : "traduit"
  posts ||--o{ post_tags : ""
  tags ||--o{ post_tags : ""
  tags ||--o{ tag_translations : "traduit"
  daily_salts ||..o{ visits : "hash du jour"
  visits }o..|| stats_daily : "agrégées"
  events }o..|| stats_daily : "agrégés"
```

**Choix structurants**
1. **Une table `*_translations` par contenu, une ligne par langue.** Ajouter une langue ne demande aucune migration. « Traduction manquante » se détecte par une simple jointure : pas de ligne, ou champ vide. Le repli FR se fait champ par champ.
2. **Sections : contenu en JSON, champs déclarés dans `config/sections.php`.** Chaque bloc a des champs différents : la citation a texte + auteur, le bloc dons a titre + paragraphe + 3 avantages + bouton. Une colonne par champ possible ferait une table pleine de NULL. Le code déclare les champs (la forme), la base stocke les valeurs (le fond), et le BO génère ses formulaires à partir de la déclaration.
3. **Mise en valeur d'un mot dans un titre** (« Couple *photographe* amateur. ») : un balisage minimal `*mot*`. Le texte est d'abord échappé, puis seul `*…*` devient `<em>…</em>`. Aucun HTML libre n'est stocké.
4. **6 catégories fixes.** La galerie en bandes est dessinée pour 6. Le BO édite noms, slugs, chapô et image, mais ne crée ni ne supprime de catégorie. La couleur de l'onglet vient du code, choisie parmi les tokens du design system.
5. **Statuts en `VARCHAR` + `CHECK`** plutôt qu'en `ENUM` : même sécurité, migrations plus simples, compatible MySQL et MariaDB.
6. **Comptes BO** créés par `php bin/create-user.php`, jamais par un seed : aucun mot de passe ni hash dans le dépôt.

---

## 6. Routes

### 6.1 Segments d'URL traduits (proposition **[Q12]**)
| Clé | fr | en | es |
|---|---|---|---|
| about | `nous` | `about` | `nosotros` |
| gallery | `galerie` | `gallery` | `galeria` |
| projects | `projets` | `projects` | `proyectos` |
| blog | `blog` | `blog` | `blog` |
| tag | `tag` | `tag` | `etiqueta` |
| contact | `contact` | `contact` | `contacto` |
| legal | `mentions-legales` | `legal-notice` | `aviso-legal` |
| privacy | `confidentialite` | `privacy` | `privacidad` |

Les slugs de contenu (catégories, projets, articles, tags) viennent des tables de traduction. S'il manque une traduction, l'URL de la langue reprend le slug FR.

### 6.2 Site public
| Méthode | Chemin | Action |
|---|---|---|
| GET | `/` | redirection **302** vers `/{lang}/` selon `Accept-Language` (FR par défaut), `Vary: Accept-Language` |
| GET | `/{lang}/` | accueil |
| GET | `/{lang}/{about}` | page Nous |
| GET | `/{lang}/{gallery}` | index de la galerie (6 catégories) |
| GET | `/{lang}/{gallery}/{slug-catégorie}` | page catégorie (grille HTML + galerie WebGL + lightbox) |
| GET | `/{lang}/{projects}` | index des projets **[Q4]** |
| GET | `/{lang}/{projects}/{slug}` | projet : récit + série |
| GET | `/{lang}/{blog}` | liste des articles, `?page=n` |
| GET | `/{lang}/{blog}/{tag}/{slug-tag}` | articles d'un tag |
| GET | `/{lang}/{blog}/{slug}` | article |
| GET | `/{lang}/{contact}` | formulaire |
| POST | `/{lang}/{contact}` | envoi (CSRF, honeypot, limite de débit) → redirection vers le GET avec message |
| GET | `/{lang}/{legal}` | mentions légales |
| GET | `/{lang}/{privacy}` | politique de confidentialité |
| POST | `/api/beacon/donate` | `navigator.sendBeacon` au clic Patreon → 204 (DNT respecté, aucun cookie) |
| GET | `/sitemap.xml` | sitemap dynamique avec alternates `hreflang` |
| GET | `/robots.txt` | fichier statique |
| * | autre | 404 localisée (langue déduite du préfixe) |

Mesure des visites : enregistrée **côté serveur** au rendu de chaque page HTML publique. Ça marche sans JS et sans cookie. Sont ignorés : les bots (User-Agent), `DNT: 1`, les préchargements (`Sec-Purpose: prefetch`) et les sessions admin.

Clic Patreon : le lien pointe **directement** sur `settings.donation_url` (destination réelle visible au survol, `target="_blank" rel="noopener"`). Le comptage passe par `sendBeacon`. Compromis assumé : un clic sans JavaScript n'est pas compté.

### 6.3 Back office (en français, sans préfixe de langue)
| Méthode | Chemin | Action |
|---|---|---|
| GET, POST | `/admin/connexion` | formulaire et vérification |
| POST | `/admin/deconnexion` | fin de session |
| GET | `/admin` | tableau de bord : stats, derniers messages, traductions manquantes, santé |
| GET | `/admin/sections` | liste des blocs par page |
| GET, POST | `/admin/sections/{code}` | édition, un onglet par langue, aperçu |
| GET | `/admin/categories` | les 6 catégories |
| GET, POST | `/admin/categories/{id}` | textes et image de bande |
| GET | `/admin/photos` | médiathèque, filtre par catégorie |
| POST | `/admin/photos/import` | upload (un fichier par requête en JS, multiple sans JS) |
| POST | `/admin/photos/ordre` | nouvel ordre complet (liste d'ID) |
| GET, POST | `/admin/photos/{id}` | alt, légende, catégorie, visibilité |
| POST | `/admin/photos/{id}/supprimer` | suppression, avec avertissement si la photo est utilisée |
| GET | `/admin/projets` | liste |
| GET, POST | `/admin/projets/nouveau` | création |
| GET, POST | `/admin/projets/{id}` | édition (onglets par langue, série photo ordonnée) |
| POST | `/admin/projets/{id}/supprimer` | suppression |
| GET | `/admin/articles` | liste |
| GET, POST | `/admin/articles/nouveau` | création |
| GET, POST | `/admin/articles/{id}` | édition, publication, programmation |
| POST | `/admin/articles/{id}/supprimer` | suppression |
| GET, POST | `/admin/tags`, `/admin/tags/{id}` | gestion des tags |
| GET | `/admin/messages` | boîte de réception |
| GET | `/admin/messages/{id}` | lecture (marque comme lu) |
| POST | `/admin/messages/{id}/non-lu` | repasse en non lu |
| POST | `/admin/messages/{id}/supprimer` | suppression |
| GET, POST | `/admin/reglages` | lien de dons, réseaux sociaux, e-mail de contact |
| GET | `/admin/statistiques` | graphiques SVG |
| GET, POST | `/admin/compte` | changement de mot de passe |

Toutes les écritures passent par **POST + jeton CSRF**. Pas de `PUT`/`DELETE` : les formulaires HTML doivent marcher sans JS.

---

## 7. Inventaire des textes

Transcription complète et répartition base / fichiers de langue : [`INVENTAIRE-TEXTES.md`](INVENTAIRE-TEXTES.md).

---

## 8. Sécurité : socle transversal (détaillé en phase 1-2)
- **Sessions** : cookie HttpOnly, Secure, SameSite=Lax. ID régénéré à la connexion. Expiration après 2 h d'inactivité et 12 h au total. Fichiers de session dans `storage/sessions` (pas le `/tmp` partagé du mutualisé).
- **En-têtes** :
  - CSP stricte (`script-src 'self'` + nonce pour le JSON-LD), `frame-ancestors 'none'` ;
  - `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` minimale ;
  - HSTS une fois le HTTPS validé.
- **PDO** : `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `utf8mb4`, mode SQL strict. Requêtes 100 % préparées. Les noms de colonnes de tri viennent d'une liste blanche.
- **Sorties** : échappement par défaut dans les vues (`e()`). Texte riche rendu à partir d'une liste blanche **[Q7]**.
- **Uploads** : pas d'exécution PHP dans `public/uploads/` (`.htaccess`). Noms de fichiers aléatoires. Type MIME réel vérifié.
- **Images** : l'orientation EXIF est appliquée **avant** la suppression des métadonnées, sinon les photos de smartphone ressortent tournées.

---

## 9. Plan détaillé des phases

Chaque ligne ci-dessous = un commit `type(scope): description`. Fin de phase = bilan (fait / reste / écarts) puis **STOP** jusqu'à « phase suivante ».

### Phase 1 — Socle
Skills : `backend-design:design`, `backend-design:security-discipline`, `modern-web-guidance`
1. `chore(repo)` : composer.json (autoload seul), package.json, vite.config.js, .editorconfig, .env.example
2. `feat(core)` : chargement de `.env`, config, gestionnaire d'erreurs, Logger
3. `feat(core)` : Request/Response, Router (préfixe de langue, segments traduits, routes nommées), `public/index.php`, `.htaccess`
4. `feat(db)` : Database (PDO), `bin/migrate.php`, migrations issues du schéma validé
5. `feat(core)` : View (layouts, partials, `e()`), helper Vite (dev / manifest)
6. `feat(i18n)` : I18n, fichiers de langue, redirection `Accept-Language`, helpers `hreflang` et URL canonique
7. `feat(ui)` : tokens CSS du design system, polices auto-hébergées (licences vérifiées), styles de base
8. `feat(ui)` : layout header/footer, menu des langues accessible (piste : API Popover, à vérifier avec `modern-web-guidance`)
9. `feat(ui)` : pages 404 / 500 / 503
10. `docs(deploiement)` : `DEPLOIEMENT.md` pas à pas (sous-domaine, document root, base, `.env`, envoi, SSL), version PHP et extensions Hostinger relevées

✅ Les 3 langues s'affichent, `npm run build` passe, aucun secret dans le dépôt.

### Phase 2 — Back office
Skills : `backend-design:security-discipline`, `backend-design:design`, `backend-performance-review`, `impeccable`
1. `feat(auth)` : `bin/create-user.php`, connexion Argon2id, verrouillage, sessions durcies
2. `feat(security)` : middleware CSRF, RateLimiter, en-têtes
3. `feat(admin)` : layout BO, tableau de bord (squelette)
4. `feat(admin)` : réglages (validation `https://`)
5. `feat(admin)` : sections (onglets FR/EN/ES, aperçu, verrou optimiste)
6. `feat(images)` : ImageProcessor (finfo, ré-encodage WebP/AVIF ×3, orientation, EXIF supprimé, couleur dominante) + tests
7. `feat(admin)` : médiathèque, import glisser-déposer, tri, catégories
8. `feat(admin)` : projets + série photo ordonnée
9. `feat(admin)` : blog, tags, éditeur riche **[Q7]**
10. `feat(admin)` : messages (lecture dans le BO uniquement, pas d'e-mail — Q8)
11. `feat(stats)` : enregistrement des visites, beacon, `bin/cron-daily.php`, écran statistiques
12. `feat(seed)` : seeds FR des maquettes + citation traduite **[Q6]**
13. `test(admin)` : test d'utilisabilité avec Anaé (§2), corrections

✅ Requêtes 100 % préparées, CSRF partout, fichier non-image refusé, EXIF absent (vérifié avec `exiftool`), citation et lien Patreon modifiables.

### Phase 3 — Front (structure et contenu)
Skills : `frontend-design`, `design-taste-frontend`, `impeccable`, `design:accessibility-review`
1. accueil : toutes les sections, branchées sur la base, version statique des effets
2. page Nous **[Q9]**
3. galerie : index + pages catégories (grille HTML réelle) + lightbox `<dialog>`
4. projets : index + page projet
5. blog : liste, filtre par tag, article
6. contact (fonctionne sans JS)
7. mentions légales + confidentialité (stats maison, lien sortant Patreon) **[Q11]**
8. SEO : meta, Open Graph, JSON-LD, `sitemap.xml`, canoniques, `hreflang`
9. images responsives (`<picture>`, `srcset`/`sizes`, dimensions fixées, placeholder couleur)

✅ WCAG 2.1 AA, clavier complet, aucune erreur console, fidélité à V4 aux écarts tranchés près.

### Phase 4 — Motion et effets signature
Skills : `apple-design`, `design-taste-frontend`, `modern-web-guidance`
Lenis + GSAP/ScrollTrigger, révélations, roll des lettres, bandes N&B, grille du nom (parallaxe), curseur custom (`hover: hover`), transitions de page (View Transitions inter-documents), version `prefers-reduced-motion`.
✅ 60 fps sur MacBook Air M3, version reduced-motion propre.

### Phase 5 — 3D
Skills : `apple-design`, `modern-web-guidance`
1. Blender (MCP) : relief Dolomites/Vercors, style épuré, moins de 50 000 triangles. **Capture montrée avant l'export.** Puis GLB Draco de moins de 2 Mo et rendu de repli WebP.
2. three.js : caméra sur courbe CatmullRom pilotée au scroll (`scrub`), titre HTML par-dessus.
3. Galerie WebGL : plans, distorsion liée à la vitesse de scroll, transition shader à l'ouverture.

✅ Aucun JS three.js sur les pages sans 3D, LCP du hero < 2,5 s en 4G simulée.

### Phase 6 — QA et livraison
Skills : `website-quality-checker`, `design:design-critique`, `design:accessibility-review`, `backend-performance-review`, `backend-design:security-discipline`, `humanizer`
Audit complet, corrections, checklist de mise en ligne.
✅ Lighthouse mobile ≥ 90 (≥ 80 pour l'accueil 3D), CLS < 0,1, INP < 200 ms, aucune faille OWASP Top 10 évidente.

---

## 10. Écarts relevés et questions

### Écarts déjà tranchés (appliqués sans redemander)
- Polices et couleurs des maquettes (Playfair + DM Sans, variantes taupe/bleu) → Cormorant Garamond + Satoshi, palette crème/ink.
- Menu FR / ES / EN / IT → **FR, EN, ES** (forme conservée : liste déroulante + « X »).
- Grille 3 × 2 → galerie en bandes N&B.
- Bloc dons : montants, champ libre et cases à cocher → carte + liste de 3 avantages + **un** bouton « Soutenir sur Patreon ».
- Footer : mention « Photos par Unsplash » supprimée, année du © dynamique.
- « Vercore » : **la coquille n'apparaît dans aucune des deux maquettes** (les deux affichent déjà « VERCORS »). Rien à corriger.

### Autres écarts, appliqués selon la hiérarchie design system > prompt > maquettes
- **E2 Couleurs de section** : V4 met la citation, le bloc dons, la section À propos et les cartes en taupe. Le design system impose `--c-steel` pour la citation et la carte dons, `--c-sand` pour les cartes et `--c-cream` pour le fond.
- **E6 Contraste** : sur `--c-sand`, le terracotta (3,7) et `--c-muted` (4,2) échouent en petit texte. Sur les cartes projets, l'étiquette « REPORTAGE » et le résumé passent donc en `--c-ink`. La section À propos reste sur `--c-cream` pour garder le lien terracotta « Voir notre galerie » (4,6).
- **E7 Bouton dons** : « Soutenir notre projet » (maquette) → « Soutenir sur Patreon » (prompt). La note « Merci du fond du cœur pour votre générosité » est conservée comme texte éditable.
- **E8 Catégories des projets** (Reportage, Paysage, Street, Faune) ≠ les 6 catégories de la galerie → libellé libre `category_label`, comme le prévoit le prompt (« catégorie affichée »).
- **E10 Arborescence** : ajouts `bin/`, `storage/`, `resources/lang/`, `tests/` et classes Core supplémentaires (§4).
- **E13 Icône cœur** : l'emoji rouge de la maquette sort de la palette → icône SVG en `--c-cream` sur la carte `--c-steel`.
- **E14 Hero** : photo dans les maquettes → scène 3D (prompt). La grille du nom, absente des maquettes, se place juste après le hero (prompt + design system §6.3).
- **E15 Footer** : la maquette n'a pas de liens légaux → « Mentions légales » et « Confidentialité » ajoutés (prompt).
- **E16 BO en français uniquement** (seuls les contenus sont trilingues).

### Questions — réponses de Yann (09/12/2026)
| # | Question | Réponse |
|---|---|---|
| Q1 | Renommer les maquettes | Oui → `V4.png`, `menu-lang.png` |
| Q2 | Outillage local | Homebrew (`mariadb`, `composer`, `exiftool`, `php@8.3`) |
| Q3 | Hostinger | SSH et cron disponibles mais **non utilisés** ; SQL compatible MySQL/MariaDB ; dépôt GitHub `YannLf3/yannanaefotofr` |
| Q4 | Blog et projets | « Blog » dans la nav ; page `/projets` |
| Q5 | Logo | Nom seul, logo plus tard → **fait le 10/12/2026** : piste B, nom typographique sur deux lignes et ligne de crête (`design-system.md` §3 bis) |
| Q6 | Seeds EN/ES | Aucune ligne EN/ES sauf la citation (repli FR) |
| Q7 | Éditeur riche | Editor.js + `symfony/html-sanitizer` (le plus simple pour Anaé) |
| Q8 | E-mail de notification | **Avertissement facultatif** « vous avez un nouveau message », sans nom ni contenu (revu le 27/12/2026) ; le message se lit dans le BO |
| Q9 | Page Nous | Structure proposée validée |
| Q10 | Avantage 2 du bloc dons | « Permettez-nous de continuer à créer du contenu de qualité » |
| Q11 | Mentions légales | Éditeur : **EI Yann LE FLOHIC** ; conservation des messages : 12 mois |
| Q12 | Slugs | Validés (§6.1) |

---

## 11. Évolutions prévues

### 11.1 Flux RSS du blog (reporté, demande de Yann du 10/12/2026)

But : permettre de suivre les nouveaux articles dans un lecteur de flux (Feedly, NetNewsWire, Thunderbird). Un flux par langue, les 20 derniers articles en ligne. Environ une demi-journée de travail.

**1. Route.** Dans `config/routes.php`, ajouter une route localisée **avant** `/{@blog}/{@tag}/{slug}` et `/{@blog}/{slug}`, sinon « flux.xml » serait pris pour un slug d'article :

```php
$router->localized('GET', '/{@blog}/flux.xml', 'blog.feed', [BlogController::class, 'feed']);
```

Adresses obtenues : `/fr/blog/flux.xml`, `/en/blog/flux.xml`, `/es/blog/flux.xml` (le segment `{@blog}` est déjà traduit). Vérifier qu'aucun article ne peut avoir le slug `flux.xml` : le point est refusé par `Validator::slug`, donc c'est sûr.

**2. Données.** Réutiliser `Post::onlinePage($lang, 1)` (articles publiés dont la date est passée, textes dans la langue avec repli français) en passant la taille de page à 20, ou ajouter `Post::latestOnline(string $lang, int $limit = 20)` sur le même modèle de requête. Une seule requête, plus `Photo::byIds()` pour les couvertures.

**3. Contrôleur.** `BlogController::feed()` renvoie une `Response` (pas de layout) avec :
- `Content-Type: application/rss+xml; charset=UTF-8` ;
- `Cache-Control: public, max-age=3600` (les lecteurs interrogent souvent).

La visite ne doit pas être comptée dans les statistiques : `App::handle()` compte les GET localisés en 200. Ajouter une exception pour la route `blog.feed` (ou un drapeau sur la réponse).

**4. Contenu XML (RSS 2.0).** Construire avec `XMLWriter` (échappement automatique, pas de concaténation de chaînes) :
- `<channel>` : `title` = « Blog — À Travers Nos Yeux » (`t('blog.title')` + `brand('name')`), `link` = URL absolue du blog, `description` = `t('blog.intro')`, `language` = `fr-FR` / `en` / `es`, `lastBuildDate` = date du plus récent article ;
- `<atom:link href="…/flux.xml" rel="self" type="application/rss+xml">` (espace de noms `http://www.w3.org/2005/Atom`) ;
- un `<item>` par article : `title`, `link` et `guid isPermaLink="true"` (URL absolue de l'article, `config('app.url')` + `route('blog.show', …)`), `pubDate` au format `DATE_RSS`, `description` = extrait (`excerpt`, sinon `RichText::plainText($body)` coupé à 300 caractères) ;
- couverture facultative : `<enclosure url="…-1280.webp" type="image/webp" length="…">` (`length` = `filesize()` du fichier).

Ne pas mettre le corps HTML complet : l'extrait suffit et évite de dupliquer le contenu.

**5. Découverte.** Dans `layouts/front.php`, dans le `<head>` des pages du blog (`$routeName` commence par `blog`) :

```php
<link rel="alternate" type="application/rss+xml" title="<?= e(t('blog.title') . ' — ' . brand('name')) ?>" href="<?= e(route('blog.feed')) ?>">
```

Optionnel : un lien « S'abonner (RSS) » discret en bas de la liste des articles, avec les traductions `blog.feed` dans `resources/lang/{fr,en,es}.php`.

**6. Vérifications.**
- Le flux passe le validateur du W3C (validator.w3.org/feed) dans les trois langues.
- Un article en brouillon ou programmé dans le futur n'apparaît pas.
- Un article non traduit apparaît avec son texte français dans les flux EN et ES (même règle que le site) ; ou bien on le retire de ces flux, au choix de Yann.
- La CSP ne gêne pas (pas de script ni de style dans un flux).
- Ajouter un test PHPUnit sur la construction du XML (échappement d'un titre contenant `&` et `<`).
