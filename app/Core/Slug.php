<?php

declare(strict_types=1);

namespace App\Core;

/** Fabrique un slug d'URL : « Paysages des Dolomites » → « paysages-des-dolomites ». */
final class Slug
{
    public const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public static function from(string $text, int $max = 100): string
    {
        $text = trim($text);
        if (class_exists(\Transliterator::class)) {
            // Extension intl : translittération fiable (é → e, ñ → n, œ → oe…)
            $text = (string) \Transliterator::create('Any-Latin; Latin-ASCII; Lower()')?->transliterate($text);
        } else {
            $text = mb_strtolower(strtr($text, [
                'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
                'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ñ' => 'n', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o',
                'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'œ' => 'oe', 'æ' => 'ae', 'À' => 'a', 'É' => 'e',
            ]));
        }
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');

        return rtrim(substr($slug, 0, $max), '-');
    }

    public static function valid(string $slug): bool
    {
        return $slug !== '' && strlen($slug) <= 160 && preg_match(self::PATTERN, $slug) === 1;
    }
}
