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

    // ---- Site public -------------------------------------------------------

    /**
     * Tags d'une liste d'articles, regroupés par article.
     *
     * @param list<int> $postIds
     * @return array<int, list<array{id: int, name: string, slug: string}>>
     */
    public static function forPosts(array $postIds, string $lang): array
    {
        $postIds = array_values(array_unique(array_map('intval', $postIds)));
        if ($postIds === []) {
            return [];
        }
        $in = implode(', ', array_fill(0, count($postIds), '?'));
        $rows = Database::query(
            'SELECT pt.post_id, g.id, ' . Translation::coalesce(['name', 'slug']) . '
             FROM post_tags pt
             JOIN tags g ON g.id = pt.tag_id
             JOIN tag_translations f ON f.tag_id = g.id AND f.lang = ?
             LEFT JOIN tag_translations t ON t.tag_id = g.id AND t.lang = ?
             WHERE pt.post_id IN (' . $in . ')
             ORDER BY name',
            array_merge([Config::get('default_lang'), $lang], $postIds),
        )->fetchAll();

        $byPost = [];
        foreach ($rows as $r) {
            $byPost[(int) $r['post_id']][] = ['id' => (int) $r['id'], 'name' => (string) $r['name'], 'slug' => (string) $r['slug']];
        }

        return $byPost;
    }

    /** @return array<string, mixed>|null */
    public static function findForSite(int $id, string $lang): ?array
    {
        $row = Database::query(
            'SELECT g.id, t.tag_id IS NOT NULL AS translated, ' . Translation::coalesce(['name', 'slug']) . '
             FROM tags g
             JOIN tag_translations f ON f.tag_id = g.id AND f.lang = ?
             LEFT JOIN tag_translations t ON t.tag_id = g.id AND t.lang = ?
             WHERE g.id = ?',
            [Config::get('default_lang'), $lang, $id],
        )->fetch();

        return $row ?: null;
    }

    /**
     * Tags portant au moins un article en ligne (filtre de la page blog).
     *
     * @return list<array<string, mixed>>
     */
    public static function withOnlinePosts(string $lang): array
    {
        return Database::query(
            'SELECT g.id, ' . Translation::coalesce(['name', 'slug']) . '
             FROM tags g
             JOIN tag_translations f ON f.tag_id = g.id AND f.lang = ?
             LEFT JOIN tag_translations t ON t.tag_id = g.id AND t.lang = ?
             WHERE EXISTS (SELECT 1 FROM post_tags pt JOIN posts p ON p.id = pt.post_id
                           WHERE pt.tag_id = g.id AND p.status = \'published\' AND p.published_at <= NOW())
             ORDER BY name',
            [Config::get('default_lang'), $lang],
        )->fetchAll();
    }
}
