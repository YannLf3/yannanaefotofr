<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Réglages du site (table `settings`, clé/valeur) : lien Patreon, réseaux sociaux…
 * Seules les clés déclarées dans config/settings.php peuvent être écrites.
 */
final class Setting
{
    /** @var array<string, string>|null cache le temps de la requête */
    private static ?array $cache = null;

    /** @return array<string, array<string, mixed>> */
    public static function definitions(): array
    {
        return require dirname(__DIR__, 2) . '/config/settings.php';
    }

    public static function get(string $name, string $default = ''): string
    {
        if (self::$cache === null) {
            self::$cache = Database::query('SELECT name, value FROM settings')->fetchAll(\PDO::FETCH_KEY_PAIR);
        }

        $value = self::$cache[$name] ?? '';
        if ($value === '' && $default === '') {
            $default = (string) (self::definitions()[$name]['default'] ?? '');
        }

        return $value !== '' ? $value : $default;
    }

    /** @param array<string, string> $values déjà validées ; clés hors liste blanche ignorées */
    public static function save(array $values, int $userId): void
    {
        $allowed = self::definitions();
        foreach ($values as $name => $value) {
            if (!isset($allowed[$name])) {
                continue;
            }
            Database::query(
                'INSERT INTO settings (name, value, updated_by) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by = VALUES(updated_by)',
                [$name, $value, $userId],
            );
        }
        self::$cache = null;
    }
}
