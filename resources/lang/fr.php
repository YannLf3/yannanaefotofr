<?php

declare(strict_types=1);

/*
 * Textes d'INTERFACE en français (la forme). Les contenus éditoriaux (le fond)
 * sont en base et s'éditent dans le back office.
 * « :nom » = paramètre remplacé à l'affichage.
 */
return [
    // Segments d'URL traduits : uniquement [a-z0-9-] (vérifié par I18n::segment)
    'routes' => [
        'about'    => 'nous',
        'gallery'  => 'galerie',
        'projects' => 'projets',
        'blog'     => 'blog',
        'tag'      => 'tag',
        'contact'  => 'contact',
        'legal'    => 'mentions-legales',
        'privacy'  => 'confidentialite',
    ],

    // Phase 2 : nom et baselines passeront dans la section éditable « global.brand ».
    'brand' => [
        'name'           => 'À Travers Nos Yeux',
        'tagline'        => 'Photographes amateurs',
        'footer_tagline' => 'Photographes amateurs — France',
        'home_link'      => 'À Travers Nos Yeux, retour à l’accueil',
    ],

    'nav' => [
        'label'    => 'Navigation principale',
        'menu'     => 'Menu',
        'home'     => 'Accueil',
        'about'    => 'Nous',
        'gallery'  => 'Galerie',
        'projects' => 'Projets',
        'blog'     => 'Blog',
        'contact'  => 'Contact',
    ],

    'lang_menu' => [
        'button' => 'Choisir la langue (langue actuelle : :lang)',
        'close'  => 'Fermer le menu des langues',
        'list'   => 'Langues disponibles',
    ],

    'a11y' => [
        'skip_to_content' => 'Aller au contenu',
        'external_link'   => '(s’ouvre dans un nouvel onglet)',
    ],

    'footer' => [
        'copyright' => '© :year :name. Tous droits réservés.',
        'legal'     => 'Mentions légales',
        'privacy'   => 'Confidentialité',
        'social'    => 'Réseaux sociaux',
        'legal_nav' => 'Informations légales',
    ],

    'social' => [
        'facebook'  => 'Facebook',
        'x'         => 'X / Twitter',
        'instagram' => 'Instagram',
    ],

    'placeholder' => [
        'soon' => 'Cette page arrive bientôt.',
    ],

    'errors' => [
        '404_title' => 'Page introuvable',
        '404_text'  => 'Cette page n’existe pas ou a été déplacée.',
        '500_title' => 'Une erreur est survenue',
        '500_text'  => 'Le problème a été enregistré. Réessayez dans quelques instants.',
        '503_title' => 'Site momentanément indisponible',
        '503_text'  => 'Nous revenons très vite. Réessayez dans quelques minutes.',
        'back_home' => 'Retour à l’accueil',
    ],
];
