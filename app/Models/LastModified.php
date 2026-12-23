<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Dates de dernière modification (AAAA-MM-JJ) annoncées dans le sitemap. */
final class LastModified
{
    /** @return array<string, ?string> route fixe => date */
    public static function pages(): array
    {
        $row = Database::query(
            'SELECT
                (SELECT MAX(updated_at) FROM sections WHERE code LIKE \'home.%\') AS home,
                (SELECT MAX(updated_at) FROM sections WHERE code LIKE \'about.%\') AS about,
                (SELECT MAX(updated_at) FROM sections WHERE code LIKE \'gallery.%\') AS gallery_text,
                (SELECT MAX(updated_at) FROM photos) AS photos,
                (SELECT MAX(updated_at) FROM categories) AS categories,
                (SELECT MAX(updated_at) FROM projects WHERE status = \'published\') AS projects,
                (SELECT MAX(updated_at) FROM posts WHERE status = \'published\' AND published_at <= NOW()) AS blog,
                (SELECT MAX(updated_at) FROM sections WHERE code LIKE \'contact.%\') AS contact,
                (SELECT MAX(updated_at) FROM sections WHERE code = \'legal.notice\') AS legal,
                (SELECT MAX(updated_at) FROM sections WHERE code = \'legal.privacy\') AS privacy',
        )->fetch();

        return [
            'home'     => self::latest($row['home'], $row['photos'], $row['projects']),
            'about'    => self::latest($row['about']),
            'gallery'  => self::latest($row['gallery_text'], $row['photos'], $row['categories']),
            'projects' => self::latest($row['projects']),
            'blog'     => self::latest($row['blog']),
            'contact'  => self::latest($row['contact']),
            'legal'    => self::latest($row['legal']),
            'privacy'  => self::latest($row['privacy']),
        ];
    }

    /** @return array<int, ?string> id de catégorie => date (la catégorie ou sa photo la plus récente) */
    public static function categories(): array
    {
        $rows = Database::query(
            'SELECT c.id, c.updated_at, MAX(p.updated_at) AS photo FROM categories c
             LEFT JOIN photos p ON p.category_id = c.id GROUP BY c.id, c.updated_at',
        )->fetchAll();

        return array_column(array_map(fn ($r) => [(int) $r['id'], self::latest($r['updated_at'], $r['photo'])], $rows), 1, 0);
    }

    /** @return array<int, ?string> id de projet => date */
    public static function projects(): array
    {
        $rows = Database::query('SELECT id, updated_at FROM projects')->fetchAll();

        return array_column(array_map(fn ($r) => [(int) $r['id'], self::latest($r['updated_at'])], $rows), 1, 0);
    }

    private static function latest(?string ...$dates): ?string
    {
        $dates = array_filter($dates);

        return $dates === [] ? null : substr(max($dates), 0, 10);
    }
}
