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
        if ($isEmpty && $lang !== Config::get('default_lang')) {
            Database::query("DELETE FROM {$table} WHERE {$fk} = ? AND lang = ?", [$id, $lang]);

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

    private static function assertIdentifier(string $name): void
    {
        if (!preg_match('/^[a-z_]+$/', $name)) {
            throw new \InvalidArgumentException("Identifiant SQL invalide : {$name}");
        }
    }
}
