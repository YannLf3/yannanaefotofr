<?php

declare(strict_types=1);

/*
 * Contenu de départ, transcrit de la maquette V4 (docs/INVENTAIRE-TEXTES.md).
 *
 * Décision Q6 : seul le FRANÇAIS est inséré (sauf la citation, traduite). Les autres
 * langues restent vides : le site affiche le français et le BO signale « à traduire ».
 * Ce qui n'existe pas dans la maquette vaut « [À REMPLIR] ».
 * Les capitales (« VERCORS — DOLOMITES — MER ») sont appliquées par CSS : on stocke
 * le texte en casse normale.
 */
const A_REMPLIR = '[À REMPLIR]';

return [
    'settings' => [
        'donation_url'     => 'https://patreon.com/YannLf3',
        'contact_email'    => 'yann.dev-web@ikmail.com',
        'social_facebook'  => '',
        'social_x'         => '',
        'social_instagram' => 'https://www.instagram.com/yannanaefotofr/',
    ],

    // code, position, nom FR, slug FR
    'categories' => [
        ['montagne', 1, 'Montagne', 'montagne'],
        ['nature', 2, 'Nature', 'nature'],
        ['ville', 3, 'Ville', 'ville'],
        ['monuments', 4, 'Monuments', 'monuments'],
        ['animaux', 5, 'Animaux', 'animaux'],
        ['littoral', 6, 'Littoral', 'littoral'],
        ['portraits', 7, 'Portraits', 'portraits'],
    ],

    'sections' => [
        'global.brand' => ['fr' => [
            'name'           => 'À Travers Nos Yeux',
            'tagline'        => 'Photographes amateurs',
            'footer_tagline' => 'Photographes amateurs — France',
        ]],
        'global.footer' => ['fr' => [
            'text'         => 'Nos voyages, nos montagnes et nos bords de mer, photographiés à deux.',
            'donate_label' => 'Soutenir notre travail',
            'credits'      => 'Photographies : Anaé et Yann. Site conçu et développé par Yann.',
        ]],
        'home.hero' => ['fr' => [
            'kicker'      => 'Vercors — Dolomites — Mer',
            'title'       => 'Couple *photographe* amateur.',
            'scroll_hint' => 'Défiler pour découvrir',
        ]],
        'home.about' => ['fr' => [
            'title'      => 'À propos de nous',
            'lead'       => 'Nous sommes deux photographes amateurs, un appareil en main et une envie folle de capturer le monde qui nous entoure.',
            'body'       => "Des cimes vertigineuses des Dolomites aux sentiers escarpés du Vercors, des images de Venise jusqu'aux rues animées de nos villes — chaque cadre est pour nous une nouvelle façon de voir. La photographie, c'est notre langage commun.\n\nPas de prise de vue parfaite, juste des instants vrais. Chaque photo raconte une histoire, chaque lumière nous surprend.",
            'link_label' => 'Voir notre galerie',
        ]],
        'home.gallery' => ['fr' => ['title' => 'Galerie']],
        'home.quote' => [
            'fr' => ['text' => 'Une bonne photographie consiste à savoir capturer la profondeur des sentiments, pas la profondeur du champ.', 'author' => 'Peter Adams'],
            'en' => ['text' => 'Good photography is about capturing the depth of feeling, not the depth of field.', 'author' => 'Peter Adams'],
            'es' => ['text' => 'Una buena fotografía consiste en saber capturar la profundidad de los sentimientos, no la profundidad de campo.', 'author' => 'Peter Adams'],
        ],
        'home.projects' => ['fr' => ['title' => 'Nos projets']],
        'home.donate' => ['fr' => [
            'title'        => 'Soutenez notre travail',
            'body'         => 'Si vous appréciez nos créations et souhaitez nous aider à continuer de créer des contenus de qualité, votre soutien nous touche profondément. Chaque contribution, petite ou grande, fait une vraie différence.',
            'perk_1'       => 'Accès aux tirages numériques haute qualité',
            'perk_2'       => 'Permettez-nous de continuer à créer du contenu de qualité',
            'perk_3'       => 'Suivez nos aventures photographiques en temps réel',
            'button_label' => 'Soutenir sur Patreon',
            'footnote'     => 'Merci du fond du cœur pour votre générosité',
        ]],
        // Premier jet rédigé pour Yann (« remplis vite fait »), à reprendre dans le BO.
        'about.intro'   => ['fr' => [
            'title' => 'Deux regards, *un* même monde',
            'body'  => "Nous sommes Anaé et Yann, un couple de photographes amateurs. Nous photographions ce qui nous entoure : les sommets des Dolomites, les sentiers du Vercors, les canaux de Venise et les rues de nos villes.\n\nCe site rassemble nos images, nos projets et le récit de nos sorties. Il grandit au fil de nos voyages.",
        ]],
        'about.yann'    => ['fr' => [
            'name' => 'Yann',
            'body' => "Étudiant en BUT MMI (métiers du multimédia et de l'internet) et développeur web indépendant, Yann passe autant de temps derrière un écran que derrière l'objectif.\n\nC'est lui qui a conçu et développé ce site.",
        ]],
        'about.anae'    => ['fr' => [
            'name' => 'Anaé',
            'body' => "Anaé est l'autre moitié d'« À Travers Nos Yeux ». Elle partage l'appareil photo, les randonnées et les voyages.\n\nChaque série de ce site est faite à deux.",
        ]],
        'gallery.index' => ['fr' => ['title' => 'Galerie', 'intro' => '']],
        'contact.intro' => ['fr' => ['title' => 'Contact', 'body' => '']],
        // Coordonnées données par Yann (10/12/2026). Mentions exigées par la LCEN (art. 6).
        'legal.notice'  => ['fr' => ['body' => <<<'TXT'
## Éditeur du site
Le site yannanaefoto.fr est édité par Yann LE FLOHIC, entrepreneur individuel (EI Yann LE FLOHIC).
Adresse : 89 route de Châteauroux, 36250 Saint-Maur, France
SIRET : 106 321 730 00017, immatriculé au Registre national des entreprises (RNE)
E-mail : yann.dev-web@ikmail.com
Téléphone : 06 46 13 31 35

Directeur de la publication : Yann LE FLOHIC.

## Hébergement et stockage des données
HOSTINGER INTERNATIONAL LIMITED
61 Lordou Vironos Street, 6023 Larnaca, Chypre
Téléphone : +370 645 03378
E-mail : compliance@hostinger.com
https://www.hostinger.fr

## Propriété intellectuelle
Les photographies et les textes de ce site sont la propriété d'Anaé et de Yann. Toute reproduction, même partielle, demande leur autorisation écrite.

## Droit à l'image
Si vous apparaissez sur une photographie et souhaitez son retrait, écrivez à yann.dev-web@ikmail.com : elle sera retirée.

## Données personnelles
La collecte et l'usage des données sont décrits dans la politique de confidentialité.

## Liens externes
Le bouton « Soutenir sur Patreon » mène au site Patreon, qui applique ses propres conditions et sa propre politique de confidentialité.
TXT]],
        'legal.privacy' => ['fr' => ['body' => <<<'TXT'
## Responsable du traitement
Yann LE FLOHIC (EI), 89 route de Châteauroux, 36250 Saint-Maur, France. Contact : yann.dev-web@ikmail.com.

## Formulaire de contact
Quand vous nous écrivez, nous enregistrons votre nom, votre adresse e-mail et votre message. Ils servent seulement à vous répondre. Ils sont lus dans l'espace d'administration du site, ne sont ni vendus ni communiqués à des tiers (seul notre hébergeur les stocke) et sont effacés automatiquement après 12 mois. Base légale : notre intérêt légitime à répondre aux personnes qui nous écrivent. Sans ces trois informations, nous ne pouvons pas vous répondre.

## Protection contre les abus
Pour limiter les envois automatisés et les essais de mots de passe, le site garde pendant 24 heures au plus une empreinte chiffrée de l'adresse IP, jamais l'adresse elle-même. Comme tout hébergeur, Hostinger tient aussi des journaux techniques qui contiennent les adresses IP, pour la sécurité du service. Base légale : notre intérêt légitime à protéger le site.

## Mesure d'audience
Le site compte ses visites sans cookie et sans outil tiers. La mesure d'audience n'enregistre aucune adresse IP. Nous gardons seulement la date, la page vue, la langue, le site d'où vous venez et le type d'appareil (ordinateur, tablette ou téléphone). Un identifiant anonyme, recalculé chaque jour puis impossible à reconstituer, permet de compter les visiteurs sans les reconnaître d'un jour à l'autre. Si votre navigateur envoie « Do Not Track » ou « Global Privacy Control », la visite n'est pas comptée. Les données détaillées sont effacées après 13 mois ; seuls des totaux anonymes sont gardés. Base légale : notre intérêt légitime à connaître la fréquentation du site.

## Cookies
Le site public ne dépose aucun cookie. Seul l'espace d'administration, réservé à Anaé et Yann, utilise un cookie de session nécessaire à la connexion.

## Hébergement
Le site est hébergé par Hostinger International Ltd (Chypre).

## Vos droits
Vous pouvez demander l'accès à vos données, leur correction, leur effacement ou la limitation de leur usage, et vous opposer à leur traitement, en écrivant à yann.dev-web@ikmail.com. Si vous estimez que vos droits ne sont pas respectés, vous pouvez saisir la CNIL (www.cnil.fr).
TXT]],
    ],

    // Textes d'exemple repris des maquettes : créés en BROUILLON, à réécrire puis publier dans le BO.
    // position, statut, slug FR, étiquette, titre, résumé (V4, section « Nos projets »)
    'projects' => [
        [0, 'draft', 'reportage-professionnel', 'Reportage', 'Reportage Professionnel',
            'Couverture photographique d’événements corporate et culturels en région Auvergne-Rhône-Alpes.'],
        [1, 'draft', 'paysages-des-dolomites', 'Paysage', 'Paysages des Dolomites',
            'Un voyage photographique de deux semaines au cœur des Alpes italiennes, entre lumières dorées et sommets escarpés.'],
        [2, 'draft', 'portraits-urbains', 'Street', 'Portraits Urbains',
            'Série de portraits réalisés dans les rues de Lyon, Valence et Paris. L’humain au cœur du cadre.'],
        [3, 'draft', 'faune-sauvage-du-vercors', 'Faune', 'Faune Sauvage du Vercors',
            'À l’affût dans les forêts du Vercors pour immortaliser renards, chamois et rapaces dans leur habitat naturel.'],
    ],
];
