# Journal de bord

> Décisions, commandes utiles, points à vérifier. Le plus récent en haut.

---

## 29/12/2026 — Audit avant lancement

Migration 016 (à importer avant d'envoyer le code).

- **Pages 503** : au-delà d'une vingtaine de connexions par seconde, la base de l'hébergeur refuse. Constaté en explorant le site à 40 pages/s (114 erreurs sur 221), aucune à 2 pages/s. `Database::withRetry` patiente et réessaie trois fois.
- **Titres et descriptions** : lieux dans le titre des photos, `seo_title` par catégorie (admin), textes propres à l'accueil, à la galerie et à « Nous ».
- **Partage** : sans photo dans le bloc « nom », l'image est la couverture de la première catégorie. L'accueil n'en avait pas.
- **Données structurées** : fil d'Ariane, auteur et conditions d'utilisation des images, images dans le sitemap ; liste de projets vide retirée.
- **Soutien** : les trois avantages du bloc Patreon deviennent facultatifs.

## 29/12/2026 — Traduire toutes les photos manquantes

- Admin « Photos » : un bouton traduit par lots de 10 les descriptions et légendes absentes en anglais et en espagnol, et les enregistre. Une traduction existante n'est jamais remplacée.

## 29/12/2026 — Filtre par lieu retiré, hero fixe sur téléphone

- Le filtre par lieu des catégories est supprimé (trop de lieux affichés). La page par photo reste.
- Sur téléphone (portrait ou paysage), la scène 3D de l'accueil n'est plus chargée : image fixe, sans défilement épinglé. Tablettes et ordinateurs inchangés.

## 27/12/2026 — Lot 4 de l'audit : site public

Branche `feat/lot4-public`. Aucune migration.

- **Filtre par lieu** : des liens `?lieu=` au-dessus de la grille, dès deux lieux dans la catégorie. La clé vient du nom français, le libellé suit la langue. Canonique : la catégorie sans filtre.
- **Page par photo** : `/galerie/{catégorie}/{numéro-description}`, seulement pour une photo visible et décrite. Description ou catégorie modifiée : 301 vers la bonne adresse.
- **Grilles** (catégorie, projet, article) : la vignette mène à la page de la photo, la visionneuse s'ouvre toujours avec JavaScript et propose « Page de la photo ».
- **Référencement** : `ImageObject`, image de partage, `hreflang` et sitemap.

## 27/12/2026 — Lot 3 de l'audit : espace d'administration

Branche `feat/lot3-admin`. Migrations 013, 014, 015 (à importer avant d'envoyer le code).

- **Slugs** : `slug_history` garde les anciennes adresses, redirigées en 301.
- **Traductions** : `translation_sources` garde l'empreinte du français traduit ; alerte « à revoir », remplacement explicite, case « Toujours correcte ». Les contenus antérieurs sont réputés à jour.
- **Articles** : brouillon gardé dans le navigateur (`localStorage`), effacé après enregistrement et à la déconnexion.
- **Blog et Projets vides** : liens retirés du menu, du pied de page, du sitemap et de llms.txt ; page en `noindex`.
- **Double authentification** facultative (TOTP, sans dépendance) : secret chiffré avec une clé tirée d'`APP_KEY`, 8 codes de secours à usage unique.
- **Nouveau message** : avertissement e-mail facultatif (réglage `notify_email`), sans donnée du visiteur, un par heure au plus.

## 27/12/2026 — Lot 2 de l'audit : robustesse

Branche `fix/lot2-robustesse`. Aucune migration.

- **PHP 8.5** : les 6 `imagedestroy()` sont retirés. `ErrorHandler` journalise les dépréciations au lieu de les lever ; les autres erreurs restent des exceptions.
- **Nettoyage** : `Maintenance::purgeFiles` supprime les `sauvegarde-*.sql|zip` de plus de 24 h et les `app-*.log` de plus de 30 jours, en plus des dossiers temporaires.
- **APP_KEY** : en production, 32 caractères minimum sans espace, sinon 503 et ligne « Démarrage refusé » dans le journal. Copié tel quel, `.env.example` donne le commentaire pour valeur, d'où le refus des espaces.

## 27/12/2026 — Lot 1 de l'audit : sécurité de la connexion et accessibilité

Branche `fix/lot1-securite-accessibilite`. Aucune migration.

- **Blocage à distance** : la limite est de 5 échecs / 15 min par couple IP + e-mail (`RateLimiter`, clé hachée). Le verrou du compte ne sert plus que de filet, à 50 échecs consécutifs.
- **Temps de réponse** : faux hash précalculé. Mesure locale, médiane de 15 essais : e-mail inconnu 240 → 118 ms, mot de passe faux 121 → 120 ms. Si `AuthTest` échoue après un changement de version de PHP, régénérer les faux hashs de `Auth.php`.
- **Titres** : marge haute du masque d'animation, départ des lignes à 170 % (à 140 %, les accents dépassaient). Deux marges négatives voisines fusionnent : la règle `.reveal-line-mask + .reveal-line-mask` compense, sinon les lignes s'écartent de 0,3 em.
- **Accessibilité** : contour crème dans la carte de dons ; liens du pied de page hauts d'au moins 24 px.

À vérifier : un vrai téléphone et Safari (contrôles faits dans le navigateur intégré, en 1280 et 375 px).

## 27/12/2026 — Fenêtre « Site en construction » retirée

- L'annonce affichée à la première visite est supprimée (vue, script, style et textes dans les trois langues).

## 24/12/2026 — Galerie : catégorie Portraits

- Septième catégorie (migration `012_category_portraits.sql`, noms FR/EN/ES), bande en terracotta, textes « six » passés à « sept ».

## 23/12/2026 — BO : traduction proposée (Google Apps Script)

- Bouton « Proposer la traduction » sur les formulaires multilingues : remplit les champs vides EN/ES à partir du français (texte riche compris), sans rien enregistrer.
- Appel depuis le serveur (`app/Core/Translator.php`, `POST /admin/traduire`, connexion + CSRF) vers `docs/traduction-apps-script.gs`, protégé par une clé partagée dans `config/.env`. Azure abandonné (restrictions de région du compte étudiant).
- Vérifié avec de faux services (tests) ; pas encore avec le vrai script déployé.

## 23/12/2026 — BO : lieux des photos reproposés

- Le champ « Lieu » propose les lieux déjà saisis ; un lieu connu remplit aussi les autres langues (sans écraser un texte tapé à la main).
- Un lieu seul dans une langue n'oblige plus à saisir la description dans cette langue.

## 23/12/2026 — Galerie : effet de déformation retiré

- Plus de rendu WebGL sur les pages de catégorie (`gallery-webgl.js` supprimé) : la déformation au défilement provoquait un saut visible. La scène 3D de l'accueil reste.

## 23/12/2026 — Site lisible par les agents IA

- `/llms.txt`, Markdown sur demande (`Accept: text/markdown`), en-tête `Link`, `Content-Signal` (recherche oui, entraînement non), `lastmod` sur tout le sitemap.
- Serveur MCP en lecture seule (`POST /mcp`, fiche dans `/.well-known/mcp/server-card.json`) et deux outils WebMCP.
- Pied de page : lien « À propos » et e-mail de contact cliquable (réglage `contact_email`). JSON-LD enrichi.
- Pas de téléphone ni d'adresse publiés : aucun n'est défini pour le site, on n'en invente pas.

## 23/12/2026 — Blog : galerie de 15 photos par article

- Migration 011 (`post_photos`), cases à cocher dans le formulaire d'article (limite contrôlée en JS et côté serveur), galerie avec visionneuse sous le texte.
- Ordre d'affichage : celui de la médiathèque. Les photos masquées ou sans description française ne sont pas affichées.
- Production : importer `php bin/migrate.php --export 11` dans phpMyAdmin avant d'envoyer les fichiers.

## 23/12/2026 — BO : « Enregistrer » muet sur les pages avec éditeur

- Sur un vrai clic, `requestSubmit()` était appelé avant la fin de l'envoi annulé : le navigateur l'ignorait sans erreur. Un `setTimeout(0)` corrige (`resources/js/admin/editor.js`). Un test par `click()` en JavaScript ne reproduit pas le bug.

## 22/12/2026 — Annonce « site en construction »

- Pop-up en FR, EN et ES, une fois par visite (sessionStorage, aucun cookie). Pour la retirer : la ligne `partials/wip` de `layouts/front.php`, `partials/wip.php`, `modules/wip.js`, `components/wip.css` et les clés `wip` des langues.

## 22/12/2026 — Vérification avant mise en ligne (yannanaefoto.fr)

- Domaine : yannanaefoto.fr (domaine principal) au lieu du sous-domaine. Le `.htaccess` racine renvoie tout vers `public/` ; redirections www et HTTPS déplacées à la racine. Testé avec Apache local.
- Lighthouse (12 pages, mobile et bureau) : accessibilité, bonnes pratiques et SEO à 100.
- Légal : hébergeur complet, droit à l'image, bases légales, journaux et empreinte IP ; textes de présentation revus.
- Performance mobile (Apache local compressé) : 99-100. Texte légal et grille photo plus masqués avant l'animation, GSAP/three.js chargés après la page, photo principale en priorité haute.
- Projets d'exemple du contenu de départ passés en brouillon (photos d'exemple).
- Reste à faire par Yann : photos personnelles seulement, confirmer le téléphone de Hostinger.

## 2026-12-10 — Editor.js sur tous les textes longs du BO

Constat (demande de Yann de vérifier) : Editor.js n'était branché que sur le récit des projets et le corps des articles. Les autres textes longs étaient des `<textarea>` en texte brut avec des conventions à connaître (ligne vide, « ## », `*italique*`).

### Fait

- Passés en texte riche (`'type' => 'richtext'`) : À propos (accueil), Soutenez notre travail, Nous (intro, Yann, Anaé), intro de la galerie, intro de la page Contact, mentions légales, confidentialité (`config/sections.php`) et intro des catégories.
- `RichText::normalize()` / `fromPlainText()` : un texte encore à l'ancien format est converti en blocs à la lecture (BO et site). Aucune migration de données : le premier enregistrement depuis le BO le réécrit en JSON. Vérifié : HTML des 8 pages concernées identique au caractère près avant/après, et après enregistrement des mentions légales.
- Limites de longueur conservées, comptées sur le texte sans mise en forme (`Validator::richText`, `RichText::length`). Méta descriptions tirées du texte brut (`RichText::plainText`).
- Aperçu des textes de pages : rendu du texte riche.
- Tests : conversion de l'ancien format, longueur (33 tests OK).

### Restent en texte simple, volontairement

Champs d'une phrase affichés dans un cadre fixe ou repris en méta description : chapô d'article, résumé de projet (cartes), phrase d'accroche de l'accueil, citation, petit texte du pied de page. Les titres et les descriptions de photos (texte alternatif) restent des champs d'une ligne.

---

## 2026-12-10 — README et guide de déploiement

- `README.md` (nouveau) : choix techniques, installation locale, commandes, arborescence commentée, cycle d'une requête, rôle de chaque fichier de `app/`, configuration, migrations et tables, front (CSS, modules JS, 3D), langues et URL, BO, traitement des photos, sécurité, SEO, statistiques, logo, tests, documentation, règles du projet.
- `docs/DEPLOIEMENT.md` complété : vue d'ensemble, sous-domaine `photo.yannleflohic.fr` (vérifier s'il existe, le créer, cas d'un sous-domaine déjà pointé ailleurs, fichier d'accueil par défaut, DNS chez Hostinger ou ailleurs, version PHP partagée), SSL, checklist (robots, favicon, BO, Instagram), procédure de mise à jour (migrations via `schema_migrations`, retour arrière) et Google Search Console.
- URL citées dans les deux fichiers vérifiées sur le serveur local (200).

