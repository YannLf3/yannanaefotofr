<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Request;
use App\Core\Response;
use App\Core\RichText;
use App\Models\Photo;
use App\Models\Section;

/** Pages au contenu fixe, rédigé dans le BO : « Nous », mentions légales, confidentialité. */
final class PageController extends FrontController
{
    public function about(Request $request): Response
    {
        $lang = $this->app->i18n->current();
        $s = [];
        foreach (['intro', 'yann', 'anae'] as $key) {
            $s[$key] = Section::content('about.' . $key, $lang);
        }
        $photos = Photo::byIds(array_column($s, 'photo_id'), $lang);

        return $this->render('front/pages/about', [
            'title'       => t('about.title'),
            'metaTitle'   => t('about.meta_title') . ' — ' . brand('name'),
            'description' => in_array('body', $s['intro']['fallback'], true)
                ? t('about.description')
                : (RichText::plainText((string) $s['intro']['body']) ?: t('about.description')),
            'ogImage'     => $photos[(int) ($s['intro']['photo_id'] ?? 0)] ?? null,
            'jsonLd'      => [[
                '@context' => 'https://schema.org',
                '@type'    => 'AboutPage',
                'name'     => t('about.title'),
                'url'      => rtrim((string) config('app.url'), '/') . route('about'),
            ]],
            's'           => $s,
            'photos'      => $photos,
            'default'     => $this->app->i18n->default(),
        ]);
    }

    public function legal(Request $request): Response
    {
        return $this->legalPage('legal.notice', t('footer.legal'), t('footer.legal_description', ['name' => brand('name')]));
    }

    public function privacy(Request $request): Response
    {
        return $this->legalPage('legal.privacy', t('footer.privacy'), t('footer.privacy_description', ['name' => brand('name')]));
    }

    /** La description est fixe : le début du texte légal (adresse, SIRET) ferait un mauvais extrait de recherche. */
    private function legalPage(string $code, string $title, string $description): Response
    {
        $section = Section::content($code, $this->app->i18n->current());

        return $this->render('front/pages/legal', [
            'title'       => $title,
            'description' => $description,
            'section'     => $section,
            'contentLang' => $section['translated'] ? null : $this->app->i18n->default(),
        ]);
    }
}
