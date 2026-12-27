<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/**
 * Outils communs aux tables *_translations (une ligne par langue).
 *
 * Les noms de tables et de colonnes viennent TOUJOURS du code (constantes des
 * modèles), jamais d'une saisie : seules les valeurs passent en paramètres préparés.
 */
final class Translation
{
    /**
     * Enregistre la traduction d'une langue. Si tous les champs sont vides dans une
     * langue autre que celle par défaut, la ligne est supprimée : la traduction est
     * alors « manquante », le site affiche le français et le BO le signale.
     *
     * @param array<string, string|null> $fields colonne => valeur (colonnes définies par le modèle)
     */
    public static function save(string $table, string $fk, int $id, string $lang, array $fields): void
    {
        self::assertIdentifier($table);
        self::assertIdentifier($fk);
        foreach (array_keys($fields) as $column) {
            self::assertIdentifier($column);
        }

        $isEmpty = array_filter($fields, fn ($v) => $v !== null && $v !== '') === [];
        if (array_key_exists('slug', $fields)) {
            self::keepOldSlug($table, $fk, $id, $lang, (string) $fields['slug']);
        }
        if ($lang === Config::get('default_lang')) {
            TranslationReview::beforeSourceChange($table, $id);
        }
        if ($isEmpty && $lang !== Config::get('default_lang')) {
            Database::query("DELETE FROM {$table} WHERE {$fk} = ? AND lang = ?", [$id, $lang]);
            TranslationReview::afterTranslationSave($table, $id, $lang);

            return;
        }

        $columns = array_keys($fields);
        $placeholders = implode(', ', array_fill(0, count($columns) + 2, '?'));
        $updates = implode(', ', array_map(fn ($c) => "{$c} = VALUES({$c})", $columns));
        Database::query(
            "INSERT INTO {$table} ({$fk}, lang, " . implode(', ', $columns) . ") VALUES ({$placeholders})
             ON DUPLICATE KEY UPDATE {$updates}",
            array_merge([$id, $lang], array_values($fields)),
        );
        if ($lang !== Config::get('default_lang')) {
            TranslationReview::afterTranslationSave($table, $id, $lang);
        }
    }

    /**
     * Avant d'écraser un slug : l'ancien est gardé (redirection 301 vers le nouveau).
     * Un slug repris par la page quitte l'historique.
     */
    private static function keepOldSlug(string $table, string $fk, int $id, string $lang, string $new): void
    {
        $old = (string) Database::query("SELECT slug FROM {$table} WHERE {$fk} = ? AND lang = ?", [$id, $lang])->fetchColumn();
        if ($old !== '' && $old !== $new) {
            Database::query(
                'INSERT INTO slug_history (entity, lang, slug, entity_id) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE entity_id = VALUES(entity_id), created_at = NOW()',
                [$table, $lang, $old, $id],
            );
        }
        if ($new !== '') {
            Database::query('DELETE FROM slug_history WHERE entity = ? AND lang = ? AND slug = ?', [$table, $lang, $new]);
        }
    }

    /**
     * Traductions d'une entité, indexées par langue.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function forEntity(string $table, string $fk, int $id): array
    {
        self::assertIdentifier($table);
        self::assertIdentifier($fk);
        $rows = Database::query("SELECT * FROM {$table} WHERE {$fk} = ?", [$id])->fetchAll();

        return array_column($rows, null, 'lang');
    }

    /** @return list<string> langues autres que le français, depuis la config */
    public static function otherLangs(): array
    {
        $default = (string) Config::get('default_lang');

        return array_values(array_filter(array_keys((array) Config::get('langs')), fn ($l) => $l !== $default));
    }

