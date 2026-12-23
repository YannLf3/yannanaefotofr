<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/** Articles du blog. Visible si publié ET date de publication passée. */
final class Post
{
    public const TABLE_TR = 'post_translations';
    public const MAX_PHOTOS = 15;

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::query(
            'SELECT p.id, p.status, p.published_at, p.updated_at, t.title,
                    (SELECT GROUP_CONCAT(lang) FROM post_translations x WHERE x.post_id = p.id) AS langs
             FROM posts p
             LEFT JOIN post_translations t ON t.post_id = p.id AND t.lang = ?
             ORDER BY p.status = \'draft\' DESC, p.published_at DESC, p.id DESC',
            [Config::get('default_lang')],
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query('SELECT * FROM posts WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['translations'] = Translation::forEntity(self::TABLE_TR, 'post_id', $id);
        $row['tag_ids'] = array_map('intval', Database::query('SELECT tag_id FROM post_tags WHERE post_id = ?', [$id])->fetchAll(\PDO::FETCH_COLUMN));
        $row['photo_ids'] = array_map('intval', Database::query('SELECT photo_id FROM post_photos WHERE post_id = ? ORDER BY position', [$id])->fetchAll(\PDO::FETCH_COLUMN));

        return $row;
    }

    /**
     * @param array<string, array<string, string|null>> $translations
     * @param list<int>                                  $tagIds
     * @param list<int>                                  $photoIds galerie, dans l'ordre d'affichage
     * @return int|null id, ou null si conflit de version
     */
    public static function save(?int $id, int $version, string $status, ?string $publishedAt, ?int $coverId, array $translations, array $tagIds, int $userId, array $photoIds = []): ?int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($id === null) {
                Database::query(
                    'INSERT INTO posts (status, published_at, cover_photo_id, author_id) VALUES (?, ?, ?, ?)',
                    [$status, $publishedAt, $coverId, $userId],
                );
                $id = (int) $pdo->lastInsertId();
            } else {
                $updated = Database::query(
                    'UPDATE posts SET status = ?, published_at = ?, cover_photo_id = ?, version = version + 1 WHERE id = ? AND version = ?',
                    [$status, $publishedAt, $coverId, $id, $version],
                )->rowCount();
                if ($updated === 0) {
                    $pdo->rollBack();

                    return null;
                }
            }
            foreach ($translations as $lang => $fields) {
                Translation::save(self::TABLE_TR, 'post_id', $id, $lang, $fields);
            }
            Database::query('DELETE FROM post_tags WHERE post_id = ?', [$id]);
            foreach (array_unique($tagIds) as $tagId) {
                Database::query('INSERT INTO post_tags (post_id, tag_id) SELECT ?, id FROM tags WHERE id = ?', [$id, $tagId]);
            }
            Database::query('DELETE FROM post_photos WHERE post_id = ?', [$id]);
            foreach (array_values(array_unique($photoIds)) as $position => $photoId) {
                Database::query('INSERT INTO post_photos (post_id, photo_id, position) SELECT ?, id, ? FROM photos WHERE id = ?', [$id, $position, $photoId]);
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
        Database::query('DELETE FROM posts WHERE id = ?', [$id]);
    }

    // ---- Site public -------------------------------------------------------

    public const PER_PAGE = 9;

    /** Un article est en ligne s'il est publié et que sa date de publication est passée. */
    private const ONLINE = "p.status = 'published' AND p.published_at <= NOW()";

    /**
     * Une page de la liste des articles en ligne, du plus récent au plus ancien.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function onlinePage(string $lang, int $page, ?int $tagId = null): array
    {
        $join = $tagId !== null ? 'JOIN post_tags pt ON pt.post_id = p.id AND pt.tag_id = ?' : '';
        $tagParams = $tagId !== null ? [$tagId] : [];

        $total = (int) Database::query(
            'SELECT COUNT(*) FROM posts p ' . $join . ' WHERE ' . self::ONLINE,
            $tagParams,
        )->fetchColumn();

        $offset = max(0, ($page - 1) * self::PER_PAGE);
        $items = Database::query(
            'SELECT p.id, p.published_at, p.cover_photo_id, ' . Translation::coalesce(['slug', 'title', 'excerpt']) . '
             FROM posts p ' . $join . '
             JOIN post_translations f ON f.post_id = p.id AND f.lang = ?
             LEFT JOIN post_translations t ON t.post_id = p.id AND t.lang = ?
             WHERE ' . self::ONLINE . '
             ORDER BY p.published_at DESC, p.id DESC
             LIMIT ' . self::PER_PAGE . ' OFFSET ' . $offset,
            array_merge($tagParams, [Config::get('default_lang'), $lang]),
        )->fetchAll();

        return ['items' => $items, 'total' => $total];
    }

    /**
     * Un article en ligne. $preview = true (aperçu du BO) : aussi les brouillons et
     * les articles programmés.
     *
     * @return array<string, mixed>|null
     */
    public static function findOnline(int $id, string $lang, bool $preview = false): ?array
    {
        $row = Database::query(
            'SELECT p.id, p.published_at, p.updated_at, p.cover_photo_id, t.post_id IS NOT NULL AS translated, '
            . Translation::coalesce(['slug', 'title', 'excerpt', 'body', 'meta_description']) . '
             FROM posts p
             JOIN post_translations f ON f.post_id = p.id AND f.lang = ?
             LEFT JOIN post_translations t ON t.post_id = p.id AND t.lang = ?
             WHERE p.id = ?' . ($preview ? '' : ' AND ' . self::ONLINE),
            [Config::get('default_lang'), $lang, $id],
        )->fetch();

        return $row ?: null;
    }

    /**
     * Galerie d'un article pour le site : photos visibles avec description, dans l'ordre.
     *
     * @return list<array<string, mixed>>
     */
    public static function sitePhotos(int $postId, string $lang): array
    {
        return Database::query(
            'SELECT ' . Photo::SITE_COLUMNS . ', '
            . Translation::coalesce(['alt', 'caption', 'place']) . '
             FROM post_photos pp
             JOIN photos p ON p.id = pp.photo_id
             JOIN photo_translations f ON f.photo_id = p.id AND f.lang = ?
             LEFT JOIN photo_translations t ON t.photo_id = p.id AND t.lang = ?
             WHERE pp.post_id = ? AND p.is_visible = 1 AND f.alt <> \'\'
             ORDER BY pp.position, p.id',
            [Config::get('default_lang'), $lang, $postId],
        )->fetchAll();
    }

    /** @return list<array<string, mixed>> articles en ligne, pour le sitemap */
    public static function onlineIds(): array
    {
        return Database::query('SELECT p.id, p.updated_at FROM posts p WHERE ' . self::ONLINE)->fetchAll();
    }
}
