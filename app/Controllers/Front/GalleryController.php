<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Database;
use App\Core\Picture;
use App\Core\RedirectException;
use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Core\Slug;
use App\Models\Category;
use App\Models\Photo;
use App\Models\Section;
use App\Models\Translation;

/** Galerie : index des catégories, puis une page par catégorie. */
final class GalleryController extends FrontController
{
    public function index(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $section = Section::content('gallery.index', $lang);
        $categories = Category::forSite($lang);
        $covers = Photo::byIds(array_column($categories, 'cover_id'), $lang);
        $title = trim(str_replace('*', '', (string) $section['title'])) ?: t('gallery.title');

        return $this->render('front/gallery/index', [
            'title'       => $title,
            'description' => RichText::plainText((string) $section['intro']) ?: t('gallery.description'),
            'ogImage'     => $covers[(int) ($categories[0]['cover_id'] ?? 0)] ?? null,
            'section'     => $section,
            'categories'  => $categories,
            'covers'      => $covers,
        ]);
    }

    public function category(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $slug = $request->attributes['slug'];
        $id = Translation::idBySlug(Category::TABLE_TR, 'category_id', $slug, $lang) ?? $this->notFound();

        $categories = Category::forSite($lang);
        $current = null;
        foreach ($categories as $cat) {
            if ((int) $cat['id'] === $id) {
                $current = $cat;
            }
        }
        if ($current === null) {
            $this->notFound();
        }
        $this->redirectIfSlugDiffers($slug, (string) $current['slug'], 'gallery.category');
        $this->shareSlugAlternates('gallery.category', Translation::slugs(Category::TABLE_TR, 'category_id', $id));

        $photos = Photo::visibleInCategory($id, $lang);
        $others = array_values(array_filter($categories, fn ($c) => (int) $c['id'] !== $id));

        // Filtre par lieu (?lieu=…) : des liens ordinaires, donc utilisable sans JavaScript
        $places = self::places($photos);
        $total = count($photos);
        $place = $request->queryString('lieu');
        if (isset($places[$place])) {
            $photos = array_values(array_filter($photos, fn (array $p): bool => Slug::from((string) $p['place_fr'], 60) === $place));
        } else {
            $place = null;
        }
        $baseUrl = rtrim((string) config('app.url'), '/');

        return $this->render('front/gallery/category', [
            'title'       => (string) $current['name'],
            'description' => mb_strimwidth((string) ($current['meta_description'] ?: RichText::plainText((string) $current['intro']) ?: t('gallery.category_description', ['name' => (string) $current['name']])), 0, 160, '…'),
            'ogImage'     => $photos[0] ?? null,
            'jsonLd'      => [[
                '@context' => 'https://schema.org',
                '@type'    => 'ImageGallery',
                'name'     => (string) $current['name'],
                'url'      => $baseUrl . route('gallery.category', ['slug' => (string) $current['slug']]),
                'image'    => array_map(fn ($p) => Picture::absoluteUrl($p), array_slice($photos, 0, 20)),
            ]],
            'category'    => $current,
            'photos'      => $photos,
            'places'      => $places,
            'place'       => $place,
            'total'       => $total,
            'others'      => $others,
            // Texte en français affiché sur une page EN/ES : on le signale aux lecteurs d'écran.
            'contentLang' => $current['translated'] ? null : $this->app->i18n->default(),
        ]);
    }

    /** Page d'une photo : /{galerie}/{catégorie}/{numéro-description}. */
    public function photo(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $given = (string) $request->attributes['photo'];
        if (preg_match('/^(\d{1,9})(?:-|$)/', $given, $m) !== 1) {
            $this->notFound();
        }
        $id = (int) $m[1];
        $photo = Photo::byIds([$id], $lang)[$id] ?? $this->notFound();
        $url = Photo::pageUrl($photo) ?? $this->notFound();
        // Ancienne description, autre catégorie ou autre langue : une seule adresse par photo
        if ($url !== route('gallery.photo', ['slug' => (string) $request->attributes['slug'], 'photo' => $given])) {
            throw new RedirectException($url);
        }

        $categoryId = (int) $photo['category_id'];
        $category = array_column(Category::forSite($lang), null, 'id')[$categoryId];
        $photos = Photo::visibleInCategory($categoryId, $lang);
        $index = array_search($id, array_map(fn (array $p): int => (int) $p['id'], $photos), true);
        if ($index === false) {
            $this->notFound();
        }
        $photo = $photos[$index];

        $alts = array_column(Database::query('SELECT lang, alt FROM photo_translations WHERE photo_id = ?', [$id])->fetchAll(), 'alt', 'lang');
        $paths = Photo::pagePaths($id, Translation::slugs(Category::TABLE_TR, 'category_id', $categoryId), $alts);
        $this->app->view->share('alternates', $paths['all']);
        $this->app->view->share('hreflangs', $paths['translated']);

        $alt = (string) $photo['alt'];
        $caption = trim((string) $photo['caption']);
        $place = trim((string) $photo['place']);
        $title = mb_strimwidth($alt, 0, 70, '…');
        $baseUrl = rtrim((string) config('app.url'), '/');

        return $this->render('front/gallery/photo', [
            'title'       => $title,
            'description' => mb_strimwidth($caption !== '' ? $caption : $alt . ($place !== '' ? ' — ' . $place : ''), 0, 160, '…'),
            'ogImage'     => $photo,
            'jsonLd'      => [array_filter([
                '@context'        => 'https://schema.org',
                '@type'           => 'ImageObject',
                'name'            => $title,
                'description'     => $caption !== '' ? $caption : $alt,
                'url'             => $baseUrl . $url,
                'contentUrl'      => Picture::absoluteUrl($photo),
                'contentLocation' => $place !== '' ? ['@type' => 'Place', 'name' => $place] : null,
                'dateCreated'     => (string) $photo['taken_on'],
                'creditText'      => brand('name'),
                'creator'         => ['@type' => 'Organization', 'name' => brand('name')],
            ])],
            'photo'       => $photo,
            'category'    => $category,
            'previous'    => count($photos) > 1 ? $photos[($index - 1 + count($photos)) % count($photos)] : null,
            'next'        => count($photos) > 1 ? $photos[($index + 1) % count($photos)] : null,
            'position'    => $index + 1,
            'total'       => count($photos),
        ]);
    }

    /**
     * Lieux d'une série, les plus fournis d'abord. La clé vient du nom français : la même
     * adresse dans toutes les langues. Moins de deux lieux : pas de filtre.
     *
     * @param list<array<string, mixed>> $photos
     * @return array<string, array{label: string, count: int}>
     */
    private static function places(array $photos): array
    {
        $places = [];
        foreach ($photos as $photo) {
            $key = Slug::from((string) $photo['place_fr'], 60);
            if ($key === '') {
                continue;
            }
            $places[$key] ??= ['label' => (string) $photo['place'], 'count' => 0];
            $places[$key]['count']++;
        }
        uasort($places, fn (array $a, array $b): int => [$b['count'], $a['label']] <=> [$a['count'], $b['label']]);

        return count($places) > 1 ? $places : [];
    }
}
