<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Picture;
use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Models\Category;
use App\Models\Photo;
use App\Models\Section;
use App\Models\Translation;

/** Galerie : index des 6 catégories, puis une page par catégorie. */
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
            'others'      => $others,
            // Texte en français affiché sur une page EN/ES : on le signale aux lecteurs d'écran.
            'contentLang' => $current['translated'] ? null : $this->app->i18n->default(),
        ]);
    }
}
