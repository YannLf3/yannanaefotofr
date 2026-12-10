<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/** Projets (récit + série photo ordonnée). */
final class Project
{
    public const TABLE_TR = 'project_translations';

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::query(
            'SELECT p.id, p.status, p.position, p.cover_photo_id, p.updated_at, t.title, t.category_label,
                    (SELECT COUNT(*) FROM project_photos pp WHERE pp.project_id = p.id) AS photo_count,
                    (SELECT GROUP_CONCAT(lang) FROM project_translations x WHERE x.project_id = p.id) AS langs
             FROM projects p
             LEFT JOIN project_translations t ON t.project_id = p.id AND t.lang = ?
             ORDER BY p.position, p.id',
            [Config::get('default_lang')],
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query('SELECT * FROM projects WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['translations'] = Translation::forEntity(self::TABLE_TR, 'project_id', $id);
        $row['photos'] = self::photos($id);

        return $row;
    }

    /** @return list<array<string, mixed>> série dans l'ordre */
    public static function photos(int $projectId): array
    {
        return Database::query(
            'SELECT p.*, t.alt FROM project_photos pp
             JOIN photos p ON p.id = pp.photo_id
             LEFT JOIN photo_translations t ON t.photo_id = p.id AND t.lang = ?
             WHERE pp.project_id = ? ORDER BY pp.position, p.id',
            [Config::get('default_lang'), $projectId],
        )->fetchAll();
    }

    /**
     * Crée (id null) ou met à jour un projet. Renvoie l'id, ou null si conflit de version.
     *
     * @param array<string, array<string, string|null>> $translations
     */
    public static function save(?int $id, int $version, string $status, ?int $coverId, array $translations): ?int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            if ($id === null) {
                $position = (int) Database::query('SELECT COALESCE(MAX(position) + 1, 0) FROM projects')->fetchColumn();
                Database::query('INSERT INTO projects (status, position, cover_photo_id) VALUES (?, ?, ?)', [$status, $position, $coverId]);
                $id = (int) $pdo->lastInsertId();
            } else {
                $updated = Database::query(
                    'UPDATE projects SET status = ?, cover_photo_id = ?, version = version + 1 WHERE id = ? AND version = ?',
                    [$status, $coverId, $id, $version],
                )->rowCount();
                if ($updated === 0) {
                    $pdo->rollBack();

                    return null;
                }
            }
            foreach ($translations as $lang => $fields) {
                Translation::save(self::TABLE_TR, 'project_id', $id, $lang, $fields);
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
        Database::query('DELETE FROM projects WHERE id = ?', [$id]);
    }

    /** @param list<int> $photoIds ajoutés à la fin de la série (doublons ignorés) */
    public static function addPhotos(int $projectId, array $photoIds): void
    {
        $next = (int) Database::query('SELECT COALESCE(MAX(position) + 1, 0) FROM project_photos WHERE project_id = ?', [$projectId])->fetchColumn();
        foreach ($photoIds as $photoId) {
            $inserted = Database::query(
                'INSERT IGNORE INTO project_photos (project_id, photo_id, position) SELECT ?, id, ? FROM photos WHERE id = ?',
                [$projectId, $next, $photoId],
            )->rowCount();
            $next += $inserted;
        }
    }

    public static function removePhoto(int $projectId, int $photoId): void
    {
        Database::query('DELETE FROM project_photos WHERE project_id = ? AND photo_id = ?', [$projectId, $photoId]);
    }

    // ---- Site public -------------------------------------------------------

    /** @return list<array<string, mixed>> projets publiés, dans l'ordre du BO */
    public static function published(string $lang): array
    {
        return Database::query(
            'SELECT p.id, p.cover_photo_id, ' . Translation::coalesce(['slug', 'category_label', 'title', 'summary']) . '
             FROM projects p
             JOIN project_translations f ON f.project_id = p.id AND f.lang = ?
             LEFT JOIN project_translations t ON t.project_id = p.id AND t.lang = ?
             WHERE p.status = \'published\'
             ORDER BY p.position, p.id',
            [Config::get('default_lang'), $lang],
        )->fetchAll();
    }

    /**
     * Un projet publié, textes dans la langue demandée. $preview = true (aperçu du BO) :
     * aussi les brouillons.
     *
     * @return array<string, mixed>|null
     */
    public static function findPublished(int $id, string $lang, bool $preview = false): ?array
    {
        $row = Database::query(
            'SELECT p.id, p.cover_photo_id, p.updated_at, t.project_id IS NOT NULL AS translated, '
            . Translation::coalesce(['slug', 'category_label', 'title', 'summary', 'story', 'meta_description']) . '
             FROM projects p
             JOIN project_translations f ON f.project_id = p.id AND f.lang = ?
             LEFT JOIN project_translations t ON t.project_id = p.id AND t.lang = ?
             WHERE p.id = ?' . ($preview ? '' : ' AND p.status = \'published\''),
            [Config::get('default_lang'), $lang, $id],
        )->fetch();

        return $row ?: null;
    }

    /**
     * Série d'un projet pour le site : photos visibles avec description, dans l'ordre.
     *
     * @return list<array<string, mixed>>
     */
    public static function sitePhotos(int $projectId, string $lang): array
    {
        return Database::query(
            'SELECT ' . Photo::SITE_COLUMNS . ', '
            . Translation::coalesce(['alt', 'caption', 'place']) . '
             FROM project_photos pp
             JOIN photos p ON p.id = pp.photo_id
             JOIN photo_translations f ON f.photo_id = p.id AND f.lang = ?
             LEFT JOIN photo_translations t ON t.photo_id = p.id AND t.lang = ?
             WHERE pp.project_id = ? AND p.is_visible = 1 AND f.alt <> \'\'
             ORDER BY pp.position, p.id',
            [Config::get('default_lang'), $lang, $projectId],
        )->fetchAll();
    }
}
