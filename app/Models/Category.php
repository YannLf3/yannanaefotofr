<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/** Les catégories fixes de la galerie (ajout par migration). */
final class Category
{
    public const TABLE_TR = 'category_translations';

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::query(
            'SELECT c.id, c.code, c.position, c.cover_photo_id, t.name, t.slug,
                    (SELECT COUNT(*) FROM photos p WHERE p.category_id = c.id) AS photo_count
             FROM categories c
             LEFT JOIN category_translations t ON t.category_id = c.id AND t.lang = ?
             ORDER BY c.position',
            [Config::get('default_lang')],
        )->fetchAll();
    }

    /** @return array<int, string> id => nom FR, pour les listes déroulantes */
    public static function options(): array
    {
        return array_column(self::all(), 'name', 'id');
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query('SELECT * FROM categories WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['translations'] = Translation::forEntity(self::TABLE_TR, 'category_id', $id);

        return $row;
    }

    /** @param array<string, array<string, string|null>> $translations [lang => champs] */
    public static function save(int $id, ?int $coverId, array $translations): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            Database::query('UPDATE categories SET cover_photo_id = ? WHERE id = ?', [$coverId, $id]);
            foreach ($translations as $lang => $fields) {
                Translation::save(self::TABLE_TR, 'category_id', $id, $lang, $fields);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // ---- Site public -------------------------------------------------------

    /**
     * Les catégories dans la langue demandée (repli FR champ par champ), avec
     * l'id de l'image de bande : celle choisie dans le BO, sinon la première photo affichable.
     *
     * @return list<array<string, mixed>>
     */
    public static function forSite(string $lang): array
    {
        return Database::query(
            'SELECT c.id, c.code, ' . Translation::coalesce(['name', 'slug', 'intro', 'meta_description']) . ',
                    t.seo_title, t.category_id IS NOT NULL AS translated,
                    COALESCE(c.cover_photo_id, (
                        SELECT p.id FROM photos p JOIN photo_translations a ON a.photo_id = p.id AND a.lang = f.lang
                        WHERE p.category_id = c.id AND p.is_visible = 1 AND a.alt <> \'\'
                        ORDER BY p.position, p.id DESC LIMIT 1
                    )) AS cover_id,
                    (SELECT COUNT(*) FROM photos p JOIN photo_translations a ON a.photo_id = p.id AND a.lang = f.lang
                     WHERE p.category_id = c.id AND p.is_visible = 1 AND a.alt <> \'\') AS photo_count
             FROM categories c
             JOIN category_translations f ON f.category_id = c.id AND f.lang = ?
             LEFT JOIN category_translations t ON t.category_id = c.id AND t.lang = ?
             ORDER BY c.position',
            [Config::get('default_lang'), $lang],
        )->fetchAll();
    }
}
