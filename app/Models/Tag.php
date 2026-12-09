<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/** Tags du blog (traduits). */
final class Tag
{
    public const TABLE_TR = 'tag_translations';

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::query(
            'SELECT g.id, t.name, t.slug,
                    (SELECT COUNT(*) FROM post_tags pt WHERE pt.tag_id = g.id) AS post_count,
                    (SELECT GROUP_CONCAT(lang) FROM tag_translations x WHERE x.tag_id = g.id) AS langs
             FROM tags g LEFT JOIN tag_translations t ON t.tag_id = g.id AND t.lang = ?
             ORDER BY t.name',
            [Config::get('default_lang')],
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query('SELECT * FROM tags WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['translations'] = Translation::forEntity(self::TABLE_TR, 'tag_id', $id);

        return $row;
    }

    /** @param array<string, array<string, string|null>> $translations */
    public static function save(?int $id, array $translations): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($id === null) {
                Database::query('INSERT INTO tags () VALUES ()');
                $id = (int) $pdo->lastInsertId();
            }
            foreach ($translations as $lang => $fields) {
                Translation::save(self::TABLE_TR, 'tag_id', $id, $lang, $fields);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $id;
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM tags WHERE id = ?', [$id]);
    }
}
