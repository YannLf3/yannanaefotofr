<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\App;
use App\Core\Config;
use App\Core\Database;
use App\Core\Picture;
use App\Core\Slug;
use App\Core\Translator;

/** Photos de la médiathèque (fichiers générés par ImageProcessor). */
final class Photo
{
    public const TABLE_TR = 'photo_translations';
    /** Largeurs générées pour chaque photo (srcset). */
    public const WIDTHS = [640, 1280, 2400];

    /**
     * @param int|null|false $categoryId  false = toutes ; null = sans catégorie ; int = une catégorie
     * @param bool           $missingOnly seulement les photos sans description française
     * @return list<array<string, mixed>>
     */
    public static function list(int|null|false $categoryId = false, bool $missingOnly = false): array
    {
        $conditions = [];
        $params = [Config::get('default_lang')];
        if ($categoryId === null) {
            $conditions[] = 'p.category_id IS NULL';
        } elseif ($categoryId !== false) {
            $conditions[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($missingOnly) {
            $conditions[] = "COALESCE(t.alt, '') = ''";
        }
        $where = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';

        return Database::query(
            "SELECT p.*, t.alt FROM photos p
             LEFT JOIN photo_translations t ON t.photo_id = p.id AND t.lang = ?
             {$where} ORDER BY p.category_id IS NULL, p.category_id, p.position, p.id DESC",
            $params,
        )->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query('SELECT * FROM photos WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['translations'] = Translation::forEntity(self::TABLE_TR, 'photo_id', $id);

        return $row;
    }

    /** Photos sans description française : absentes du site (voir visibleInCategory). */
    public static function countMissingAlt(): int
    {
        return (int) Database::query(
            "SELECT COUNT(*) FROM photos p
             LEFT JOIN photo_translations t ON t.photo_id = p.id AND t.lang = ?
             WHERE COALESCE(t.alt, '') = ''",
            [Config::get('default_lang')],
        )->fetchColumn();
    }

    public static function existsBySource(string $sha256Binary): ?int
    {
        $id = Database::query('SELECT id FROM photos WHERE source_sha256 = ?', [$sha256Binary])->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /** @param array{file_key: string, source_sha256: string, width: int, height: int, dominant_color: string, has_avif: bool} $data */
    public static function create(array $data, ?int $categoryId, string $altFr, int $userId): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $position = (int) Database::query(
                'SELECT COALESCE(MAX(position) + 1, 0) FROM photos WHERE category_id <=> ?',
                [$categoryId],
            )->fetchColumn();
            Database::query(
                'INSERT INTO photos (category_id, file_key, source_sha256, width, height, dominant_color, has_avif, position, uploaded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$categoryId, $data['file_key'], $data['source_sha256'], $data['width'], $data['height'],
                 $data['dominant_color'], (int) $data['has_avif'], $position, $userId],
            );
            $id = (int) $pdo->lastInsertId();
            Translation::save(self::TABLE_TR, 'photo_id', $id, (string) Config::get('default_lang'), ['alt' => $altFr, 'caption' => null]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $id;
    }

    /**
     * @param array<string, array{alt: string, caption: ?string, place: ?string}> $translations
     * @param string|null $takenOn « AAAA », « AAAA-MM » ou « AAAA-MM-JJ » (validé par le contrôleur)
     */
    public static function update(int $id, ?int $categoryId, bool $visible, array $translations, ?string $takenOn, int $focalX, int $focalY): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $current = Database::query('SELECT category_id FROM photos WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
            $currentCategory = $current === null || $current === false ? null : (int) $current;
            // Changement de catégorie : la photo va à la fin de sa nouvelle catégorie.
            $position = $currentCategory !== $categoryId
                ? (int) Database::query('SELECT COALESCE(MAX(position) + 1, 0) FROM photos WHERE category_id <=> ?', [$categoryId])->fetchColumn()
                : null;
            Database::query(
                'UPDATE photos SET category_id = ?, is_visible = ?, position = COALESCE(?, position),
                        taken_on = ?, focal_x = ?, focal_y = ? WHERE id = ?',
                [$categoryId, (int) $visible, $position, $takenOn, $focalX, $focalY, $id],
            );
            foreach ($translations as $lang => $fields) {
                Translation::save(self::TABLE_TR, 'photo_id', $id, $lang, $fields);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Nombre de photos décrites en français dont la description manque dans une autre langue. */
    public static function countUntranslated(): int
    {
        return count(self::untranslated());
    }

    /**
     * Traduit et enregistre un lot de photos. Une traduction déjà saisie n'est jamais remplacée.
     *
     * @return int nombre de photos complétées
     */
    public static function translateMissing(Translator $translator, int $limit): int
    {
        $batch = array_slice(self::untranslated(), 0, $limit, true);
        if ($batch === []) {
            return 0;
        }
        $fields = [];
        foreach ($batch as $id => $photo) {
            foreach (['alt', 'caption'] as $column) {
                if ($photo[$column] !== '') {
                    $fields[] = ['name' => $id . '.' . $column, 'rich' => false, 'value' => $photo[$column]];
                }
            }
        }
        $translations = $translator->fields($fields, Translation::otherLangs());

        $done = 0;
        foreach ($batch as $id => $photo) {
            $complete = true;
            foreach ($photo['langs'] as $lang) {
                $alt = $translations[$lang][$id . '.alt'] ?? '';
                if ($alt === '') {
                    $complete = false;
                    continue;
                }
                $values = ['alt' => mb_substr($alt, 0, 250)];
                $caption = $translations[$lang][$id . '.caption'] ?? '';
                if ($caption !== '') {
                    $values['caption'] = mb_substr($caption, 0, 500);
                }
                Translation::save(self::TABLE_TR, 'photo_id', $id, $lang, $values);
            }
            $done += (int) $complete;
        }

        return $done;
    }

    /** @return array<int, array{alt: string, caption: string, langs: list<string>}> */
    private static function untranslated(): array
    {
        $photos = [];
        foreach (Translation::otherLangs() as $lang) {
            $rows = Database::query(
                "SELECT f.photo_id, f.alt, f.caption FROM photo_translations f
                 LEFT JOIN photo_translations t ON t.photo_id = f.photo_id AND t.lang = ?
                 WHERE f.lang = ? AND f.alt <> '' AND COALESCE(t.alt, '') = ''
                 ORDER BY f.photo_id",
                [$lang, Config::get('default_lang')],
            )->fetchAll();
            foreach ($rows as $row) {
                $id = (int) $row['photo_id'];
                $photos[$id] ??= ['alt' => (string) $row['alt'], 'caption' => (string) $row['caption'], 'langs' => []];
                $photos[$id]['langs'][] = $lang;
            }
        }
        ksort($photos);

        return $photos;
    }

    /** Nombre d'endroits où la photo est utilisée (affiché avant suppression). */
    public static function usage(int $id): int
    {
        return (int) Database::query(
            'SELECT (SELECT COUNT(*) FROM project_photos WHERE photo_id = ?)
                  + (SELECT COUNT(*) FROM post_photos WHERE photo_id = ?)
                  + (SELECT COUNT(*) FROM sections WHERE photo_id = ?)
                  + (SELECT COUNT(*) FROM projects WHERE cover_photo_id = ?)
                  + (SELECT COUNT(*) FROM posts WHERE cover_photo_id = ?)
                  + (SELECT COUNT(*) FROM categories WHERE cover_photo_id = ?)',
            [$id, $id, $id, $id, $id, $id],
        )->fetchColumn();
    }

    /** Supprime la ligne (les clés étrangères détachent la photo partout). Renvoie sa clé de fichier. */
    public static function delete(int $id): ?string
    {
        $key = Database::query('SELECT file_key FROM photos WHERE id = ?', [$id])->fetchColumn();
        if ($key === false) {
            return null;
        }
        Database::query('DELETE FROM photos WHERE id = ?', [$id]);

        return (string) $key;
    }

    /**
     * Lieux déjà saisis, avec leurs traductions, les plus récents d'abord (sans doublons).
     *
     * @return list<array<string, string>> [['fr' => …, 'en' => …], …]
     */
    public static function knownPlaces(): array
    {
        $byPhoto = [];
        foreach (Database::query('SELECT photo_id, lang, place FROM photo_translations WHERE place <> \'\' ORDER BY photo_id DESC')->fetchAll() as $row) {
            $byPhoto[(int) $row['photo_id']][(string) $row['lang']] = (string) $row['place'];
        }

        return array_values(array_unique($byPhoto, SORT_REGULAR));
    }

    // ---- Page d'une photo --------------------------------------------------

    /** @var array<string, array<int, string>> langue => [catégorie => slug] */
    private static array $categorySlugs = [];

    /**
     * Titre pour les moteurs : la description puis le lieu, que les gens recherchent
     * (« Refuge Casinei »). Sans lieu, le nom du site le remplace.
     */
    public static function metaTitle(string $alt, string $place, string $siteName): string
    {
        $end = $place !== '' ? cut($place, 40) : $siteName;

        return cut($alt, max(25, 65 - mb_strlen($end))) . ' — ' . $end;
    }

    /**
     * Description pour les moteurs : légende, sujet, lieu et date, sans répétition.
     */
    public static function metaDescription(string $alt, string $caption, string $place, string $date): string
    {
        $where = implode(', ', array_filter([$place, $date]));
        $parts = array_unique(array_filter([$caption, $alt, $where]));

        return cut(implode(' ', array_map(static fn (string $p): string => preg_match('/[.!?…]$/u', $p) === 1 ? $p : $p . '.', $parts)), 160);
    }

    /**
     * Description structurée (schema.org), avec auteur et conditions d'utilisation :
     * Google Images peut afficher « Sous licence » et le lien pour demander l'accord.
     *
     * @param array<string, mixed> $photo
     * @return array<string, mixed>
     */
    public static function structured(array $photo): array
    {
        $baseUrl = rtrim((string) Config::get('app.url'), '/');
        $place = trim((string) ($photo['place'] ?? ''));
        $caption = trim((string) ($photo['caption'] ?? ''));

        return array_filter([
            '@type'              => 'ImageObject',
            'name'               => (string) ($photo['alt'] ?? ''),
            'description'        => $caption,
            'contentUrl'         => Picture::absoluteUrl($photo),
            'contentLocation'    => $place !== '' ? ['@type' => 'Place', 'name' => $place] : null,
            'dateCreated'        => (string) ($photo['taken_on'] ?? ''),
            'creditText'         => brand('name'),
            'creator'            => ['@type' => 'Organization', 'name' => brand('name')],
            'copyrightNotice'    => '© ' . brand('name'),
            'license'            => $baseUrl . route('legal'),
            'acquireLicensePage' => $baseUrl . route('contact'),
        ]);
    }

    /** « 42-lac-au-matin » : le numéro identifie la photo, le texte vient de sa description. */
    public static function slugFor(int $id, string $alt): string
    {
        $text = Slug::from($alt, 60);

        return $text === '' ? (string) $id : $id . '-' . $text;
    }

    /**
     * Adresse de la page d'une photo (colonnes SITE_COLUMNS + alt), ou null si elle
     * n'en a pas : masquée, sans description ou sans catégorie.
     *
     * @param array<string, mixed> $photo
     */
    public static function pageUrl(array $photo): ?string
    {
        $lang = App::instance()->i18n->current();
        self::$categorySlugs[$lang] ??= array_column(Category::forSite($lang), 'slug', 'id');
        $category = self::$categorySlugs[$lang][(int) ($photo['category_id'] ?? 0)] ?? null;
        $alt = (string) ($photo['alt'] ?? '');
        if ($category === null || $alt === '' || empty($photo['is_visible'])) {
            return null;
        }

        return route('gallery.photo', ['slug' => (string) $category, 'photo' => self::slugFor((int) $photo['id'], $alt)]);
    }

    /**
     * Adresses d'une page photo dans chaque langue : « all » pour le menu des langues
     * (repli sur le français), « translated » pour hreflang et le sitemap.
     *
     * @param array<string, string> $categorySlugs lang => slug
     * @param array<string, string> $alts          lang => description
     * @return array{all: array<string, string>, translated: array<string, string>}
     */
    public static function pagePaths(int $id, array $categorySlugs, array $alts): array
    {
        $app = App::instance();
        $default = $app->i18n->default();
        $all = $translated = [];
        foreach ($app->i18n->codes() as $lang) {
            $category = $categorySlugs[$lang] ?? $categorySlugs[$default] ?? null;
            $alt = ($alts[$lang] ?? '') !== '' ? $alts[$lang] : ($alts[$default] ?? '');
            if ($category === null || $alt === '') {
                continue;
            }
            $all[$lang] = $app->router->url('gallery.photo', ['slug' => $category, 'photo' => self::slugFor($id, $alt)], $lang);
            if (isset($categorySlugs[$lang]) && ($alts[$lang] ?? '') !== '') {
                $translated[$lang] = $all[$lang];
            }
        }

        return ['all' => $all, 'translated' => $translated];
    }

    /** @return array<int, array{category_id: int, file_key: string, alts: array<string, string>}> photos visibles et décrites */
    public static function altsForSitemap(): array
    {
        $rows = Database::query(
            'SELECT p.id, p.category_id, p.file_key, t.lang, t.alt FROM photos p
             JOIN photo_translations f ON f.photo_id = p.id AND f.lang = ? AND f.alt <> \'\'
             JOIN photo_translations t ON t.photo_id = p.id
             WHERE p.is_visible = 1 AND p.category_id IS NOT NULL
             ORDER BY p.category_id, p.position, p.id DESC',
            [Config::get('default_lang')],
        )->fetchAll();
        $photos = [];
        foreach ($rows as $row) {
            $photos[(int) $row['id']]['category_id'] = (int) $row['category_id'];
            $photos[(int) $row['id']]['file_key'] = (string) $row['file_key'];
            $photos[(int) $row['id']]['alts'][(string) $row['lang']] = (string) $row['alt'];
        }

        return $photos;
    }

    /** URL publique d'une variante. */
    public static function url(string $fileKey, int $width, string $ext = 'webp'): string
    {
        return '/uploads/photos/' . substr($fileKey, 0, 2) . '/' . $fileKey . '-' . $width . '.' . $ext;
    }

    /**
     * srcset avec les largeurs RÉELLES : une photo de 1000 px n'a pas de vraie variante
     * 2400 (on ne l'agrandit pas), donc on annonce 1000w.
     *
     * @param array<string, mixed> $photo
     */
    public static function srcset(array $photo, string $ext = 'webp'): string
    {
        $parts = [];
        $seen = [];
        foreach (self::WIDTHS as $w) {
            $real = min($w, (int) $photo['width']);
            if (isset($seen[$real])) {
                continue;
            }
            $seen[$real] = true;
            $parts[] = self::url((string) $photo['file_key'], $w, $ext) . ' ' . $real . 'w';
        }

        return implode(', ', $parts);
    }
    // ---- Site public -------------------------------------------------------

    /** Colonnes utiles à l'affichage (Picture::render + textes traduits). */
    public const SITE_COLUMNS = 'p.id, p.category_id, p.file_key, p.width, p.height, p.dominant_color, p.has_avif, p.taken_on, p.focal_x, p.focal_y, p.is_visible';

    /**
     * Photos d'une catégorie affichées sur le site, dans l'ordre du BO.
     * Règle : visible ET description (alt) française renseignée. Une photo sans
     * description reste dans le BO (« Description à écrire ») : pas d'image muette
     * pour les lecteurs d'écran.
     *
     * @return list<array<string, mixed>>
     */
    public static function visibleInCategory(int $categoryId, string $lang): array
    {
        return Database::query(
            'SELECT ' . self::SITE_COLUMNS . ', ' . Translation::coalesce(['alt', 'caption', 'place']) . '
             FROM photos p
             JOIN photo_translations f ON f.photo_id = p.id AND f.lang = ?
             LEFT JOIN photo_translations t ON t.photo_id = p.id AND t.lang = ?
             WHERE p.category_id = ? AND p.is_visible = 1 AND f.alt <> \'\'
             ORDER BY p.position, p.id DESC',
            [Config::get('default_lang'), $lang, $categoryId],
        )->fetchAll();
    }

    /**
     * Photos choisies dans le BO (image d'un bloc, couverture), indexées par id.
     *
     * @param list<int> $ids
     * @return array<int, array<string, mixed>>
     */
    public static function byIds(array $ids, string $lang): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return [];
        }
        $in = implode(', ', array_fill(0, count($ids), '?'));
        $rows = Database::query(
            'SELECT ' . self::SITE_COLUMNS . ', ' . Translation::coalesce(['alt', 'caption', 'place']) . '
             FROM photos p
             LEFT JOIN photo_translations f ON f.photo_id = p.id AND f.lang = ?
             LEFT JOIN photo_translations t ON t.photo_id = p.id AND t.lang = ?
             WHERE p.id IN (' . $in . ')',
            array_merge([Config::get('default_lang'), $lang], $ids),
        )->fetchAll();

        return array_column($rows, null, 'id');
    }
}
