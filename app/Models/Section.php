<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;

/** Blocs éditables des pages (déclarés dans config/sections.php, contenu en base). */
final class Section
{
    /** @var array<string, mixed>|null */
    private static ?array $definitions = null;

    /** @return array{pages: array<string, string>, sections: array<string, array<string, mixed>>} */
    public static function definitions(): array
    {
        return self::$definitions ??= require dirname(__DIR__, 2) . '/config/sections.php';
    }

    /** Crée en base les sections déclarées dans la config qui n'existent pas encore. */
    public static function sync(): void
    {
        foreach (self::definitions()['sections'] as $code => $def) {
            Database::query('INSERT IGNORE INTO sections (code, page) VALUES (?, ?)', [$code, $def['page']]);
        }
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $rows = Database::query(
            'SELECT s.id, s.code, s.page, s.photo_id, s.updated_at, GROUP_CONCAT(t.lang) AS langs
             FROM sections s LEFT JOIN section_translations t ON t.section_id = s.id
             GROUP BY s.id ORDER BY s.id',
        )->fetchAll();

        // Seules les sections encore déclarées dans la config sont éditables.
        $defs = self::definitions()['sections'];

        return array_values(array_filter($rows, fn ($r) => isset($defs[$r['code']])));
    }

    /** @return array<string, mixed>|null section + 'content' [lang => champs] */
    public static function find(int $id): ?array
    {
        $row = Database::query('SELECT * FROM sections WHERE id = ?', [$id])->fetch();
        if (!$row || !isset(self::definitions()['sections'][$row['code']])) {
            return null;
        }
        $row['content'] = [];
        foreach (Database::query('SELECT lang, content FROM section_translations WHERE section_id = ?', [$id])->fetchAll() as $t) {
            $row['content'][$t['lang']] = json_decode((string) $t['content'], true) ?: [];
        }

        return $row;
    }

    /**
     * Enregistre toutes les langues d'un coup. Renvoie false si quelqu'un a modifié
     * la section entre-temps (verrou optimiste : la version envoyée n'est plus la bonne).
     *
     * @param array<string, array<string, string>> $contents [lang => [champ => valeur]]
     */
    public static function save(int $id, int $version, ?int $photoId, array $contents, int $userId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $updated = Database::query(
                'UPDATE sections SET photo_id = ?, version = version + 1, updated_by = ? WHERE id = ? AND version = ?',
                [$photoId, $userId, $id, $version],
            )->rowCount();
            if ($updated === 0) {
                $pdo->rollBack();

                return false;
            }

            $default = (string) Config::get('default_lang');
            TranslationReview::beforeSourceChange('section_translations', $id);
            // Le français d'abord : les autres langues sont comparées à sa nouvelle version
            $contents = [$default => $contents[$default] ?? []] + $contents;
            foreach ($contents as $lang => $fields) {
                $isEmpty = array_filter($fields, fn ($v) => $v !== '') === [];
                if ($isEmpty && $lang !== $default) {
                    Database::query('DELETE FROM section_translations WHERE section_id = ? AND lang = ?', [$id, $lang]);
                    TranslationReview::afterTranslationSave('section_translations', $id, $lang);
                    continue;
                }
                Database::query(
                    'INSERT INTO section_translations (section_id, lang, content) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE content = VALUES(content)',
                    [$id, $lang, json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
                );
                if ($lang !== $default) {
                    TranslationReview::afterTranslationSave('section_translations', $id, $lang);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return true;
    }

    /**
     * Contenu d'une section pour le site public : champ par champ, la langue demandée
     * sinon le français (repli). Renvoie aussi 'photo_id'.
     *
     * @return array<string, mixed>
     */
    public static function content(string $code, string $lang): array
    {
        $rows = Database::query(
            'SELECT s.photo_id, t.lang, t.content FROM sections s
             LEFT JOIN section_translations t ON t.section_id = s.id AND t.lang IN (?, ?)
             WHERE s.code = ?',
            [$lang, Config::get('default_lang'), $code],
        )->fetchAll();

        $byLang = [];
        $photoId = null;
        foreach ($rows as $r) {
            $photoId = $r['photo_id'] !== null ? (int) $r['photo_id'] : null;
            if ($r['lang'] !== null) {
                $byLang[$r['lang']] = json_decode((string) $r['content'], true) ?: [];
            }
        }

        $fields = array_keys(self::definitions()['sections'][$code]['fields'] ?? []);
        $default = (string) Config::get('default_lang');
        // 'translated' : faux dès qu'un champ rempli en français manque dans la langue
        // demandée (la page affiche alors du français : lang="fr" sur le contenu).
        // 'fallback' : liste des champs affichés en français faute de traduction.
        $content = ['photo_id' => $photoId, 'translated' => true, 'fallback' => []];
        foreach ($fields as $field) {
            $value = $byLang[$lang][$field] ?? '';
            $fallback = $byLang[$default][$field] ?? '';
            if ($value === '' && $fallback !== '' && $lang !== $default) {
                $content['translated'] = false;
                $content['fallback'][] = $field;
            }
            $content[$field] = $value !== '' ? $value : $fallback;
        }

        return $content;
    }
}