---

## 2026-12-10 — Logo et favicon

Yann a répondu aux questions : nom seul, typographique ; idée de montagne ; encre + terracotta ; voir trois pistes d'abord. Trois pistes montrées (accent-sommet, ligne d'horizon, A-montagne) : **piste B retenue**, « À Travers » / ligne de crête / « Nos Yeux » en italique.

### Fait

- En-tête et pied de page : logo en texte réel (`partials/logo.php`), donc net, léger, et le nom reste modifiable dans le BO. Le lien garde son nom accessible complet (nom + slogan).
- BO : logo en image (`/logo.svg`) dans le menu latéral et sur la page de connexion.
- Favicons et manifeste dans `public/` (liste dans `design-system.md` §3 bis), déclarés par `partials/head-icons.php` dans toutes les mises en page. Fin de l'icône vide `data:,`.
- Accueil : JSON-LD `Organization` avec `logo` (512 px) pour les moteurs de recherche.
- `.htaccess` : type MIME du manifeste et cache d'une semaine pour ces fichiers.

### Régénérer les fichiers

```bash
python3 -m venv /tmp/logo-venv && /tmp/logo-venv/bin/pip install fonttools brotli uharfbuzz
/tmp/logo-venv/bin/python docs/brand/build-logo.py resources/fonts /tmp/logo-out
```

Puis rendre chaque SVG d'icône en PNG 1024 px (Chrome sans interface : `--headless=new --screenshot --window-size=1024,1024`), réduire avec `sips -z` (16 depuis `fav-16.svg`, 32 depuis `fav-32.svg`, 48/192/512 depuis `favicon.svg`, 180 depuis `fav-touch.svg`) et assembler `favicon.ico` (PNG 16, 32, 48).

