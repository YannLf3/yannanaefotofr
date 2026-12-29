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
        'home_link'      => ':name :tagline, retour à l’accueil', // reprend le texte visible (WCAG 2.5.3)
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
        'button' => ':code, choisir la langue (langue actuelle : :lang)',
        'close'  => 'Fermer le menu des langues',
        'list'   => 'Langues disponibles',
    ],

    'a11y' => [
        'skip_to_content' => 'Aller au contenu',
        'external_link'   => '(s’ouvre dans un nouvel onglet)',
    ],

    'footer' => [
        'about'     => 'À propos',
        'nav'       => 'Plan du site',
        'copyright' => '© :year :name. Tous droits réservés.',
        'legal'     => 'Mentions légales',
        'privacy'   => 'Confidentialité',
        'legal_description'   => 'Mentions légales de :name : éditeur du site, hébergeur, droits sur les photographies et crédits.',
        'privacy_description' => 'Confidentialité sur :name : données du formulaire de contact, mesure d’audience sans cookie ni adresse IP, et vos droits.',
        'social'    => 'Réseaux sociaux',
        'legal_nav' => 'Informations légales',
    ],

    'social' => [
        'facebook'  => 'Facebook',
        'x'         => 'X / Twitter',
        'instagram' => 'Instagram',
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
    'home' => [
        'meta_title'    => 'Photos des Dolomites et de l’Indre',
        'description'    => 'Photographies d’Anaé et Yann, photographes amateurs : Dolomites de Brenta, Trentin, Châteauroux, Limoges et l’Indre. Montagne, nature, villes, portraits.',
        'gallery_intro'  => 'Sept thèmes, sept bandes : survolez ou parcourez-les au clavier.',
        'photo_count'    => ':count photo|:count photos',
        'projects_all'   => 'Tous nos projets',
        'donate_icon'    => 'Soutien',
    ],

    'gallery' => [
        'meta_title'  => 'Galerie photo : montagne, villes, portraits',
        'full_size'   => 'Voir en grand',
        'title'       => 'Galerie',
        'empty'       => 'Les photos de cette catégorie arrivent bientôt.',
        'all'         => 'Toutes les catégories',
        'others'      => 'Les autres catégories',
        'open'        => 'Agrandir la photo',
        'description' => 'Les photos d’Anaé et Yann, classées en sept thèmes : montagne, nature, ville, monuments, animaux, littoral et portraits.',
        'category_description' => ':name : une sélection de photos d’Anaé et Yann, photographes amateurs. Cliquez sur une image pour la voir en grand.',
    ],

    'lightbox' => [
        'page'     => 'Page de la photo',
        'label'    => 'Visionneuse de photos',
        'close'    => 'Fermer la visionneuse',
        'prev'     => 'Photo précédente',
        'next'     => 'Photo suivante',
        'position' => 'Photo :n sur :total',
    ],

    'projects' => [
        'title'   => 'Nos projets',
        'description' => 'Nos séries photo au long cours, par Anaé et Yann : le récit de chaque projet et ses images, du reportage aux paysages.',
        'empty'   => 'Aucun projet publié pour le moment.',
        'series'  => 'La série',
        'all'     => 'Tous les projets',
        'next'    => 'Projet suivant',
    ],

    'blog' => [
        'gallery'    => 'En images',
        'title'      => 'Blog',
        'intro'      => 'Carnets de sorties, coulisses des prises de vue et matériel.',
        'description' => 'Le blog d’Anaé et Yann, photographes amateurs : carnets de sorties, coulisses des prises de vue et matériel photo.',
        'empty'      => 'Aucun article publié pour le moment.',
        'empty_tag'  => 'Aucun article avec ce tag pour le moment.',
        'tag_title'  => 'Articles : :tag',
        'all'        => 'Tous les articles',
        'filter'     => 'Filtrer par tag',
        'read'       => 'Lire l’article',
        'published'  => 'Publié le :date',
        'back'       => 'Retour au blog',
        'tags'       => 'Tags de l’article',
    ],

    'pagination' => [
        'label' => 'Pages',
        'prev'  => 'Page précédente',
        'next'  => 'Page suivante',
        'page'  => 'Page :n sur :total',
    ],

    'contact' => [
        'description'  => 'Écrire à Anaé et Yann, photographes amateurs : une question sur une photo, un projet ou le site ? Le formulaire de contact est ici.',
        'name'         => 'Votre nom',
        'email'        => 'Votre adresse e-mail',
        'email_help'   => 'Pour vous répondre, rien d’autre.',
        'message'      => 'Votre message',
        'required'     => 'obligatoire',
        'send'         => 'Envoyer le message',
        'honeypot'     => 'Laissez ce champ vide',
        'sent_title'   => 'Message envoyé',
        'sent'         => 'Merci, nous avons bien reçu votre message. Nous vous répondrons par e-mail.',
        'errors_title' => 'Le message n’est pas parti. Corrigez ce qui suit :',
        'error_name'   => 'Indiquez votre nom (120 caractères au maximum).',
        'error_email'  => 'Indiquez une adresse e-mail complète, par exemple nom@exemple.fr.',
        'error_message' => 'Écrivez un message de 10 à 5 000 caractères.',
        'error_expired' => 'Le formulaire a expiré. Vérifiez votre message, puis envoyez-le à nouveau.',
        'error_rate'   => 'Trop de messages sont partis depuis votre connexion. Réessayez dans une heure.',
        'privacy'      => 'Vos coordonnées servent seulement à vous répondre et sont effacées après 12 mois.',
        'privacy_link' => 'Lire la politique de confidentialité',
        'direct'       => 'Vous préférez écrire directement ?',
    ],

    'about' => [
        'meta_title'  => 'Anaé et Yann, photographes amateurs',
        'title'       => 'Nous',
        'description' => 'Anaé et Yann, deux photographes amateurs : qui nous sommes et comment nous photographions.',
    ],
];
