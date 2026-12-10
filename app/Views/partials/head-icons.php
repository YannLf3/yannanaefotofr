<?php
/**
 * Favicons et manifeste, communs au site et au BO. Fichiers dans public/, produits par
 * docs/brand/build-logo.py (voir docs/design-system.md, « Logo »).
 * - favicon.ico (16, 32, 48 px) : navigateurs anciens et requête automatique /favicon.ico ;
 * - favicon.svg : net à toutes les tailles dans les navigateurs récents ;
 * - apple-touch-icon.png (180 px) : écran d'accueil iPhone et iPad ;
 * - site.webmanifest : icônes 192 et 512 px pour Android.
 */
?>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="manifest" href="/site.webmanifest">
