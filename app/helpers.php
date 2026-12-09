<?php

declare(strict_types=1);

/*
 * Fonctions globales courtes utilisées dans les vues.
 * Chargées par Composer (autoload « files »).
 */

if (!function_exists('e')) {
    /**
     * Échappe une valeur pour l'afficher dans du HTML (texte ou attribut entre guillemets).
     * ENT_QUOTES : échappe aussi ' et " ; ENT_SUBSTITUTE : remplace l'UTF-8 invalide.
     */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return \App\Core\Config::get($key, $default);
    }
}

if (!function_exists('t')) {
    /** @param array<string, string|int> $params */
    function t(string $key, array $params = [], ?string $lang = null): string
    {
        return \App\Core\App::instance()->i18n->t($key, $params, $lang);
    }
}

if (!function_exists('route')) {
    /** @param array<string, string> $params */
    function route(string $name, array $params = [], ?string $lang = null): string
    {
        return \App\Core\App::instance()->router->url($name, $params, $lang);
    }
}
