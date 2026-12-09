<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Réglages du site (table `settings`, clé/valeur) : lien Patreon, réseaux sociaux…
 * Lecture seule ici ; l'écriture (avec liste blanche et validation) arrive en phase 2.
 */
final class Setting
{
    /** @var array<string, string>|null cache le temps de la requête */
    private static ?array $cache = null;

    public static function get(string $name, string $default = ''): string
    {
        if (self::$cache === null) {
            self::$cache = Database::query('SELECT name, value FROM settings')->fetchAll(\PDO::FETCH_KEY_PAIR);
        }

        $value = self::$cache[$name] ?? '';

        return $value !== '' ? $value : $default;
    }
}
