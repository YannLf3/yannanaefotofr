<?php

declare(strict_types=1);

/*
 * Liste BLANCHE des réglages modifiables dans le BO (écran « Réglages »).
 * Une clé absente d'ici ne peut pas être écrite, même par un formulaire trafiqué.
 * type : url (https obligatoire) | email
 */
return [
    'donation_url' => [
        'label'    => 'Lien du bouton « Soutenir sur Patreon »',
        'help'     => 'Adresse complète de votre page Patreon, commençant par https://',
        'type'     => 'url',
        'required' => true,
        'default'  => 'https://patreon.com/YannLf3',
    ],
    'contact_email' => [
        'label'    => 'E-mail de contact affiché sur le site',
        'help'     => 'Facultatif. Les messages du formulaire arrivent dans « Messages », pas sur cette adresse.',
        'type'     => 'email',
        'required' => false,
        'default'  => '',
    ],
    'notify_email' => [
        'label'    => 'Avertir d’un nouveau message à cette adresse',
        'help'     => 'Facultatif, non affichée sur le site. L’e-mail dit seulement qu’un message est arrivé (au plus un par heure), sans nom ni contenu.',
        'type'     => 'email',
        'required' => false,
        'default'  => '',
    ],
    'social_facebook' => [
        'label'    => 'Page Facebook',
        'help'     => 'Adresse complète (https://…). Laisser vide pour masquer l’icône.',
        'type'     => 'url',
        'required' => false,
        'default'  => '',
    ],
    'social_x' => [
        'label'    => 'Compte X (Twitter)',
        'help'     => 'Adresse complète (https://…). Laisser vide pour masquer l’icône.',
        'type'     => 'url',
        'required' => false,
        'default'  => '',
    ],
    'social_instagram' => [
        'label'    => 'Compte Instagram',
        'help'     => 'Adresse complète (https://…). Laisser vide pour masquer l’icône.',
        'type'     => 'url',
        'required' => false,
        'default'  => '',
    ],
];