---

## 2026-12-10 — Audit de sécurité et de SEO

Demandé par Yann (« assure-toi qu'il est parfaitement sécurisé… et parfait niveau SEO »).

### Sécurité

- **Revue du code complet** (auth, sessions, CSRF, Comptes, Sauvegarde, Aperçu, envoi de photos, formulaire de contact, statistiques, éditeur riche, en-têtes) : **aucune faille haute ou moyenne**.
- Corrigé, deux points mineurs :
  - un téléchargement de sauvegarde interrompu pouvait laisser le fichier dans `storage/tmp` (non accessible depuis le web) ; `ignore_user_abort(true)` garantit maintenant la suppression ;
  - la page Comptes répondait 500 à un mot de passe envoyé sous forme de tableau.
- **AgentShield** (`npx ecc-agentshield scan`) : note B, 82 alertes « critiques », toutes de fausses alertes. Ce sont les empreintes `sha512` du `package-lock.json`, prises pour des clés Azure. Aucun secret dans le dépôt ni dans son historique, `config/.env` jamais commité, la police Satoshi jamais poussée.
- En-têtes vérifiés en direct : CSP à nonce, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `X-Frame-Options: DENY`, COOP ; `no-store` et `noindex` sur le BO. HSTS et cookie `__Host-` en production seulement (HTTPS). `/config/.env`, `/storage`, `/vendor`, `/.git` répondent 404.
- Restent connus et acceptés : un compte se verrouille 15 min après 5 échecs (quelqu'un qui connaît l'e-mail peut le bloquer) ; pas de rôles, les deux comptes ont les mêmes droits.

### SEO

Contrôle des 35 adresses du sitemap (titre, description, H1, canonique, hreflang, image de partage, JSON-LD) :

| Problème | Correction |
|---|---|
| Les 6 catégories de galerie avaient la même description | description propre à chaque catégorie |
| Description de `/projets` = titres des projets collés | phrase rédigée, 3 langues |
| Description des pages légales = début du texte (adresse) | phrase fixe, 3 langues |
| Blog et contact : descriptions trop courtes (48 à 60 caractères) | 104 à 131 caractères |
| Pas d'image de partage sur blog, contact, pages légales | photo du bloc « nom » de l'accueil par défaut |
| Pages EN/ES : slogan et description de l'accueil en français | repli sur les fichiers de langue tant que le BO n'est pas traduit |

Déjà en place et vérifié : une seule balise H1 par page, canonique cohérente, hreflang et x-default, pages non traduites pointées vers le français, sitemap multilingue, `robots.txt` qui bloque `/admin`, JSON-LD (WebSite, ImageGallery, CreativeWork, BlogPosting), 404 en `noindex`.

**Reste à faire par Yann et Anaé (contenu, pas code)** : traduire les textes du BO en anglais et en espagnol (sinon ces pages restent du français, signalé à Google par la balise canonique) ; écrire un résumé (extrait) pour chaque article ; ajouter un logo et un favicon (Q5).

---

## 2026-12-10 — Contenus, corrections d'affichage et nouveautés du BO

Demande de Yann après l'audit : remplir la page Nous et les mentions légales, corriger les défauts d'affichage relevés, légendes des photos, pied de page modifiable, dernière ligne de la galerie centrée, procédure RSS, et tout ce qui manquait au BO.

### Contenus (premier jet, à relire)

- **Page Nous** : intro, Yann, Anaé, rédigées à partir de ce que l'on sait (couple de photographes amateurs, Dolomites, Vercors, Venise ; Yann en BUT MMI et développeur du site).
- **Mentions légales** : éditeur EI Yann LE FLOHIC, 89 route de Châteauroux, **36250** Saint-Maur (code postal déduit, à vérifier), SIRET 106 321 730 00017, e-mail et téléphone donnés par Yann ; hébergeur Hostinger International Ltd (Chypre).
- **Confidentialité** : formulaire (12 mois), mesure d'audience sans cookie ni IP (13 mois, DNT/GPC respectés), cookie de session du BO seulement, droits et CNIL.
- **Pied de page** : petit texte, lien de soutien, crédits.
- `paragraphs()` : dans un bloc « ## Intertitre », seule la première ligne devient le `<h2>`, la suite redevient un paragraphe.
- Contenus dans `database/seeds/content.php` (la production n'a pas encore de base : le seed suffit) ; base locale mise à jour sans écraser l'existant.

### Défauts d'affichage corrigés

| Défaut | Correction |
|---|---|
| Texte d'article décalé de 23 px à droite du titre | colonne du corps alignée sur l'en-tête (60 rem) |
| Grand vide sous la couverture d'un article | espace régulier (`--s-8`) |
| ~250 px vides sous le titre de Contact sans intro | la section qui suit un en-tête ne rajoute plus son haut |
| « Le récit de ce projet arrive bientôt. » | bloc masqué quand le récit est vide ; la série garde son espacement |
| « Soutenez Notre Travail » | « Soutenez notre travail » |
| Dernière ligne de la galerie collée à gauche | centrée par `photo-grid.js` (ResizeObserver) ; sans JS, reste à gauche |

### Nouveautés

- **Légendes de la visionneuse** : sous la légende, « lieu · date ». Lieu traduisible (`photo_translations.place`), date à la précision voulue (`photos.taken_on` : 2025, 2025-08 ou 2025-08-14), formatée par langue (août 2025 / August 2025 / agosto de 2025). Migration 009.
- **Point focal** (`photos.focal_x/focal_y`, migration 010) : clic sur l'aperçu dans le BO, ou deux champs en %. Rendu par `object-position` dans le `<style nonce>` de `Picture::styles()` (la CSP interdit `style=""`). Le hero 3D n'est pas concerné (scène fixe).
- **Pied de page modifiable** : bloc `global.footer` (Textes des pages → Éléments communs) + plan du site.
- **BO — Comptes** : liste, nouveau mot de passe pour l'autre compte (lève le verrou), création de compte ; mot de passe de la personne connectée redemandé. La session retient l'empreinte du hash : changer un mot de passe ferme les autres sessions de ce compte. **Effet de bord : toutes les sessions ouvertes avant cette version doivent se reconnecter une fois.**
- **BO — Sauvegarde** : base en .sql (export PDO, réimportable dans phpMyAdmin ; vérifié par réimport dans une base vierge) et photos en .zip (originaux + variantes). Mot de passe redemandé, fichier temporaire supprimé après l'envoi.
- **BO — Aperçu** d'un article ou d'un projet en brouillon, dans le vrai gabarit, avec bandeau et choix de la langue. Réservé aux comptes connectés, noindex, non compté dans les statistiques.
- **BO — Photos « À décrire »** : filtre des photos sans description + rappel au tableau de bord.
- **Flux RSS** : reporté ; procédure écrite dans `CADRAGE.md` §11.1.

### Vérifications

- Formulaires du BO testés en local avec un compte de test temporaire (supprimé ensuite) : date impossible refusée (31 février), point focal borné à 100, mauvais mot de passe refusé, session de l'autre compte fermée après réinitialisation, sa propre session conservée.
- Pages contrôlées à 1280 px et 375 px : article, contact, galerie (dernière ligne : 215 px de chaque côté), visionneuse, pied de page, fiches du BO.

### Production

```bash
php bin/migrate.php --export 009 > deploy/migrations-009.sql
```

Seulement si la base de production existait déjà avant ce jour ; sinon l'export complet suffit (`DEPLOIEMENT.md` §3).

---

## 2026-12-10 — Phase 6 : QA et livraison

Lancée à la demande de Yann (« Lance la phase 6 »). Audit sur le serveur local, avec la base de démonstration.

### Mesures

Lighthouse mobile sur 10 pages (accueil, Nous, galerie, catégorie, projets, projet, blog, article, contact, mentions légales) :

| | Avant | Après |
|---|---|---|
| Accessibilité | 96 (accueil), 100 ailleurs | 100 |
| Bonnes pratiques | 96 partout | 100 |
| SEO | 92 (contact), 100 ailleurs | 100 |

Performance de l'accueil (trace Chrome, 4G lente, processeur ralenti ×4, 412 × 915) : **LCP 2,17 s** (objectif < 2,5 s), **CLS 0,00**. L'élément LCP est l'image fixe du refuge ; la traversée 3D (874 Ko) se charge après.

Requêtes SQL par page : 6 à 15, nombre fixe quelle que soit la quantité de photos ou d'articles (visite comptée comprise).

### Corrigé

- **Nom accessible du logo** : il ne reprenait pas le slogan affiché (WCAG 2.5.3). Il dit maintenant « À Travers Nos Yeux Photographes amateurs, retour à l'accueil ».
- **Citation de l'accueil** : SplitText posait un `aria-label` sur le `<blockquote>`, ce qu'ARIA interdit. Il ne le pose plus que sur les titres ; la citation reste lue telle quelle.
- **Description de la page contact** : absente quand le BO n'a pas de texte d'intro. Repli traduit dans les trois langues.
- **`/favicon.ico` en 404** sur toutes les pages (erreur console). En attendant le logo (Q5), les gabarits déclarent une icône vide (`data:,`).
- **Version de PHP annoncée** (`X-Powered-By`) : retirée avant l'envoi des en-têtes.
- **Cache** : un an pour le GLB et le décodeur `.wasm` (noms hachés), une semaine pour les images fixes du hero. Types MIME du GLB et du `.wasm` déclarés.
- **Sitemap** : une requête de slugs par entité, donc une croissance avec le blog. Regroupé en une requête par type (17 → 9), sortie identique.

### Vérifié sans défaut

- En-têtes : CSP avec nonce, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP, `X-Frame-Options`, HSTS en production.
- Back office : toutes les routes POST passent par la connexion et le jeton CSRF ; aucune écriture en GET.
- SQL : requêtes préparées. Les seuls noms de table ou de colonne insérés viennent du code et passent par `assertIdentifier` ou une liste fixe.
- Sorties HTML : `e()`, `em()` et `paragraphs()` échappent ; le texte riche passe par `RichText` (sanitizer).
- Limites de fréquence sur la connexion, le contact et le beacon, avec l'IP hachée (HMAC), jamais stockée en clair.
- `public/uploads/` : aucun script exécutable, listing interdit.
- `composer audit` et `npm audit` : 0 vulnérabilité. Aucun `.env` ni fichier Satoshi suivi par git.
- PHPUnit : 31 tests OK (6 dépréciations déjà connues).

### Pas mesuré

- **INP** : demande une interaction réelle ; à relever en production (Chrome → Performance) une fois le site en ligne.
- **Score Lighthouse « Performance »** : l'outil d'audit utilisé l'exclut ; remplacé par la trace ci-dessus. À refaire sur le vrai serveur, dont le temps de réponse diffère du serveur PHP local.
- Pages du BO : pas passées dans Lighthouse.
- Lecteur d'écran et navigation au clavier : non refaits dans cette phase (faits en phase 3).

### Mise en ligne

`DEPLOIEMENT.md` gagne une section « Avant la première mise en ligne » (comptes, textes `[À REMPLIR]`, descriptions des photos, test avec Anaé) et une checklist complétée (en-têtes, cache du GLB, hero sur téléphone, contact, sitemap, Lighthouse).

### Reste à faire par Yann
- [ ] Créer les deux vrais comptes.
- [ ] Écrire les textes `[À REMPLIR]`, mentions légales en premier.
- [ ] Décrire chaque photo importée.
- [ ] Test d'utilisabilité du BO avec Anaé.
- [ ] Envoyer le paquet sur Hostinger, puis dérouler la checklist du §7 de `DEPLOIEMENT.md`.

---

## 2026-12-10 — Hero, version 3 (branche `hero-traversee`) : la traversée du vallon

Demande de Yann : une animation au défilement « comme si on avancait vraiment presque jusqua en traverser les montagnes ». Choix de Yann pour l'essai : zones cachées comblées automatiquement (« Auto pour l'essai »), plutôt qu'à la main dans Photoshop. Proposée sur une branche, puis **fusionnée dans `main` à la demande de Yann** (« fusionne maintenant dans main »). `resources/3d/refuge.glb` (version 2, un seul maillage) est retiré ; il reste dans l'historique (commit `bdbceb0`). Les scripts `depth_refuge.py` et `build_blender.py` restent dans `pipeline/`.

### Fait
- **Cinq calques** (`pipeline/layers_refuge.py`) : fond (vallon, brouillard, aiguilles), sommet de droite, falaise de gauche, prairie, refuge. Chacun garde les vrais pixels de la photo là où il est visible. Ce qu'il cache est comblé automatiquement par *quilting* : la zone est pavée de carreaux de 32 px pris ailleurs dans le même calque, chacun choisi pour se raccorder à ce qui l'entoure. Au repos, l'empilement redonne la photo (écart moyen 0,01 sur 255).
- **Modèle** `resources/3d/traversee.glb` (`pipeline/build_layers_blender.py`) : un maillage par calque, 874 Ko (contre 888 Ko pour `refuge.glb`), 157 000 triangles, cinq textures WebP.
- **`hero-3d.js`** :
  - la section reste épinglée pendant 250 % de la hauteur d'écran (avant : 120 %) ;
  - la caméra avance de 76 unités : elle passe au-dessus du toit du refuge, entre la falaise et le sommet, puis redescend face à la paroi du fond ;
  - un brouillard monte pendant la seconde moitié du trajet, puis vire à l'encre de la section ;
  - le titre s'efface dès le début de l'avancée, et le voile d'encre posé pour sa lisibilité passe de 100 % à 20 % (`--hero-veil`, `home.css`).
- L'image fixe, le mode « animations réduites » et le chargement ne changent pas : le temps d'affichage mobile reste celui de l'image fixe.

### Vérifications
- Défilement desktop (1440 × 768) et mobile (375 × 812) : la falaise et le sommet s'écartent, la paroi du fond arrive dans le brouillard, puis l'encre rejoint la section suivante.
- Aucune erreur dans la console.

### Corrigé (retour de Yann : « ce grand 'blanc', 'flou' entre les calques quand on zoom »)
- **Aplats blancs et flous** derrière la falaise et sous le fond du vallon. Le premier comblement (diffusion, reflet vertical, recopie décalée) laissait des taches floues et un reflet façon lac sous le sommet. Il est remplacé par le *quilting*. Pour éviter un damier de carreaux plus clairs ou plus sombres, on retire la bande de détails de 10 à 40 px, en gardant le grain fin et le ton de la roche.
- **« Toit d'herbe »** au-dessus du refuge : la prairie comblait le trou du refuge sur toute sa hauteur. Or le haut du bâtiment se découpe sur la paroi du fond. La prairie ne comble plus que le bas du refuge, sous la ligne de crête, et le reste revient au fond.
- **Barres noires flottantes** (bords de toit, liseré de la falaise restés hors des masques) : les calques proches débordent de 6 px sur leurs voisins.
- **Jambage du « g » coupé** dans « photographe » (retour de Yann) : le masque de chaque ligne de titre ne laissait que 0,12 em sous la ligne, alors que le « g » italique de Cormorant descend à 0,28 em. Masque porté à 0,32 em (`motion.css`), départ des lignes à 140 % au lieu de 110 % (`motion.js`) pour qu'elles restent cachées avant l'animation. Vaut pour tous les titres animés.

### Écarts connus
- **Petite chapelle** du fond du vallon : elle reste un îlot vert un peu découpé, seule sur le calque du fond.
- **Léger damier** dans les nuages, en haut à gauche du fond comblé : visible seulement en cherchant.
- **Fin floue** : en fin de trajet, la paroi du fond est agrandie environ 5 fois. Le brouillard la masque en grande partie.

Un remplissage génératif dans Photoshop, sur les cinq PNG produits par `layers_refuge.py`, ferait encore mieux.

---

## 2026-12-10 — Hero, version 2 (branche `hero-refuge`) : le refuge Brentei

Proposée sur une branche, puis **fusionnée dans `main` à la demande de Yann** (« Fusionner le refuge »). Les fichiers de la version 1 (`resources/3d/montagne.glb`, `public/3d/montagne-fallback*.webp`) sont retirés ; ils restent dans l'historique (commit `bc0467c`). Les scripts `sky.py`, `bleed.py` et `depth.py`, qui ont servi à la version 1, restent dans `pipeline/` comme exemple pour une photo à détourer.

### Fait
- **Photo** : `~/Desktop/Italie/2007/retouched/brentei_10.jpg` (3994 × 2493, FZ300, focale réelle 13 mm, soit 6,161 mm de capteur en largeur). Photo pleine : pas de ciel à détourer, toutes les cellules de la grille sont gardées.
- **Profondeur** (`pipeline/depth_refuge.py`) : prairie et éboulis en sol qui fuit (0,70 en bas), refuge vertical (0,90), falaise de gauche (1,25, le haut recule), grand sommet de droite (1,85), aiguilles, vallon et brouillard au fond (2,3). Plans fondus entre eux, micro-relief tiré de la luminance.
- **Modèle** `resources/3d/refuge.glb` : 888 Ko, 81 920 triangles, texture WebP 2560 × 1598.
- **Images de repli** : `refuge-fallback.webp` (1920 × 1198, au format de la photo, 293 Ko) et `refuge-fallback-portrait.webp` (720 × 1280, 81 Ko).
- **`hero-3d.js`** : seules les constantes de caméra changent (rapport 3994/2493, demi-champ 6,161/13/2). Mêmes mouvements, même cadrage (`OVERSCAN` 1,08).
- **Calque d'encre uniforme à 50 %** sur toute la photo, sous le voile de gauche (`home.css`) : la photo est claire, sans lui le mot en terracotta clair tombe à 2,5:1.
- **Scripts généralisés** : `build_blender.py` prend la focale et la largeur de capteur en arguments ; `fallback.py` prend un nom de sortie et fait l'image paysage au format de la photo (avant : 16:9, faux de 2 % pour une photo en 1,6:1).

### Corrigé
- **`build_blender.py` produisait des UV faux** (jusqu'à ±5000) en `--background` : la matrice monde de la caméra n'était pas à jour au moment du calcul. Ajout de `view_layer.update()`. Le `montagne.glb` en ligne n'était pas concerné (construit via le MCP Blender) ; reconstruit avec le script corrigé, il redonne le même fichier (473 920 octets).

### Vérifications
| Critère | Résultat |
|---|---|
| Bords du maillage | ✅ Calculés pour 5 tailles d'écran × fin du défilement × souris dans chaque coin : marge minimale 3 % (même calcul sur `montagne.glb` : redonne les marges mesurées dans le navigateur). Rien de visible au défilement. |
| Image fixe / canvas | ✅ Écart moyen 2,4 sur 255 à 1440 × 900. |
| Titre crème | ✅ 9:1 en médiane, 100 % à 3:1 ou plus (desktop et mobile). |
| Mot en terracotta clair | ✅ Desktop 4,3:1, 100 % à 3:1 ou plus ; mobile 3,9:1, 98 %. |
| Surtitre taupe (petit texte, 4,5:1 requis) | ⚠️ Desktop : 77 % du texte au-dessus de 4,5:1 (passe sur les nuages du haut) ; mobile 97 %. |
| LCP mobile, 4G lente, CPU ×4 | ✅ 2,03 s, CLS 0,00 (serveur local). |

### Écarts
- **Le titre recouvre le refuge sur desktop** : le refuge est au centre de la photo (47 % de la largeur) et le titre occupe 4 à 74 % de l'écran. La photo étant plus étroite que l'écran (1,6:1), on ne peut pas la décaler.
- **Mobile** : le recadrage portrait tombe sur la colonne de brouillard ; les deux massifs sont hors champ, le refuge est sous le titre.
- **La photo est assombrie de moitié** : condition de lisibilité du titre, mais elle perd sa lumière d'origine.

### Commandes
- `uv run --with numpy --with pillow --with scipy python -I resources/3d/pipeline/depth_refuge.py brentei_10.jpg depth_refuge.npz`
- `blender --background --factory-startup --python resources/3d/pipeline/build_blender.py -- brentei_10.jpg depth_refuge.npz resources/3d/refuge.glb 13.0 6.161`
- `uv run --with pillow python -I resources/3d/pipeline/fallback.py brentei_10.jpg public/3d refuge`

---

## 2026-12-10 — Hero : terracotta clair pour le mot en italique

### Fait
- **Nouveau token `--c-terra-light: #EB8F73`** (`tokens.css` et `docs/design-system.md` §2), choisi par Yann : même teinte que `--c-terra` (OKLCH h 37,7°), plus clair (L 0,74 au lieu de 0,545). Utilisé seulement pour « photographe » dans le titre du hero.
- Essayés puis écartés par Yann (jugés laids) : voile d'encre elliptique dense sous le titre, contour d'encre autour des lettres. Autres couleurs proposées : `--c-taupe` et `--c-sand`.

### Vérifications
| Critère | Résultat |
|---|---|
| Contraste sur la photo, 1440 × 900 | ✅ 5,8:1 en médiane, 98 % des pixels sous le mot à 3:1 ou plus (`--c-terra` : 2,7:1, 30 %). |
| Contraste sur la photo, mobile 412 × 915 | ✅ 5,9:1 en médiane, 99,8 % à 3:1 ou plus. |
| Sur `--c-ink` pur | ✅ 6,9:1. |

### Décisions
- Réservé au gros texte sur fond sombre : sur `--c-cream`, il ne fait que 2,1:1.
- Mesure : fond capturé lettres transparentes, masque des tracés capturé en vert pur, contraste calculé pixel par pixel sur les tracés élargis de 2 px.

---

## 2026-12-10 — Hero : photo de la Brenta projetée sur un relief

### Fait
- **Nouveau modèle** `resources/3d/montagne.glb` (474 Ko, 42 236 triangles, Draco + texture WebP 2560 px) : la photo `XII-apostoli_9.jpg` de Yann (FZ300, 128 mm équivalent), ciel détouré, projetée depuis sa propre caméra sur une géométrie construite pour elle. Il remplace le relief procédural et le lac (fichiers retirés, récupérables dans l'historique, commit `25b4d02`).
- **Géométrie tirée de la photo**, choix de Yann : le MNT TouchTerrain fourni (maille de 68 m sur 17 × 37 km) était trop grossier pour une photo qui montre quelques centaines de mètres de paroi. Trois plans de profondeur (massif, aiguilles de droite plus loin, paroi de premier plan à droite plus proche), recul vers le haut, bombé au centre, micro-relief tiré des clairs et des ombres. Ce n'est pas le terrain réel : c'est juste depuis le point de vue de la photo et tient avec de petits mouvements.
- **`hero-3d.js` réécrit** : même épinglage (120 %, `scrub: 1`) et même fondu du titre. Au défilement, la caméra avance de 3 unités vers la paroi et monte de 0,5. À la souris (pointeur fin seulement), décalage de ±0,6 / ±0,3. Matériau du GLB remplacé par un `MeshBasicMaterial` (photo affichée telle quelle), fond transparent sur `--c-ink`, cadrage « cover » 8 % plus serré que la photo.
- **Images de repli** régénérées depuis la photo détourée posée sur `--c-ink`, avec le même cadrage que la caméra au repos : `montagne-fallback.webp` (1920 × 1080, 132 Ko), `montagne-fallback-portrait.webp` (720 × 1280, 71 Ko).
- **Pipeline dans `resources/3d/pipeline/`** : `sky.py` (détourage), `bleed.py` (couleur de roche sous le ciel transparent, sinon liseré bleu au filtrage), `depth.py` (carte de profondeur), `build_blender.py` (caméra, maillage, UV, matériau, export), `fallback.py` (images de repli).

### Vérifications
| Critère | Résultat |
|---|---|
| Alignement | ✅ Rendu Blender depuis la caméra de projection identique à la photo. |
| Bords du maillage | ✅ Hors champ dans toutes les positions extrêmes (fin du défilement + souris dans chaque coin), en 1440 × 680 : marge minimale 3,8 %. |
| Fondu image → canvas | ✅ Captures identiques canvas masqué / affiché (1440 × 900). |
| LCP < 2,5 s en 4G | ✅ 2,02 s (Slow 4G, CPU ×4, mobile 412 × 915), CLS 0,00. Premier essai à 2,61 s avec un repli portrait de 121 Ko, d'où le passage à 720 × 1280. Serveur local : à refaire sur Hostinger. |
| Mouvement réduit | ✅ Pas de canvas, repli portrait affiché, aucun fichier three / GLB / Draco. |
| Dev Vite | ✅ Décodeur Draco trouvé (voir décisions). |
| Tests unitaires | ✅ 31 tests passent. |

### Décisions
- **CSP : `blob:` ajouté à `connect-src`.** GLTFLoader lit les textures embarquées dans le GLB par `fetch()` sur une URL `blob:` créée par la page. Sans ça, la scène échouait en production (l'image de repli restait affichée).
- **`optimizeDeps.exclude: ['three']`** dans `vite.config.js` : pré-bundlé dans `.vite/deps`, `DRACOLoader` ne trouvait plus son décodeur en dev (réponse HTML à la place du JS). Le build n'était pas concerné.
- **Sources hors dépôt** : la photo détourée pleine définition (10,8 Mo) et `montagne-projection.blend` restent dans `~/Downloads`. Le GLB public contient déjà la photo à 2560 px.

### Écarts
- ~~**Contraste du mot en terracotta**~~ : réglé le jour même, voir l'entrée « Hero : terracotta clair pour le mot en italique ».

### Commandes utiles
- Refaire le modèle depuis une photo (dossier de travail au choix) :
  `uv run --with numpy --with pillow --with scipy python -I resources/3d/pipeline/sky.py photo.jpg montagne-detouree.png`
  puis `bleed.py montagne-detouree.png`, `depth.py montagne-detouree.png depth.npz` (les masques de plans sont tracés pour cette photo),
  puis `blender --background --factory-startup --python resources/3d/pipeline/build_blender.py -- montagne-detouree.png depth.npz resources/3d/montagne.glb`
  et `fallback.py montagne-detouree.png public/3d`.

---

## 2026-12-10 — Phase 5 : 3D

### Fait
- **Relief (Blender via MCP)** : massif inspiré de la photo de la Brenta fournie par Yann (dôme central, épaule à gauche, dix campaniles irréguliers à droite, éboulis, plateau rocheux au premier plan). Carte de hauteurs procédurale, 43 078 triangles, couleurs peintes sur les sommets (encre → roche → taupe → sable, crème sur les replats). Captures validées par Yann avant l'export. `resources/3d/relief.glb` (Draco, 185 Ko) et le `.blend` source.
- **Hero three.js** (`hero-3d.js`) : la section s'épingle pendant 120 % de la hauteur d'écran ; la caméra suit une courbe CatmullRom (du ras du lac, face au massif, jusqu'à une vue de trois quarts en surplomb) avec `scrub: 1`. Le titre HTML reste par-dessus et s'efface dans la seconde moitié du trajet.
- **Lac** : plan miroir (`Reflector`) avec un shader qui assombrit le reflet, le ride à peine et le fond dans la brume. Ajouté à la demande de Yann, comme sur sa photo.
- **Image de repli** : `public/3d/relief-fallback.webp` (1920 × 1080, 26 Ko) et `-portrait.webp` (900 × 1600, 15 Ko), capturées depuis la scène three.js elle-même pour que le fondu canvas ↔ image soit invisible. Dans le HTML avec `fetchpriority="high"` : c'est l'élément LCP et la version mouvement réduit.
- **Galerie WebGL** (commit précédent) : plans alignés sur la grille HTML, courbure selon la vitesse de défilement, onde au clic avant l'ouverture de la visionneuse.
- **Rendu à la demande** : la scène du hero ne se redessine que si la caméra bouge ou si la taille change ; pause hors écran et onglet caché.

### Vérifications
| Critère | Résultat |
|---|---|
| Aucun three.js sans 3D | ✅ Page projet : aucun fichier three / hero-3d / gallery-webgl / .glb, aucun canvas. |
| LCP < 2,5 s en 4G | ✅ 1,69 s (Chrome, « Slow 4G », CPU ×4, mobile 412 × 915). CLS 0,00. Serveur PHP local : à refaire sur Hostinger. |
| Mouvement réduit | ✅ Émulé (`matchMedia` forcé) : pas de classe `.motion`, image fixe affichée, aucun fichier 3D chargé. |
| Fluidité | ✅ 60 fps pendant le trajet caméra (1440 × 900), aucune image au-delà de 17,5 ms. |
| Triangles / poids | ✅ 43 078 triangles, GLB 185 Ko. |
| Tests unitaires | ✅ 31 tests passent. |

### Décisions
- **Ton dérivé `#7A6D63`** (roche des parois, entre `--c-taupe` et `--c-muted`) et `#2B2629` (pied du relief, proche de `--c-ink`), utilisés seulement dans les couleurs de sommet du modèle. Signalés ici parce qu'ils ne sont pas dans le design system.
- **CSP** : `'wasm-unsafe-eval'` (compilation WebAssembly seulement, pas `eval()`) et `worker-src 'self' blob:`, nécessaires au décodeur Draco de three.js qui tourne dans un worker.
- **Décodeur Draco** : three.js 0.187 le déclare avec `new URL(…, import.meta.url)`, Vite le copie donc dans le build. Rien à configurer.
- **Images de repli dans `public/3d/`** et non `resources/3d/` comme prévu au cadrage : elles sont servies telles quelles dans le HTML, sans passer par Vite.
- **Caméra à distance du massif** : de trop près, la carte de hauteurs paraît molle (pas de surplomb possible).

### Écarts
- Le build contient aussi les variantes du décodeur Draco que la scène n'utilise pas (`draco_decoder.js`, environ 1 Mo en tout) : elles ne sont jamais téléchargées par les visiteurs, mais alourdissent le zip de déploiement.
- three.js pèse 144 Ko gzip (partagé entre le hero et la galerie).
- L'addon Blender MCP est en retard (protocole 15, attendu 19) : `uvx mcp-for-blender install-addon` pour le mettre à jour.

### Commandes utiles
- Retoucher le relief : ouvrir `resources/3d/relief.blend`, puis exporter en glTF binaire avec la compression Draco (couleurs de sommet actives, sans UV).
- Recapturer les images de repli : charger l'accueil en 1920 × 1080 puis en 900 × 1600, masquer l'en-tête et le titre, capture, `cwebp -q 72 -m 6`.

---

## 2026-12-10 — Phase 4 : mouvement et effets signature

### Fait
- **Chargement conditionnel** : un petit script du `<head>` pose la classe `.motion` seulement si le visiteur n'a pas demandé à réduire les animations. `front.js` importe alors à la demande `motion.js`, `letter-roll.js` et `cursor.js` (GSAP + ScrollTrigger + SplitText + Lenis, environ 56 Ko gzip). En mouvement réduit, aucun de ces fichiers n'est téléchargé.
- **Défilement fluide** : Lenis (`lerp 0.1`) branché sur l'horloge de GSAP pour que ScrollTrigger lise la même position. Il s'arrête quand la visionneuse ou le menu mobile est ouvert, et gère les ancres (`#a-propos`).
- **Apparitions** (attribut `data-reveal` dans les gabarits) : titres découpés en lignes masquées (110 % → 0, 0,06 s entre les lignes, `expo.out`) ; blocs de texte et liens qui montent de 24 px ; grilles (photos, cartes) par vagues de 80 ms ; photos en rideau + dézoom 1,15 → 1 (option `reveal` de `Picture::render`) ; bandes N&B qui se lèvent l'une après l'autre.
- **Roll des lettres** sur la navigation et les liens d'action : lettres doublées, 400 ms, 20 ms par lettre, `--ease-out`. Souris seulement. Le lien reçoit son texte en `aria-label`, les lettres sont `aria-hidden`. Le retard de chaque lettre passe par le CSSOM (`style.setProperty`), autorisé par la CSP.
- **Grille du nom** : la photo glisse de −8 % à +8 % pendant le défilement, la grille de mots reste fixe.
- **Curseur** : anneau qui suit la souris et grossit au-dessus de ce qui se clique. Le curseur du système reste affiché. Absent au tactile, en mouvement réduit et en mode contraste forcé.
- **Transitions de page** (View Transitions entre documents) : l'ancienne page s'efface en remontant, la nouvelle s'ouvre en rideau du bas vers le haut (`--ease-inout`, `--dur-page`). L'en-tête reste en place. `<link rel="expect" href="#contenu" blocking="render">` attend le contenu principal.
- **Visionneuse** : fondu + léger zoom à l'ouverture et à la fermeture (`@starting-style`, `transition-behavior: allow-discrete`). Repli `data-closing` pour Safari et Firefox. Échap et le bouton Fermer passent par la fermeture animée.

### Vérifications
| Critère | Résultat |
|---|---|
| 60 fps | ✅ 60,0 fps mesurés pendant un défilement de toute l'accueil (Chrome, fenêtre 1440 × 900), aucune image au-delà de 19 ms. À refaire sur le MacBook Air M3 avec l'onglet Performance. |
| Contenu jamais bloqué | ✅ Après défilement complet, aucun élément `data-reveal` ne reste transparent (bureau et mobile). Un élément atteint au clavier avant son apparition s'affiche tout de suite. Sans script, `.motion` est retiré au bout de 3 s. |
| Lecteurs d'écran | ✅ Titres découpés lus d'un bloc (`aria-label`), liens « roll » lus normalement (« Accueil »). |
| Visionneuse | ✅ Fondu + zoom mesurés pendant l'ouverture, défilement bloqué pendant l'ouverture, focus rendu à la vignette. |
| Transitions de page | ✅ Rideau visible entre deux pages, plus d'erreur console (voir Décisions). |
| Mobile 375 px | ✅ Pas de roll, pas de curseur, pas de débordement horizontal, toutes les apparitions terminées. |
| Mouvement réduit | ⚠️ Vérifié dans le code, pas émulé dans le navigateur : pas de classe `.motion`, aucun fichier de mouvement chargé, `@view-transition { navigation: none }`, transitions CSS à 200 ms. À tester dans Réglages système > Accessibilité > Écran > Réduire les animations. |
| Détecteur impeccable | ✅ 0 défaut sur les nouveaux fichiers. |
| Tests unitaires | ✅ 31 tests passent. |

### Décisions
- **Script de la classe `.motion` placé après la feuille de style.** Modifier `<html>` avant le chargement du CSS faisait recalculer les styles sans la règle `@view-transition`, et Chrome annulait la transition (« ViewTransition opt-in disabled »).
- **Curseur du système conservé**, l'anneau s'ajoute par-dessus : masquer le curseur gênerait les personnes qui l'ont grossi ou contrasté.
- **SplitText** (plugin GSAP, gratuit depuis la 3.13) plutôt qu'un découpage maison : il recoupe les lignes au redimensionnement et garde le texte lisible par les lecteurs d'écran.
- **Attente à `opacity: 0`**, jamais `visibility: hidden`, pour que les éléments restent atteignables au clavier.

### Écarts
- Le critère « 60 fps sur MacBook Air M3 » est mesuré sur la machine de développement, pas sur un Air M3.
- Firefox ne gère pas encore les transitions entre documents : la navigation y reste instantanée.
- Un seul commit pour la phase : les sous-étapes partagent `front.js`, `front.php` et les gabarits.

### Commandes utiles
- `npm run build` puis recharger : les modules de mouvement sont dans `public/build/assets/motion-*.js`.
- Pour tester le mouvement réduit dans Chrome : DevTools > ⋮ > More tools > Rendering > « Emulate CSS media feature prefers-reduced-motion ».

---

## 2026-12-10 — Phase 3 : structure et contenu du site public

### Fait
- **Socle** : `FrontController` (redirection 301 si le slug ne correspond pas, hreflang des seules langues traduites, 404), `Picture` (`<picture>` AVIF + WebP, srcset 640/1280/2400, `sizes`, largeur/hauteur fixes, couleur de fond pendant le chargement), layout avec canonical, hreflang + x-default, Open Graph, Twitter card, JSON-LD.
- **Pages** : accueil (7 sections de V4, version statique des effets), Nous, galerie (index + 6 catégories en grille justifiée + visionneuse `<dialog>`), projets (liste + récit + série), blog (liste paginée par 9, filtre par tag, article), contact, mentions légales, confidentialité.
- **SEO** : `/sitemap.xml` dynamique (35 URL en local, alternates par langue), `/robots.txt`, JSON-LD `WebSite`, `ImageGallery`, `CreativeWork`, `BlogPosting`.
- **Contenu non traduit** : le texte français s'affiche (repli) avec `lang="fr"` sur le bloc, pour que les lecteurs d'écran le prononcent correctement. `Section::content()` renvoie maintenant `translated`.

### Vérifications
| Critère | Résultat |
|---|---|
| Toutes les URL du sitemap | ✅ 35/35 en 200. Slug inconnu → 404, `?page=99` → 404. |
| Erreurs console | ✅ Aucune sur les 10 gabarits (seules erreurs vues : celles provoquées exprès pendant les tests). |
| Débordement horizontal | ✅ Aucun à 1440 px, 800 px et 390 px. |
| Clavier | ✅ Visionneuse : flèches, Échap, focus rendu à la vignette affichée en dernier. Bandes N&B : contour visible au focus, la bande s'élargit. Formulaire : résumé d'erreurs focalisé, liens vers les champs. |
| Formulaire sans JS | ✅ Envoi valide → 303 vers `?sent=1`, message en base. Origine étrangère → 403. Jeton falsifié → « formulaire expiré ». Envoi en moins de 3 s ou pot de miel rempli → faux succès, rien enregistré. |
| CSP | ✅ Couleurs d'attente des photos appliquées via le `<style nonce>` (aucun attribut `style=""`). |
| Détecteur impeccable | ✅ 0 défaut (1 corrigé : bordure latérale épaisse sur les messages). |
| Tests unitaires | ✅ 31 tests passent. |

### Décisions (à valider)
- **CSP du site public** : `style-src 'self' 'nonce-…'`. Les couleurs d'attente et les formats des photos sont écrits par PHP dans une seule balise `<style>` signée du nonce (les attributs `style=""` sont bloqués par la CSP).
- **Contact sans cookie** : pas de jeton CSRF en session (le site public ne pose aucun cookie). À la place : jeton signé HMAC (APP_KEY) qui expire après 2 h, contrôle de l'en-tête `Origin`, pot de miel, délai minimal de 3 s, 5 messages par heure et par IP hachée. Limite : la page `?sent=1` s'affiche pour qui tape l'URL (sans conséquence, elle est en `noindex`).
- **Photos sans description française** : jamais affichées sur le site public (règle d'accessibilité : pas d'image porteuse de sens sans `alt`).
- **« Projets » dans la navigation** (réponse Q4) : 6 entrées au lieu de 5 sur la maquette.
- **Pages de tag et pages 2+ du blog** en `noindex` : utiles pour naviguer, en double pour les moteurs.
- **Hero** : fond encre uni en attendant la scène 3D (phase 5).

### Écarts et conflits signalés
- Les règles « maison » du skill `design-taste-frontend` (pas de petits libellés en capitales, pas de crème + terracotta, pas de mot en italique dans un titre) contredisent `design-system.md`. Le design system l'emporte (source n° 1). Son inspecteur automatique n'a pas été lancé pour cette raison ; vérification faite à l'œil dans le navigateur, aux trois largeurs.
- Pas de PRODUCT.md : impeccable a travaillé à partir du prompt et du design system.
- Une version plus récente d'impeccable (4.13.2) existe.

### Reste à faire par Yann
- [ ] Écrire dans le BO les textes marqués `[À REMPLIR]` (page Nous, mentions légales, confidentialité, contact).
- [ ] Ajouter une description française à chaque photo importée, sinon elle reste invisible sur le site.

### Commandes utiles
```bash
curl -s http://127.0.0.1:8000/sitemap.xml | grep -c '<loc>'   # nombre d'URL du sitemap
vendor/bin/phpunit                                            # tests unitaires
```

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
