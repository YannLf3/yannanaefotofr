<?php

declare(strict_types=1);

/*
 * Déclaration des blocs éditables (la FORME). Le contenu (le FOND) est en base,
 * table section_translations, un JSON par langue ne contenant QUE ces clés.
 *
 * Champs :
 *   type     text (une ligne) | textarea (plusieurs paragraphes, séparés par une ligne vide)
 *   max      longueur maximale
 *   required obligatoire en français
 *   em       autorise *un mot* entre astérisques → mis en valeur (italique) sur le site
 *   help     aide affichée sous le champ
 * photo : le bloc a une image choisie dans la médiathèque.
 */
return [
    'pages' => [
        'global'  => 'Éléments communs',
        'home'    => 'Accueil',
        'about'   => 'Page « Nous »',
        'gallery' => 'Galerie',
        'contact' => 'Contact',
        'legal'   => 'Pages légales',
    ],

    'sections' => [
        'global.brand' => [
            'page' => 'global', 'label' => 'Nom du site', 'photo' => false,
            'fields' => [
                'name'           => ['label' => 'Nom', 'type' => 'text', 'max' => 80, 'required' => true],
                'tagline'        => ['label' => 'Sous-titre (en-tête)', 'type' => 'text', 'max' => 80, 'required' => true],
                'footer_tagline' => ['label' => 'Sous-titre (pied de page)', 'type' => 'text', 'max' => 120, 'required' => true],
            ],
        ],
        'global.footer' => [
            'page' => 'global', 'label' => 'Pied de page', 'photo' => false,
            'fields' => [
                'text'         => ['label' => 'Petit texte sous le nom', 'type' => 'textarea', 'max' => 300, 'required' => false,
                                   'help' => 'Une ou deux phrases. Laissez vide pour ne rien afficher.'],
                'donate_label' => ['label' => 'Texte du lien de soutien', 'type' => 'text', 'max' => 60, 'required' => false,
                                   'help' => 'Affiché seulement si l’adresse de la page de soutien est renseignée dans Réglages.'],
                'credits'      => ['label' => 'Ligne sous le copyright', 'type' => 'text', 'max' => 160, 'required' => false,
                                   'help' => 'Ex. : « Photographies et site : Anaé et Yann. » Laissez vide pour ne rien afficher.'],
            ],
        ],
        'home.hero' => [
            'page' => 'home', 'label' => 'Grand titre d’ouverture', 'photo' => false,
            'fields' => [
                'kicker'      => ['label' => 'Ligne au-dessus du titre', 'type' => 'text', 'max' => 80, 'required' => true],
                'title'       => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true, 'em' => true,
                                  'help' => 'Mettez un mot entre astérisques pour le mettre en valeur : Couple *photographe* amateur.'],
                'scroll_hint' => ['label' => 'Invitation à défiler', 'type' => 'text', 'max' => 60, 'required' => true],
            ],
        ],
        'home.name_grid' => [
            'page' => 'home', 'label' => 'Photo plein écran avec le nom en grille', 'photo' => true,
            'fields' => [],
        ],
        'home.about' => [
            'page' => 'home', 'label' => 'À propos', 'photo' => true,
            'fields' => [
                'title'      => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true, 'em' => true],
                'lead'       => ['label' => 'Phrase d’accroche', 'type' => 'textarea', 'max' => 400, 'required' => true],
                'body'       => ['label' => 'Texte', 'type' => 'textarea', 'max' => 2000, 'required' => true,
                                 'help' => 'Laissez une ligne vide entre deux paragraphes.'],
                'link_label' => ['label' => 'Texte du lien vers la galerie', 'type' => 'text', 'max' => 60, 'required' => true],
            ],
        ],
        'home.gallery' => [
            'page' => 'home', 'label' => 'Galerie (bandes noir et blanc)', 'photo' => false,
            'fields' => [
                'title' => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true, 'em' => true],
            ],
        ],
        'home.quote' => [
            'page' => 'home', 'label' => 'Citation', 'photo' => false,
            'fields' => [
                'text'   => ['label' => 'Citation', 'type' => 'textarea', 'max' => 400, 'required' => true],
                'author' => ['label' => 'Auteur', 'type' => 'text', 'max' => 80, 'required' => true],
            ],
        ],
        'home.projects' => [
            'page' => 'home', 'label' => 'Nos projets', 'photo' => false,
            'fields' => [
                'title' => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true, 'em' => true],
            ],
        ],
        'home.donate' => [
            'page' => 'home', 'label' => 'Soutenez notre travail', 'photo' => true,
            'fields' => [
                'title'        => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true],
                'body'         => ['label' => 'Texte d’appel', 'type' => 'textarea', 'max' => 600, 'required' => true],
                'perk_1'       => ['label' => 'Avantage 1', 'type' => 'text', 'max' => 120, 'required' => true],
                'perk_2'       => ['label' => 'Avantage 2', 'type' => 'text', 'max' => 120, 'required' => true],
                'perk_3'       => ['label' => 'Avantage 3', 'type' => 'text', 'max' => 120, 'required' => true],
                'button_label' => ['label' => 'Texte du bouton', 'type' => 'text', 'max' => 50, 'required' => true,
                                   'help' => 'Le lien du bouton se règle dans « Réglages ».'],
                'footnote'     => ['label' => 'Petite note sous le bouton', 'type' => 'text', 'max' => 120, 'required' => false],
            ],
        ],
        'about.intro' => [
            'page' => 'about', 'label' => 'Introduction', 'photo' => true,
            'fields' => [
                'title' => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true, 'em' => true],
                'body'  => ['label' => 'Texte commun', 'type' => 'textarea', 'max' => 3000, 'required' => true],
            ],
        ],
        'about.yann' => [
            'page' => 'about', 'label' => 'Présentation de Yann', 'photo' => true,
            'fields' => [
                'name' => ['label' => 'Prénom', 'type' => 'text', 'max' => 60, 'required' => true],
                'body' => ['label' => 'Présentation', 'type' => 'textarea', 'max' => 3000, 'required' => true],
            ],
        ],
        'about.anae' => [
            'page' => 'about', 'label' => 'Présentation d’Anaé', 'photo' => true,
            'fields' => [
                'name' => ['label' => 'Prénom', 'type' => 'text', 'max' => 60, 'required' => true],
                'body' => ['label' => 'Présentation', 'type' => 'textarea', 'max' => 3000, 'required' => true],
            ],
        ],
        'gallery.index' => [
            'page' => 'gallery', 'label' => 'Page d’accueil de la galerie', 'photo' => false,
            'fields' => [
                'title' => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true, 'em' => true],
                'intro' => ['label' => 'Introduction', 'type' => 'textarea', 'max' => 1000, 'required' => false],
            ],
        ],
        'contact.intro' => [
            'page' => 'contact', 'label' => 'Page Contact', 'photo' => false,
            'fields' => [
                'title' => ['label' => 'Titre', 'type' => 'text', 'max' => 80, 'required' => true, 'em' => true],
                'body'  => ['label' => 'Texte d’introduction', 'type' => 'textarea', 'max' => 1000, 'required' => false],
            ],
        ],
        'legal.notice' => [
            'page' => 'legal', 'label' => 'Mentions légales', 'photo' => false,
            'fields' => [
                'body' => ['label' => 'Texte', 'type' => 'textarea', 'max' => 20000, 'required' => true,
                           'help' => 'Une ligne vide entre deux paragraphes. Une ligne commençant par « ## » devient un intertitre.'],
            ],
        ],
        'legal.privacy' => [
            'page' => 'legal', 'label' => 'Politique de confidentialité', 'photo' => false,
            'fields' => [
                'body' => ['label' => 'Texte', 'type' => 'textarea', 'max' => 20000, 'required' => true,
                           'help' => 'Une ligne vide entre deux paragraphes. Une ligne commençant par « ## » devient un intertitre.'],
            ],
        ],
    ],
];
