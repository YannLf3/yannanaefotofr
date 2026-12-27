<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Logger;

/**
 * Rubriques sans rien à montrer (Blog, Projets) : leur lien est retiré du menu, du pied
 * de page, du sitemap et de llms.txt. La page reste accessible, en « noindex ».
 */
final class Rubrics
{
    /** @var list<string>|null calculé une fois par requête */
    private static ?array $empty = null;

    /** @return list<string> noms de routes à masquer */
    public static function empty(): array
    {
        if (self::$empty !== null) {
            return self::$empty;
        }
        try {
            $row = Database::query(
                "SELECT EXISTS (SELECT 1 FROM projects WHERE status = 'published') AS projects,
                        EXISTS (SELECT 1 FROM posts WHERE status = 'published' AND published_at <= NOW()) AS blog",
            )->fetch();
        } catch (\Throwable $e) {
            Logger::warning('Rubriques vides non calculées', ['message' => $e->getMessage()]);

            return self::$empty = []; // en cas de doute, tous les liens restent
        }

        return self::$empty = array_values(array_filter(['projects', 'blog'], fn (string $name): bool => !$row[$name]));
    }
}
