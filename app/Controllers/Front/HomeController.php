<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\Picture;
use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use App\Models\Photo;
use App\Models\Project;
use App\Models\Section;
use App\Models\Setting;

/**
 * Accueil : les sections de la maquette V4, toutes alimentées par la base.
 * Les photos de tous les blocs sont lues en UNE requête (Photo::byIds).
 */
final class HomeController extends Controller
{
    /** Nombre de projets montrés sur l'accueil (les autres sont sur /projets). */
    private const PROJECTS_ON_HOME = 4;

    public function index(Request $request): Response
    {
        $lang = $this->app->i18n->current();

        $s = [];
        foreach (['hero', 'name_grid', 'about', 'gallery', 'quote', 'projects', 'donate'] as $key) {
            $s[$key] = Section::content('home.' . $key, $lang);
        }
        $categories = Category::forSite($lang);
        $projects = array_slice(Project::published($lang), 0, self::PROJECTS_ON_HOME);

        $photos = Photo::byIds(array_merge(
            array_column($s, 'photo_id'),
            array_column($categories, 'cover_id'),
            array_column($projects, 'cover_photo_id'),
        ), $lang);

        $baseUrl = rtrim((string) config('app.url'), '/');

        $email = (string) Setting::get('contact_email');

        // Photos de l'accueil et projets mis en avant, décrits pour les moteurs et les agents
        $gallery = array_values(array_map(static fn (array $p): array => [
            '@type'      => 'ImageObject',
            'contentUrl' => Picture::absoluteUrl($p),
            'name'       => (string) ($p['alt'] ?? ''),
        ], array_slice($photos, 0, 12)));
        $projectItems = [];
        foreach ($projects as $i => $project) {
            $projectItems[] = [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => (string) $project['title'],
                'url'      => $baseUrl . route('projects.show', ['slug' => (string) $project['slug']]),
            ];
        }

        return $this->render('front/home', [
            'title'       => null, // accueil : « Nom du site — sous-titre »
            // Texte du BO non traduit : description fixe dans la langue de la page
            'description' => in_array('lead', $s['about']['fallback'], true) ? t('home.description') : ($s['about']['lead'] ?: t('home.description')),
            'ogImage'     => $photos[$s['name_grid']['photo_id'] ?? 0] ?? null,
            'jsonLd'      => [[
                '@context'   => 'https://schema.org',
                '@type'      => 'WebSite',
                'name'       => brand('name'),
                'url'        => $baseUrl . route('home'),
                'inLanguage' => $lang,
            ], [
                // Logo pour les moteurs de recherche (carré, ≥ 112 px)
                '@context' => 'https://schema.org',
                '@type'    => 'Organization',
                'name'     => brand('name'),
                'url'      => $baseUrl . route('home'),
                'logo'     => $baseUrl . '/icons/icon-512.png',
                // Comptes officiels (Réglages du BO) : relie le site à ses réseaux
                'sameAs'   => array_values(array_filter([
                    Setting::get('social_instagram'),
                    Setting::get('social_facebook'),
                    Setting::get('social_x'),
                ])),
            ] + ($email === '' ? [] : [
                'email'        => $email,
                'contactPoint' => [
                    '@type'             => 'ContactPoint',
                    'contactType'       => 'customer support',
                    'email'             => $email,
                    'url'               => $baseUrl . route('contact'),
                    'availableLanguage' => $this->app->i18n->codes(),
                ],
            ]), [
                '@context' => 'https://schema.org',
                '@type'    => 'ImageGallery',
                'name'     => brand('name'),
                'url'      => $baseUrl . route('gallery'),
                'image'    => $gallery,
            ], [
                '@context'        => 'https://schema.org',
                '@type'           => 'ItemList',
                'name'            => t('nav.projects'),
                'itemListElement' => $projectItems,
            ]],
            's'           => $s,
            'categories'  => $categories,
            'projects'    => $projects,
            'photos'      => $photos,
            'donationUrl' => Setting::get('donation_url'),
        ]);
    }
}
