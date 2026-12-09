# Journal de bord

> Décisions, commandes utiles, points à vérifier. Le plus récent en haut.

---

## 2026-12-09 — Phase 2 : back office

### Fait
- **Auth** : Argon2id (repli bcrypt si absent), verrou de 15 min après 5 échecs, limite par IP hachée (20 essais / 15 min), message d'erreur unique, temps de réponse constant, session régénérée, expiration 2 h d'inactivité / 12 h au total, cookie `__Host-` HttpOnly Secure SameSite=Lax en HTTPS.
- **CSRF** : jeton de session sur tous les POST du BO (champ caché ou en-tête `X-CSRF-Token`) + contrôle de l'en-tête `Origin`.
- **Écrans** : tableau de bord (fréquentation, messages non lus, traductions manquantes, état technique), textes des pages (onglets FR/EN/ES, aperçu, verrou optimiste), photos (glisser-déposer, tri, description), catégories, projets (série ordonnée), blog (Editor.js, tags, programmation), messages, statistiques (graphique SVG + tableau), réglages, mot de passe.
- **Images** : `ImageProcessor` (finfo, ré-encodage WebP + AVIF en 640/1280/2400, orientation EXIF, couleur moyenne, master sans EXIF hors du web, écriture atomique).
- **Stats** : visites mesurées côté serveur, clic Patreon par `sendBeacon`, maintenance quotidienne en pseudo-cron (`GET_LOCK`, après envoi de la page).
- **Seeds** rejouables + `bin/create-user.php` ; versions `--export` pour phpMyAdmin.

### Vérifications (critères de la phase)
| Critère | Résultat |
|---|---|
| Requêtes 100 % préparées | ✅ Valeurs toujours en paramètres. Seuls des noms de table/colonne fixés dans le code sont interpolés (Translation, Ordering, Stats), contrôlés par regex ou liste fixe. |
| CSRF partout | ✅ Toutes les routes POST du BO ont `VerifyCsrf`. POST sans jeton ou avec `Origin` étrangère : refusé, rien d'enregistré. Exception assumée : `/api/beacon/donate` (public, sans session, contrôle de même origine + limite 60/h). |
| Fichier non-image refusé | ✅ Faux JPEG contenant du PHP refusé (test unitaire + import réel via le BO). |
| EXIF supprimé (exiftool) | ✅ JPEG avec GPS + marque/modèle importé : `exiftool -GPS:all -Make -Model` ne trouve rien sur les 7 fichiers produits (test unitaire + import réel). |
| Citation et lien Patreon modifiables | ✅ Citation modifiée et enregistrée dans le navigateur ; lien `http://` refusé, lien `https://` enregistré. |
| Verrou optimiste | ✅ Envoi avec une version périmée → 409, rien d'écrasé. |
| Maintenance | ✅ Agrégation correcte et rejouable, sels de la veille supprimés. |
| Tests unitaires | ✅ 31 tests (Router, I18n, Env, ImageProcessor, RichText). |

