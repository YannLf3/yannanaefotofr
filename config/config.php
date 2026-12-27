<?php

declare(strict_types=1);

use App\Core\Env;

/*
 * Configuration de l'application. Les secrets viennent de config/.env
 * (jamais commité) ; tout le reste est ici, versionné.
 */
return [
    'app' => [
        'env'      => Env::get('APP_ENV', 'production'),
        'debug'    => Env::bool('APP_DEBUG', false),
        // URL canonique : sert aux <link rel="canonical">, hreflang, sitemap.
        'url'      => rtrim(Env::get('APP_URL', 'https://yannanaefoto.fr'), '/'),
        'key'      => Env::get('APP_KEY', ''),
        'timezone' => 'Europe/Paris',
    ],

    /*
     * LA liste des langues du site — la seule du projet.
     * Le routeur, le menu des langues, les hreflang, le BO et les seeds
     * bouclent sur ce tableau : ajouter une langue = ajouter une entrée ici
     * + un fichier resources/lang/xx.php. L'ordre est celui du menu.
     */
    'langs' => [
        'fr' => ['native' => 'Français', 'locale' => 'fr_FR', 'og' => 'fr_FR'],
        'en' => ['native' => 'English',  'locale' => 'en_GB', 'og' => 'en_GB'],
        'es' => ['native' => 'Español',  'locale' => 'es_ES', 'og' => 'es_ES'],
    ],
    'default_lang' => 'fr', // langue de repli des contenus et de la négociation

    'db' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => (int) Env::get('DB_PORT', '3306'),
        'name' => Env::get('DB_NAME', ''),
        'user' => Env::get('DB_USER', ''),
        'pass' => Env::get('DB_PASS', ''),
    ],

    // Traduction proposée dans l'admin (script Google Apps Script). Vide = bouton masqué.
    'translator' => [
        'url' => Env::get('TRANSLATOR_URL', ''),
        'key' => Env::get('TRANSLATOR_KEY', ''),
    ],

    // Expéditeur de l'avertissement de nouveau message. Vide = ne-pas-repondre@<domaine du site>.
    'mail' => [
        'from' => Env::get('MAIL_FROM', ''),
    ],

    'vite' => [
        'dev_server' => Env::get('VITE_DEV_SERVER'), // null en production
        'manifest'   => 'public/build/.vite/manifest.json',
        'base'       => '/build/',
    ],
];
