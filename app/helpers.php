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
                // Seule la première ligne est l'intertitre : le texte qui suit sans ligne
                // vide reste un paragraphe (oubli fréquent quand on écrit dans le BO).
                [$heading, $rest] = array_pad(explode("\n", $block, 2), 2, '');
                $html .= '<h2>' . e(trim(substr($heading, 3))) . '</h2>';
                if (trim($rest) === '') {
                    continue;
                }
                $block = trim($rest);
            }
            $html .= '<p>' . nl2br(em($block), false) . '</p>';
        }

        return $html;
    }
}

if (!function_exists('richtext')) {
    /**
     * Texte riche saisi avec l'éditeur du BO (JSON de blocs, ou ancien texte brut)
     * → HTML en liste blanche. Voir App\Core\RichText.
     */
    function richtext(?string $value): string
    {
        return \App\Core\RichText::toHtml($value);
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

if (!function_exists('brand')) {
    /**
     * Nom et sous-titres du site (section « global.brand », éditable dans le BO).
     * Si la base ne répond pas ou que le champ est vide : texte du fichier de langue.
     * Lu une seule fois par requête.
     */
    function brand(string $key): string
    {
        static $content = null;
        if ($content === null) {
            try {
                $content = \App\Models\Section::content('global.brand', \App\Core\App::instance()->i18n->current());
            } catch (\Throwable) {
                $content = [];
            }
        }
        $value = trim((string) ($content[$key] ?? ''));
        // Slogan non traduit dans le BO : la phrase des fichiers de langue vaut mieux
        // que du français dans le <title> d'une page anglaise. Le nom, lui, ne se traduit pas.
        $untranslated = $key !== 'name' && in_array($key, $content['fallback'] ?? [], true);

        return $value !== '' && !$untranslated ? $value : t('brand.' . $key);
    }
}

if (!function_exists('cut')) {
    /** Coupe un texte à la fin d'un mot, « … » compris dans la longueur. */
    function cut(string $text, int $max): string
    {
        $text = trim($text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $short = mb_substr($text, 0, $max - 1);
        if (mb_substr($text, $max - 1, 1) !== ' ') {
            $short = preg_replace('/\s+\S*$/u', '', $short) ?? $short;
        }

        return rtrim($short, " ,;:.-–—") . '…';
    }
}

if (!function_exists('tc')) {
    /**
     * Texte au singulier ou au pluriel : « :count photo|:count photos ».
     * Le français met 0 et 1 au singulier (« 0 photo »), l'anglais et l'espagnol seulement 1.
     */
    function tc(string $key, int $count): string
    {
        $forms = explode('|', t($key, ['count' => $count]));
        $lang = \App\Core\App::instance()->i18n->current();
        $singular = $lang === 'fr' ? $count < 2 : $count === 1;

        return $singular || count($forms) === 1 ? $forms[0] : $forms[1];
    }
}

if (!function_exists('date_long')) {
    /** Date lisible dans la langue courante : « 10 décembre 2026 », « 10 December 2026 ». */
    function date_long(string $datetime): string
    {
        $date = new \DateTimeImmutable($datetime);
        $lang = \App\Core\App::instance()->i18n->current();
        if (class_exists(\IntlDateFormatter::class)) {
            $locale = (string) (config('langs')[$lang]['locale'] ?? $lang);
            $formatter = new \IntlDateFormatter($locale, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE);

            return (string) $formatter->format($date);
        }

        return $date->format('d/m/Y'); // extension intl absente : format numérique neutre
    }
}

if (!function_exists('date_partial')) {
    /**
     * Date de prise de vue d'une photo, à la précision saisie dans le BO :
     * « 2025 » → 2025 ; « 2025-08 » → août 2025 ; « 2025-08-14 » → 14 août 2025.
     */
    function date_partial(?string $value): string
    {
        $value = (string) $value;
        if (preg_match('/^\d{4}$/', $value)) {
            return $value;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return date_long($value);
        }
        if (!preg_match('/^\d{4}-\d{2}$/', $value)) {
            return '';
        }
        $date = new \DateTimeImmutable($value . '-01');
        $lang = \App\Core\App::instance()->i18n->current();
        if (class_exists(\IntlDatePatternGenerator::class)) {
            $locale = (string) (config('langs')[$lang]['locale'] ?? $lang);
            // Motif « mois en toutes lettres + année » propre à chaque langue (« agosto de 2025 »)
            $pattern = (string) (new \IntlDatePatternGenerator($locale))->getBestPattern('yMMMM');
            $formatter = new \IntlDateFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, null, null, $pattern);

            return (string) $formatter->format($date);
        }

        return $date->format('m/Y');
    }
}