### Décisions
- **CSP du BO** : `style-src 'unsafe-inline'` sur les pages d'administration uniquement (Editor.js et ses outils injectent leurs styles). Le site public garde `style-src 'self'` strict.
- **Sections adressées par id** dans les URL du BO (`/admin/sections/6`) : le routeur n'accepte que `[a-z0-9-]` en paramètre, les codes `home.hero` n'y passent pas.
- **Couleurs du BO** : uniquement les tokens + des mélanges `color-mix()` de ces tokens (surface, survol, teinte d'erreur). Aucune couleur nouvelle.
- **Photos importées sans description** : signalées « Description à écrire » dans la médiathèque (rien n'est inventé).
- **Performance** : `Translation::missing()` réécrit en une jointure externe par type (il y avait une requête par contenu et par langue).
- Pas de PRODUCT.md (skill impeccable) : le BO suit le prompt + `design-system.md` en mode « Operate » sobre. Détecteur impeccable : 0 défaut.

### Reste à faire par Yann
- [ ] **Test d'utilisabilité avec Anaé** (protocole dans `CADRAGE.md` §2) : 5 tâches sans aide, < 3 min chacune. Noter chaque hésitation : ce sont les corrections à faire avant la phase 3.
- [ ] Créer les deux vrais comptes : `php bin/create-user.php` (local) ou `--export` (production).

### Commandes utiles
```bash
php bin/seed.php                 # contenu de départ (rejouable)
php bin/seed.php --export        # même chose en SQL pour phpMyAdmin
php bin/create-user.php          # créer un compte du BO
php bin/create-user.php --export # INSERT à coller dans phpMyAdmin (ne pas sauvegarder)
```

---

## 2026-12-09 — Phase 1 : socle

### Réponses de Yann aux questions de la phase 0 (appliquées)
| # | Décision |
|---|---|
| Q1 | Maquettes renommées en `V4.png` et `menu-lang.png` |
| Q2 | Outils installés via Homebrew : `mariadb`, `composer`, `exiftool`, `php@8.3` |
| Q3 | Hostinger a SSH et cron, mais **on ne s'en sert pas** → déploiement par hPanel/Gestionnaire de fichiers/phpMyAdmin, tâches quotidiennes en « pseudo-cron » |
| Q3 bis | Dépôt GitHub : `https://github.com/YannLf3/yannanaefotofr` |
| Q4 | « Blog » ajouté dans la nav (5 entrées) + page `/projets` |
| Q5 | Pas de logo pour l'instant : nom seul, sans icône |
| Q6 | Seeds : pas de lignes EN/ES (repli FR + signalement BO), sauf la citation |
| Q7 | Éditeur riche : Editor.js + `symfony/html-sanitizer` (phase 2) |
| Q8 | **Aucun e-mail** : les messages ne sont visibles que dans le BO → colonne `notified_at` supprimée, pas de Mailer |
| Q9 | Page Nous : grille du nom, texte commun, bloc Yann, bloc Anaé, lien contact |
| Q10 | Avantage 2 : « Permettez-nous de continuer à créer du contenu de qualité » |
| Q11 | Éditeur : **EI Yann LE FLOHIC** (freelance) ; messages conservés **12 mois** |
| Q12 | Slugs du §6.1 du cadrage validés |

### Fait
- Outillage : Composer (autoload PSR-4, PHPUnit en dev seulement), Vite 7, `.env.example`, `.editorconfig`.
- Core : `Env`, `Config`, `Logger` (JSON, clés sensibles masquées), `ErrorHandler`, `Request`, `Response` (redirection interne seulement, en-têtes sans CRLF), `Router` (préfixe de langue, segments traduits, 404/405, normalisation du slash final), `I18n` (négociation `Accept-Language`, repli FR), `Database` (PDO strict, vraies requêtes préparées), `View` (gabarits PHP, `e()`), `Vite` (dev/manifest, préchargement des polices), `App` (cycle de requête, pages d'erreur, CSP avec nonce).
- Migrations `001` à `008` appliquées sur MariaDB 13 : 24 tables, contraintes CHECK vérifiées (couleur, format de langue).
- UI : tokens du design system, Cormorant + Satoshi auto-hébergées, en-tête avec navigation mesurée (en ligne / repliée), menu des langues en popover natif, footer (réseaux masqués si vides, liens légaux, © dynamique), pages 404/500/503.
- `DEPLOIEMENT.md` + `bin/package.sh` (zip prêt pour Hostinger).

### Décisions techniques
- **Satoshi n'est pas versionné** : la licence ITF FFL autorise l'auto-hébergement mais interdit la redistribution via un dépôt public. → `bin/fetch-fonts.sh` le télécharge depuis Fontshare. Cormorant (OFL) est versionné.
- **Menu des langues et navigation en popover natif** (`popovertarget`) : fonctionnent sans JS (Échap, clic extérieur, état exposé aux lecteurs d'écran). Polyfill `@oddbird/popover-polyfill` chargé seulement si l'API manque.
- **Pages en attente** (`about`, `gallery`, `projects`, `blog`, `contact`, `legal`, `privacy`) : routes et URL traduites déjà actives, contenu en phase 3, balise `noindex` en attendant.
- **Échelle d'espacement** : le design system ne donne que `--s-1` (.25rem) et `--s-10` (10rem). Valeurs intermédiaires choisies : .5 / .75 / 1 / 1.5 / 2 / 3 / 4 / 6 rem.
- **Défense en profondeur sur Hostinger** : `.htaccess` racine `Require all denied`, rouvert seulement par `public/.htaccess` ; fichiers cachés (`.env`, `.vite/`) interdits ; aucune exécution PHP dans `public/uploads/`.
- Le nom et les baselines sont pour l'instant dans les fichiers de langue. Ils passeront dans la section éditable `global.brand` en phase 2.

### Incident outillage
- `brew install` a mis à jour `simdjson` et cassé Node 26.4 (`libsimdjson.33.dylib` introuvable) → réparé par `brew upgrade node` (26.15). Composer tourne sur le PHP 8.6 de Homebrew ; l'application est lancée et testée avec `php@8.3` (même version que la prod). `config.platform.php = 8.3.0` dans `composer.json`.

### Commandes utiles
```bash
# Serveur PHP local (même version que la prod)
/opt/homebrew/opt/php@8.3/bin/php -S 127.0.0.1:8000 -t public public/index.php
# Assets en développement (puis VITE_DEV_SERVER=http://localhost:5173 dans config/.env)
npm run dev
# Tests unitaires
/opt/homebrew/opt/php@8.3/bin/php vendor/bin/phpunit
# Migrations
php bin/migrate.php            # appliquer
php bin/migrate.php --status   # état
php bin/migrate.php --export   # SQL pour phpMyAdmin
# Paquet de déploiement
npm run package
```

### Points à vérifier
- [ ] Relever la configuration PHP de Hostinger (tableau du §1 de `DEPLOIEMENT.md`) : c'est à Yann de le faire dans hPanel, puisque je n'ai pas accès au serveur.
- [ ] `FilesMatch` et `mod_headers` du `.htaccess` sur LiteSpeed : vérifier les en-têtes de cache des assets au premier déploiement.
- [ ] Hostinger : confirmer que le sous-domaine accepte le dossier personnalisé `photo-app/public`.

---

## 2026-12-09 — Phase 0 : cadrage

### Fait
- Lecture de `design-system.md` et des 2 maquettes, découpées en tranches de 1000 px pour être lisibles.
  - `Collé 09-12-2026 à 21.16.36.png` = **V4** (menu fermé, variante taupe).
  - `Collé 09-12-2026 à 21.16.30.png` = **menu-lang** (menu ouvert, variante bleu acier).
- Livrables : `CADRAGE.md` (JTBD, conception back-end en 6 étapes, arborescence, routes, plan des phases, écarts), `schema-propose.sql`, `INVENTAIRE-TEXTES.md`.
- Dépôt git initialisé (branche `main`).

### Décisions (proposées, en attente de validation)
- SQL compatible MySQL 8 **et** MariaDB (Hostinger) : `utf8mb4_unicode_ci`, `CHECK`, JSON validé.
- Langues : liste unique dans `config('langs')`, colonne `lang` VARCHAR(5) dont seul le format est contrôlé en base.
- Sections : contenu JSON par langue, champs déclarés dans `config/sections.php` (forme dans le code, fond en base).
- 6 catégories fixes, couleur d'onglet tirée des tokens du design system.
- Comptes BO créés par CLI (`bin/create-user.php`), jamais par seed.
- Visites mesurées côté serveur (pas de JS, pas de cookie) ; clic Patreon compté par `sendBeacon`.
- `public/build/` non versionné (généré par Vite en local, déployé tel quel).
- Masters ré-encodés sans EXIF conservés dans `storage/masters/` ; originaux jamais conservés.

### Environnement local relevé
| Outil | État |
|---|---|
| PHP | 8.5.10 (prod visée : 8.3 → risque d'utiliser une syntaxe 8.4/8.5 sans s'en rendre compte) |
| Extensions PHP | gd, exif, intl, mbstring, pdo_mysql ✅ — imagick ❌ |
| Node / npm | 26.4.0 ✅ |
| MySQL / MariaDB | ❌ non installé |
| Composer | ❌ non installé |
| exiftool | ❌ non installé (requis pour le critère « EXIF supprimé » de la phase 2) |
| git | 2.55.0 ✅ |

### Points à vérifier
- [ ] Hostinger : moteur et version de la base (MariaDB probable), version PHP 8.3 disponible, extensions (GD avec AVIF ? Imagick ?), `memory_limit`, `upload_max_filesize`, `post_max_size`, `max_file_uploads`, `max_execution_time`.
- [ ] Hostinger : accès SSH et cron disponibles selon l'offre.
- [ ] Argon2id disponible dans le PHP de Hostinger (`password_hash` avec `PASSWORD_ARGON2ID`) ; sinon repli bcrypt documenté.
- [ ] Profils couleur : GD ignore les profils ICC (une photo Adobe RGB ou Display P3 ressortirait délavée). Si Imagick est dispo → conversion sRGB ; sinon, exporter en sRGB depuis Lightroom (consigne à écrire dans le BO).
- [ ] Licences des polices : Cormorant Garamond (SIL OFL) ; Satoshi (Fontshare, ITF Free Font License : vérifier les conditions d'auto-hébergement).
- [ ] Support navigateur : API Popover (menu des langues), View Transitions inter-documents → à vérifier avec `modern-web-guidance` en phase 1/4.
- [ ] Valider `schema-propose.sql` sur une vraie base (aucun SGBD local pour l'instant).

### Commandes utiles
```bash
# Découper une maquette haute en tranches lisibles (PHP GD, sans dépendance)
php -r '$im=imagecreatefrompng("V4.png");$h=imagesy($im);for($y=0,$i=0;$y<$h;$y+=900)imagepng(imagecrop($im,["x"=>0,"y"=>$y,"width"=>imagesx($im),"height"=>min(1000,$h-$y)]),sprintf("v4_%02d.png",$i++));'
```
