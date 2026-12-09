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
        'contact_email'    => '',
        'social_facebook'  => '',
        'social_x'         => '',
        'social_instagram' => '',
    ],

    // code, position, nom FR, slug FR
    'categories' => [
        ['montagne', 1, 'Montagne', 'montagne'],
        ['nature', 2, 'Nature', 'nature'],
        ['ville', 3, 'Ville', 'ville'],
        ['monuments', 4, 'Monuments', 'monuments'],
        ['animaux', 5, 'Animaux', 'animaux'],
        ['littoral', 6, 'Littoral', 'littoral'],
    ],

    'sections' => [
        'global.brand' => ['fr' => [
            'name'           => 'À Travers Nos Yeux',
            'tagline'        => 'Photographes amateurs',
            'footer_tagline' => 'Photographes amateurs — France',
        ]],
        'home.hero' => ['fr' => [
            'kicker'      => 'Vercors — Dolomites — Mer',
            'title'       => 'Couple *photographe* amateur.',
            'scroll_hint' => 'Défiler pour découvrir',
        ]],
        'home.about' => ['fr' => [
            'title'      => 'À propos de nous',
            'lead'       => 'Nous sommes deux photographes amateurs de 19 et 17 ans, un appareil en main et une envie folle de capturer le monde qui nous entoure.',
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
            'title'        => 'Soutenez Notre Travail',
            'body'         => 'Si vous appréciez nos créations et souhaitez nous aider à continuer de créer des contenus de qualité, votre soutien nous touche profondément. Chaque contribution, petite ou grande, fait une vraie différence.',
            'perk_1'       => 'Accès aux tirages numériques haute qualité',
            'perk_2'       => 'Permettez-nous de continuer à créer du contenu de qualité',
            'perk_3'       => 'Suivez nos aventures photographiques en temps réel',
            'button_label' => 'Soutenir sur Patreon',
            'footnote'     => 'Merci du fond du cœur pour votre générosité',
        ]],
        'about.intro'   => ['fr' => ['title' => A_REMPLIR, 'body' => A_REMPLIR]],
        'about.yann'    => ['fr' => ['name' => 'Yann', 'body' => A_REMPLIR]],
        'about.anae'    => ['fr' => ['name' => 'Anaé', 'body' => A_REMPLIR]],
        'gallery.index' => ['fr' => ['title' => 'Galerie', 'intro' => '']],
        'contact.intro' => ['fr' => ['title' => 'Contact', 'body' => '']],
        'legal.notice'  => ['fr' => ['body' => A_REMPLIR]],
        'legal.privacy' => ['fr' => ['body' => A_REMPLIR]],
    ],

    // position, statut, slug FR, étiquette, titre, résumé (V4, section « Nos projets »)
    'projects' => [
        [0, 'published', 'reportage-professionnel', 'Reportage', 'Reportage Professionnel',
            'Couverture photographique d’événements corporate et culturels en région Auvergne-Rhône-Alpes.'],
        [1, 'published', 'paysages-des-dolomites', 'Paysage', 'Paysages des Dolomites',
            'Un voyage photographique de deux semaines au cœur des Alpes italiennes, entre lumières dorées et sommets escarpés.'],
        [2, 'published', 'portraits-urbains', 'Street', 'Portraits Urbains',
            'Série de portraits réalisés dans les rues de Lyon, Valence et Paris. L’humain au cœur du cadre.'],
        [3, 'published', 'faune-sauvage-du-vercors', 'Faune', 'Faune Sauvage du Vercors',
            'À l’affût dans les forêts du Vercors pour immortaliser renards, chamois et rapaces dans leur habitat naturel.'],
    ],
];
