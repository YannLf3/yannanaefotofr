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

if (!function_exists('em')) {
    /**
     * Texte avec un mot mis en valeur : « Couple *photographe* amateur. »
     * Ordre IMPORTANT : on échappe d'abord tout le texte, puis on transforme seulement
     * *…* en <em>…</em>. Aucun autre HTML ne peut passer.
     */
    function em(?string $text): string
    {
        return (string) preg_replace('/\*([^*\n]{1,80})\*/u', '<em>$1</em>', e($text));
    }
}

if (!function_exists('paragraphs')) {
    /**
     * Texte saisi dans un champ « plusieurs paragraphes » → <p> (ligne vide = nouveau
     * paragraphe, simple retour à la ligne = <br>). Les lignes « ## Titre » deviennent <h2>.
     */
    function paragraphs(?string $text, bool $headings = false): string
    {
        $html = '';
        foreach (preg_split('/\n\s*\n/', trim((string) $text)) ?: [] as $block) {
            if ($block === '') {
                continue;
            }
            if ($headings && str_starts_with($block, '## ')) {
                $html .= '<h2>' . e(trim(substr($block, 3))) . '</h2>';
                continue;
            }
            $html .= '<p>' . nl2br(em($block), false) . '</p>';
        }

        return $html;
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
