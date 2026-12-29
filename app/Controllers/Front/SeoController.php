<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use App\Models\LastModified;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Project;
use App\Models\Rubrics;
use App\Models\Translation;

/**
 * sitemap.xml et robots.txt, générés à la volée.
 *
 * Sitemap : une entrée <url> par page ET par langue traduite, chacune avec la liste
 * de ses équivalents (xhtml:link hreflang) — format recommandé par Google pour un
 * site multilingue. Une langue non traduite n'est pas listée (elle n'afficherait que
 * le texte français de repli).
 */
final class SeoController extends Controller
{
    /** Pages fixes : leurs URL existent dans toutes les langues. */
    private const STATIC_ROUTES = ['home', 'about', 'gallery', 'projects', 'blog', 'contact', 'legal', 'privacy'];

    public function sitemap(Request $request): Response
    {
        $base = rtrim((string) Config::get('app.url'), '/');
        $router = $this->app->router;
        $codes = $this->app->i18n->codes();
        $groups = []; // chaque groupe : [lang => chemin], + lastmod facultatif

        $pageDates = LastModified::pages();
        foreach (array_diff(self::STATIC_ROUTES, Rubrics::empty()) as $route) {
            $urls = [];
            foreach ($codes as $lang) {
                $urls[$lang] = $router->url($route, [], $lang);
            }
            $groups[] = ['urls' => $urls, 'lastmod' => $pageDates[$route] ?? null];
        }

        // Slugs lus en une requête par type (et non une par catégorie, projet ou article)
        $ids = static fn (array $rows): array => array_map(static fn (array $r): int => (int) $r['id'], $rows);

        $categories = Category::all();
        $slugs = Translation::slugsMany(Category::TABLE_TR, 'category_id', $ids($categories));
        $dates = LastModified::categories();
        foreach ($categories as $cat) {
            $groups[] = ['urls' => $this->slugUrls('gallery.category', $slugs[(int) $cat['id']] ?? []), 'lastmod' => $dates[(int) $cat['id']] ?? null];
        }

        foreach (Photo::altsForSitemap() as $id => $photo) {
            $paths = Photo::pagePaths($id, $slugs[$photo['category_id']] ?? [], $photo['alts']);
            if ($paths['translated'] !== []) {
                $groups[] = ['urls' => $paths['translated'], 'lastmod' => $dates[$photo['category_id']] ?? null, 'image' => Photo::url($photo['file_key'], 1280)];
            }
        }

        $projects = Project::published($this->app->i18n->default());
        $slugs = Translation::slugsMany(Project::TABLE_TR, 'project_id', $ids($projects));
        $dates = LastModified::projects();
        foreach ($projects as $project) {
            $groups[] = ['urls' => $this->slugUrls('projects.show', $slugs[(int) $project['id']] ?? []), 'lastmod' => $dates[(int) $project['id']] ?? null];
        }

        $posts = Post::onlineIds();
        $slugs = Translation::slugsMany(Post::TABLE_TR, 'post_id', $ids($posts));
        foreach ($posts as $post) {
            $groups[] = [
                'urls'    => $this->slugUrls('blog.show', $slugs[(int) $post['id']] ?? []),
                'lastmod' => substr((string) $post['updated_at'], 0, 10),
            ];
        }

        $default = $this->app->i18n->default();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($groups as $group) {
            $links = '';
            foreach ($group['urls'] as $lang => $path) {
                $links .= '    <xhtml:link rel="alternate" hreflang="' . e($lang) . '" href="' . e($base . $path) . '"/>' . "\n";
            }
            if (isset($group['urls'][$default])) {
                $links .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . e($base . $group['urls'][$default]) . '"/>' . "\n";
            }
            if (isset($group['image'])) {
                $links .= '    <image:image><image:loc>' . e($base . $group['image']) . "</image:loc></image:image>\n";
            }
            foreach ($group['urls'] as $path) {
                $xml .= "  <url>\n    <loc>" . e($base . $path) . "</loc>\n"
                    . ($group['lastmod'] ? '    <lastmod>' . e($group['lastmod']) . "</lastmod>\n" : '')
                    . $links . "  </url>\n";
            }
        }
        $xml .= "</urlset>\n";

        return (new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']))
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function robots(Request $request): Response
    {
        $base = rtrim((string) Config::get('app.url'), '/');
        $body = "User-agent: *\nContent-Signal: search=yes, ai-input=yes, ai-train=no\nDisallow: /admin\nDisallow: /api/\n\nSitemap: {$base}/sitemap.xml\n";

        return (new Response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']))
            ->withHeader('Cache-Control', 'public, max-age=86400');
    }

    /**
     * @param array<string, string> $slugs lang => slug
     * @return array<string, string> lang => chemin, langues traduites uniquement
     */
    private function slugUrls(string $route, array $slugs): array
    {
        $urls = [];
        foreach ($this->app->i18n->codes() as $lang) {
            if (isset($slugs[$lang])) {
                $urls[$lang] = $this->app->router->url($route, ['slug' => $slugs[$lang]], $lang);
            }
        }

        return $urls;
    }
}
