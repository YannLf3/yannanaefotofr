# Inventaire des textes — transcription des maquettes

> Source : maquette **V4** (`maquettes/V4.png`), recoupée avec **menu-lang** (`maquettes/menu-lang.png`) : textes identiques.
> Transcription mot pour mot, typographie française conservée (espaces, tirets cadratins, apostrophes).
> Ces textes alimentent les **seeds** (phase 2). EN et ES : `[À REMPLIR]`, sauf la citation (traduite ci-dessous).

**Où vit chaque texte**
- **Section** (`sections` / `section_translations`) : éditable dans le BO, onglet par langue.
- **Contenu** (projets, catégories) : éditable dans le BO.
- **Interface** (`resources/lang/{fr,en,es}.php`) : libellé fixe, c'est de la forme, modifié dans le code.
- `*mot*` = mot mis en valeur (italique Cormorant, couleur d'accent).
- ~~barré~~ = présent dans la maquette mais supprimé par un écart déjà tranché.

---

## Header

| Élément | Texte FR | Stockage |
|---|---|---|
| Logo — nom | À Travers Nos Yeux | section `global.brand` → `name` |
| Logo — baseline | PHOTOGRAPHES AMATEURS | section `global.brand` → `tagline` |
| Nav | ACCUEIL · NOUS · GALERIE · CONTACT | interface `nav.*` (+ entrée blog selon Q4) |
| Bouton langue (fermé) | FR ▾ | interface (code de langue depuis la config) |
| Menu ouvert | FR · ES · EN · ~~IT~~ · X | interface ; libellé accessible du « X » : « Fermer le menu des langues » |

## Hero (scène 3D, texte HTML par-dessus)

| Élément | Texte FR | Stockage |
|---|---|---|
| Surtitre | VERCORS — DOLOMITES — MER | `home.hero` → `kicker` |
| Titre | Couple *photographe* amateur. | `home.hero` → `title` |
| Indication | DÉFILER POUR DÉCOUVRIR | `home.hero` → `scroll_hint` |

Note : la coquille « Vercore » signalée dans le prompt n'apparaît pas dans les maquettes.

## Grille du nom (absente des maquettes, ajoutée après le hero)

| Élément | Texte FR | Stockage |
|---|---|---|
| Texte répété | À Travers Nos Yeux | repris de `global.brand` → `name` |
| Photo plein écran | — | `home.name_grid` → `photo_id` (choisie dans le BO) |

## À propos de nous

| Élément | Texte FR | Stockage |
|---|---|---|
| Titre | À propos de nous | `home.about` → `title` |
| Paragraphe d'accroche (corps plus grand) | Nous sommes deux photographes amateurs de 19 et 17 ans, un appareil en main et une envie folle de capturer le monde qui nous entoure. | `home.about` → `lead` |
| Paragraphe 2 | Des cimes vertigineuses des Dolomites aux sentiers escarpés du Vercors, des images de Venise jusqu'aux rues animées de nos villes — chaque cadre est pour nous une nouvelle façon de voir. La photographie, c'est notre langage commun. | `home.about` → `body` (1er paragraphe) |
| Paragraphe 3 | Pas de prise de vue parfaite, juste des instants vrais. Chaque photo raconte une histoire, chaque lumière nous surprend. | `home.about` → `body` (2e paragraphe) |
| Lien | VOIR NOTRE GALERIE → | `home.about` → `link_label` (cible fixe : index galerie) |
| Photo encadrée | (appareil photo, image d'exemple Unsplash) | `home.about` → `photo_id` |

## Galerie (bandes N&B)

| Élément | Texte FR | Stockage |
|---|---|---|
| Titre | Galerie | `home.gallery` → `title` |
| Catégorie 1 | Montagne | `category_translations.name` |
| Catégorie 2 | Nature | idem |
| Catégorie 3 | Ville | idem |
| Catégorie 4 | Monuments | idem |
| Catégorie 5 | Animaux | idem |
| Catégorie 6 | Littoral | idem |

## Citation (fond `--c-steel`)

| Langue | Texte | Auteur |
|---|---|---|
| FR | Une bonne photographie consiste à savoir capturer la profondeur des sentiments, pas la profondeur du champ. | Peter Adams |
| EN | Good photography is about capturing the depth of feeling, not the depth of field. | Peter Adams |
| ES | Una buena fotografía consiste en saber capturar la profundidad de los sentimientos, no la profundidad de campo. | Peter Adams |

Stockage : `home.quote` → `text`, `author`. Le tiret « — » devant l'auteur et les guillemets décoratifs relèvent de la forme (ajoutés par la vue).
Note EN : la version anglaise la plus souvent citée est « Great photography is about depth of feeling, not depth of field. » Ma traduction reste fidèle au texte FR ; Yann choisit.

## Nos projets

| Élément | Texte FR | Stockage |
|---|---|---|
| Titre de section | Nos projets | `home.projects` → `title` |

| # | Catégorie affichée | Titre | Résumé |
|---|---|---|---|
| 1 | REPORTAGE | Reportage Professionnel | Couverture photographique d'événements corporate et culturels en région Auvergne-Rhône-Alpes. |
| 2 | PAYSAGE | Paysages des Dolomites | Un voyage photographique de deux semaines au cœur des Alpes italiennes, entre lumières dorées et sommets escarpés. |
| 3 | STREET | Portraits Urbains | Série de portraits réalisés dans les rues de Lyon, Valence et Paris. L'humain au cœur du cadre. |
| 4 | FAUNE | Faune Sauvage du Vercors | À l'affût dans les forêts du Vercors pour immortaliser renards, chamois et rapaces dans leur habitat naturel. |

Stockage : `project_translations` (`category_label`, `title`, `summary`). Les capitales sont appliquées par CSS : on stocke « Reportage », pas « REPORTAGE ». Récit (`story`) : `[À REMPLIR]`.

## Soutenez notre travail (fond photo N&B, carte `--c-steel`)

| Élément | Texte FR | Stockage |
|---|---|---|
| Icône | cœur (SVG, couleur de la palette) | forme |
| Titre | Soutenez Notre Travail | `home.donate` → `title` |
| Paragraphe | Si vous appréciez nos créations et souhaitez nous aider à continuer de créer des contenus de qualité, votre soutien nous touche profondément. Chaque contribution, petite ou grande, fait une vraie différence. | `home.donate` → `body` |
| ~~Montants~~ | ~~5 € · 10 € · 25 € · 100 €~~ | supprimé |
| ~~Champ libre~~ | ~~OU ENTREZ UN MONTANT PERSONNALISÉ / Montant en €~~ | supprimé |
| Avantage 1 | Accès aux tirages numériques haute qualité | `home.donate` → `perk_1` |
| Avantage 2 | Permettez-nous de continuer à créer du contenu de qualité (Q10 ; maquette : « Continuez à vivre du contenu de qualité ») | `home.donate` → `perk_2` |
| Avantage 3 | Suivez nos aventures photographiques en temps réel | `home.donate` → `perk_3` |
| Bouton | ~~Soutenir notre projet~~ → **Soutenir sur Patreon** | `home.donate` → `button_label` |
| Mention lien externe | (s'ouvre dans un nouvel onglet) | interface `a11y.external_link` + icône ↗ |
| Note | Merci du fond du cœur pour votre générosité | `home.donate` → `footnote` |
| Lien | https://patreon.com/YannLf3 | `settings.donation_url` |
| Photo de fond | (banc enneigé N&B, image d'exemple) | `home.donate` → `photo_id` (filtre N&B appliqué par CSS) |

## Footer

| Élément | Texte FR | Stockage |
|---|---|---|
| Nom | À Travers Nos Yeux | `global.brand` → `name` |
| Baseline | PHOTOGRAPHES AMATEURS — FRANCE | `global.brand` → `footer_tagline` |
| Réseaux (libellés) | FACEBOOK · X / TWITTER · INSTAGRAM | interface `social.*` |
| Réseaux (liens) | `[À REMPLIR]` ×3 | `settings.social_facebook`, `social_x`, `social_instagram` (lien masqué si vide) |
| Copyright | © {année} À Travers Nos Yeux. Tous droits réservés. | interface `footer.copyright`, année calculée, nom repris de `global.brand` |
| ~~Crédit~~ | ~~Photos par Unsplash.~~ | supprimé |
| Liens légaux (ajout) | Mentions légales · Confidentialité | interface `footer.legal`, `footer.privacy` |

## Pages sans maquette (contenus `[À REMPLIR]`)

| Page | Sections prévues |
|---|---|
| Nous | `about.intro` (grille du nom + texte), `about.yann` (photo + bio), `about.anae` (photo + bio), structure selon Q9 |
| Galerie (index) | titre + chapô (`gallery.index`) |
| Catégories | `category_translations.intro` ×6 |
| Blog | aucun article de départ |
| Contact | titre + texte d'intro (`contact.intro`) ; libellés du formulaire en interface |
| Mentions légales | éditeur, hébergeur (Hostinger International Ltd.), propriété des photos (Q11) |
| Confidentialité | mesure d'audience anonyme maison, formulaire de contact (finalité, durée de conservation), lien sortant vers Patreon, droits RGPD (Q11) |

## Textes d'interface (fichiers de langue, liste non exhaustive)
Nav, « Aller au contenu », « Fermer », « Photo suivante / précédente », libellés et erreurs du formulaire de contact, message de confirmation d'envoi, « Lire la suite », « Tous les articles », « Filtrer par tag », pagination, page 404, mention « s'ouvre dans un nouvel onglet ». Tous rédigés en phase 1-3, en FR. EN et ES seront traduits dans les fichiers de langue (c'est de la forme, pas du contenu éditorial).