    /**
     * Contenus publiés/visibles sans traduction dans une langue : alimente le tableau de bord.
     *
     * @return list<array{type: string, label: string, lang: string, url: string}>
     */
    public static function missing(): array
    {
        $default = (string) Config::get('default_lang');
        $missing = [];
        // Une requête par type et par langue (jointure externe « traduction absente »),
        // au lieu d'une requête par contenu : le coût ne grandit pas avec le nombre d'articles.
        // Paramètres : [langue par défaut (libellé FR), langue cherchée].
        $checks = [
            ['Section', '/admin/sections/',
             "SELECT s.id, s.code AS label FROM sections s
              LEFT JOIN section_translations x ON x.section_id = s.id AND x.lang = ?
              WHERE x.section_id IS NULL"],
            ['Catégorie', '/admin/categories/',
             "SELECT c.id, t.name AS label FROM categories c
              JOIN category_translations t ON t.category_id = c.id AND t.lang = ?
              LEFT JOIN category_translations x ON x.category_id = c.id AND x.lang = ?
              WHERE x.category_id IS NULL"],
            ['Projet', '/admin/projets/',
             "SELECT p.id, t.title AS label FROM projects p
              JOIN project_translations t ON t.project_id = p.id AND t.lang = ?
              LEFT JOIN project_translations x ON x.project_id = p.id AND x.lang = ?
              WHERE p.status = 'published' AND x.project_id IS NULL"],
            ['Article', '/admin/articles/',
             "SELECT p.id, t.title AS label FROM posts p
              JOIN post_translations t ON t.post_id = p.id AND t.lang = ?
              LEFT JOIN post_translations x ON x.post_id = p.id AND x.lang = ?
              WHERE p.status = 'published' AND x.post_id IS NULL"],
        ];

        foreach (self::otherLangs() as $lang) {
            foreach ($checks as [$type, $url, $sql]) {
                $params = $type === 'Section' ? [$lang] : [$default, $lang];
                foreach (Database::query($sql, $params)->fetchAll() as $row) {
                    $label = $type === 'Section'
                        ? (string) (Section::definitions()['sections'][$row['label']]['label'] ?? $row['label'])
                        : (string) $row['label'];
                    $missing[] = ['type' => $type, 'label' => $label, 'lang' => $lang, 'url' => $url . $row['id']];
                }
            }
        }

        return $missing;
    }

    /**
     * Site public : fragment SELECT « champ dans la langue demandée, sinon en français ».
     * Suppose deux jointures : t = traduction demandée (LEFT JOIN), f = français (JOIN).
     *   coalesce(['title', 'slug']) → "COALESCE(NULLIF(t.title, ''), f.title) AS title, …"
     * NULLIF traite un champ vide comme absent (repli champ par champ).
     *
     * @param list<string> $columns noms de colonnes écrits dans le code (vérifiés)
     */
    public static function coalesce(array $columns): string
    {
        $parts = [];
        foreach ($columns as $column) {
            self::assertIdentifier($column);
            $parts[] = "COALESCE(NULLIF(t.{$column}, ''), f.{$column}) AS {$column}";
        }

        return implode(', ', $parts);
    }

    /**
     * Slug d'une entité dans chaque langue où elle est traduite.
     *
     * @return array<string, string> lang => slug
     */
    public static function slugs(string $table, string $fk, int $id): array
    {
        self::assertIdentifier($table);
        self::assertIdentifier($fk);
        $rows = Database::query("SELECT lang, slug FROM {$table} WHERE {$fk} = ?", [$id])->fetchAll();

        return array_column($rows, 'slug', 'lang');
    }

    /**
     * Même chose pour plusieurs entités en une requête (sitemap) : id => [lang => slug].
     * Une entité sans aucune traduction n'apparaît pas dans le résultat.
     *
     * @param list<int> $ids
     * @return array<int, array<string, string>>
     */
    public static function slugsMany(string $table, string $fk, array $ids): array
    {
        self::assertIdentifier($table);
        self::assertIdentifier($fk);
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $slugs = [];
        foreach (Database::query("SELECT {$fk} AS id, lang, slug FROM {$table} WHERE {$fk} IN ({$placeholders})", array_values($ids))->fetchAll() as $row) {
            $slugs[(int) $row['id']][$row['lang']] = $row['slug'];
        }

        return $slugs;
    }

    /**
     * Retrouve l'entité qui porte ce slug, dans n'importe quelle langue (la langue
     * demandée d'abord). Le contrôleur redirige ensuite vers le bon slug si besoin :
     * /en/gallery/montagne → 301 → /en/gallery/mountains quand l'anglais existe.
     * Sinon on cherche parmi les anciens slugs : une page en ligne garde la priorité.
     */
    public static function idBySlug(string $table, string $fk, string $slug, string $lang): ?int
    {
        self::assertIdentifier($table);
        self::assertIdentifier($fk);
        $id = Database::query(
            "SELECT {$fk} FROM {$table} WHERE slug = ? ORDER BY lang = ? DESC LIMIT 1",
            [$slug, $lang],
        )->fetchColumn();
        if ($id === false) {
            $id = Database::query(
                'SELECT entity_id FROM slug_history WHERE entity = ? AND slug = ? ORDER BY lang = ? DESC, created_at DESC LIMIT 1',
                [$table, $slug, $lang],
            )->fetchColumn();
        }

        return $id === false ? null : (int) $id;
    }

    private static function assertIdentifier(string $name): void
    {
        if (!preg_match('/^[a-z_]+$/', $name)) {
            throw new \InvalidArgumentException("Identifiant SQL invalide : {$name}");
        }
    }
}
