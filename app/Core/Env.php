<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Lecteur minimal de fichier .env (format CLÉ=valeur).
 *
 * Pourquoi pas une bibliothèque : le format dont on a besoin tient en 30 lignes
 * et on évite une dépendance de plus en production.
 *
 * Règles : lignes vides et `# commentaire` ignorées ; valeur entre guillemets
 * conservée telle quelle ; sinon tout ce qui suit ` #` est un commentaire.
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $file): void
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new \RuntimeException('Fichier de configuration introuvable : config/.env (copier config/.env.example).');
        }

        foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode('=', $line, 2));
            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                continue; // clé invalide : ignorée plutôt que d'injecter n'importe quoi
            }

            if (preg_match('/^"(.*)"$/', $value, $m) || preg_match("/^'(.*)'$/", $value, $m)) {
                $value = $m[1];
            } elseif (($pos = strpos($value, ' #')) !== false) {
                $value = rtrim(substr($value, 0, $pos));
            }

            self::$values[$key] = $value;
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::$values[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key);

        return $value === null ? $default : in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }
}
