<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/**
 * « Traduction à revoir » : le français a changé depuis la traduction.
 *
 * On garde l'empreinte du français traduit (source_hash) et celle de la traduction
 * (translation_hash). Une traduction modifiée est réputée à jour ; une traduction
 * réenregistrée telle quelle garde son ancienne source, donc l'alerte reste.
 * Les adresses (slugs) et les champs remplis automatiquement (lieu) ne comptent pas.
 */
final class TranslationReview
{
    /** table de traductions => [clé, colonnes comparées]. Noms écrits dans le code, jamais saisis. */
    private const TABLES = [
        'category_translations' => ['category_id', ['name', 'intro', 'meta_description']],
        'project_translations'  => ['project_id', ['category_label', 'title', 'summary', 'story', 'meta_description']],
        'post_translations'     => ['post_id', ['title', 'excerpt', 'body', 'meta_description']],
        'photo_translations'    => ['photo_id', ['alt', 'caption']],
        'tag_translations'      => ['tag_id', ['name']],
        'section_translations'  => ['section_id', ['content']],
    ];

    /**
     * Empreinte des textes d'une ligne. Les champs vides sont ignorés (un champ ajouté
     * plus tard à un bloc ne déclenche rien) ; le JSON d'un bloc est lu puis trié, car
     * MySQL ne garde pas l'ordre des clés.
     *
     * @param array<string, mixed> $row
     */
    public static function hash(array $row): string
    {
        if (isset($row['content'])) {
            $decoded = json_decode((string) $row['content'], true);
            $row = is_array($decoded) ? $decoded : $row;
        }
        $values = array_filter($row, fn ($v) => $v !== null && $v !== '');
        ksort($values);

        return hash('sha256', (string) json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** À appeler AVANT d'écraser le français : retient ce que les traductions existantes traduisaient. */
    public static function beforeSourceChange(string $table, int $id): void
    {
        if (!isset(self::TABLES[$table])) {
            return;
        }
        $source = self::row($table, $id, self::sourceLang());
        if ($source === null) {
            return;
        }
        foreach (Translation::otherLangs() as $lang) {
            $translation = self::row($table, $id, $lang);
            if ($translation !== null) {
                Database::query(
                    'INSERT IGNORE INTO translation_sources (entity, entity_id, lang, source_hash, translation_hash) VALUES (?, ?, ?, ?, ?)',
                    [$table, $id, $lang, self::hash($source), self::hash($translation)],
                );
            }
        }
    }

    /** À appeler APRÈS l'enregistrement (ou la suppression) d'une traduction. */
    public static function afterTranslationSave(string $table, int $id, string $lang): void
    {
        if (!isset(self::TABLES[$table])) {
            return;
        }
        $translation = self::row($table, $id, $lang);
        $source = self::row($table, $id, self::sourceLang());
        if ($translation === null || $source === null) {
            Database::query('DELETE FROM translation_sources WHERE entity = ? AND entity_id = ? AND lang = ?', [$table, $id, $lang]);

            return;
        }
        $known = Database::query(
            'SELECT translation_hash FROM translation_sources WHERE entity = ? AND entity_id = ? AND lang = ?',
            [$table, $id, $lang],
        )->fetchColumn();
        if ($known !== self::hash($translation)) {
            self::store($table, $id, $lang, self::hash($source), self::hash($translation));
        }
    }

    /** « Toujours correcte » : la traduction actuelle vaut pour le français actuel. */
    public static function confirm(string $table, int $id, string $lang): void
    {
        if (!isset(self::TABLES[$table])) {
            return;
        }
        $translation = self::row($table, $id, $lang);
        $source = self::row($table, $id, self::sourceLang());
        if ($translation !== null && $source !== null) {
            self::store($table, $id, $lang, self::hash($source), self::hash($translation));
        }
    }

    /** @return list<string> langues à revoir pour un contenu */
    public static function staleLangs(string $table, int $id): array
    {
        $source = self::row($table, $id, self::sourceLang());
        if ($source === null) {
            return [];
        }
        $rows = Database::query('SELECT lang, source_hash FROM translation_sources WHERE entity = ? AND entity_id = ?', [$table, $id])->fetchAll();
        $hash = self::hash($source);

        return array_values(array_map(
            fn (array $r): string => (string) $r['lang'],
            array_filter($rows, fn (array $r): bool => $r['source_hash'] !== $hash && self::row($table, $id, (string) $r['lang']) !== null),
        ));
    }

    /**
     * Toutes les traductions à revoir, pour le tableau de bord.
     *
     * @return list<array{type: string, label: string, lang: string, url: string}>
     */
    public static function stale(): array
    {
        $types = [
            'section_translations'  => ['Section', '/admin/sections/'],
            'category_translations' => ['Catégorie', '/admin/categories/'],
            'project_translations'  => ['Projet', '/admin/projets/'],
            'post_translations'     => ['Article', '/admin/articles/'],
            'photo_translations'    => ['Photo', '/admin/photos/'],
            'tag_translations'      => ['Tag', '/admin/tags/'],
        ];
        $stale = [];
        $contents = Database::query('SELECT DISTINCT entity, entity_id FROM translation_sources ORDER BY entity, entity_id')->fetchAll();
        foreach ($contents as $content) {
            $table = (string) $content['entity'];
            $id = (int) $content['entity_id'];
            if (!isset($types[$table])) {
                continue;
            }
            [$type, $url] = $types[$table];
            foreach (self::staleLangs($table, $id) as $lang) {
                $stale[] = ['type' => $type, 'label' => self::label($table, $id), 'lang' => $lang, 'url' => $url . $id];
            }
        }

        return $stale;
    }

    private static function label(string $table, int $id): string
    {
        if ($table === 'section_translations') {
            $code = (string) Database::query('SELECT code FROM sections WHERE id = ?', [$id])->fetchColumn();

            return (string) (Section::definitions()['sections'][$code]['label'] ?? $code);
        }
        $column = match ($table) {
            'category_translations', 'tag_translations' => 'name',
            'photo_translations' => 'alt',
            default => 'title',
        };
        $label = (string) (self::row($table, $id, self::sourceLang(), $column)[$column] ?? '');

        return $label !== '' ? $label : 'n° ' . $id;
    }

    /** @return array<string, mixed>|null */
    private static function row(string $table, int $id, string $lang, ?string $column = null): ?array
    {
        [$fk, $columns] = self::TABLES[$table];
        $select = $column ?? implode(', ', $columns);
        $row = Database::query("SELECT {$select} FROM {$table} WHERE {$fk} = ? AND lang = ?", [$id, $lang])->fetch();

        return $row ?: null;
    }

    private static function store(string $table, int $id, string $lang, string $source, string $translation): void
    {
        Database::query(
            'INSERT INTO translation_sources (entity, entity_id, lang, source_hash, translation_hash) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE source_hash = VALUES(source_hash), translation_hash = VALUES(translation_hash)',
            [$table, $id, $lang, $source, $translation],
        );
    }

    private static function sourceLang(): string
    {
        return (string) Config::get('default_lang');
    }
}
