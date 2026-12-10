<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Core\Request;
use App\Core\Response;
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
            'description' => mb_strimwidth((string) $s['intro']['body'], 0, 160, '…') ?: t('about.description'),
            'ogImage'     => $photos[(int) ($s['intro']['photo_id'] ?? 0)] ?? null,
            's'           => $s,
            'photos'      => $photos,
            'default'     => $this->app->i18n->default(),
        ]);
    }

    public function legal(Request $request): Response
    {
        return $this->legalPage('legal.notice', t('footer.legal'));
    }

    public function privacy(Request $request): Response
    {
        return $this->legalPage('legal.privacy', t('footer.privacy'));
    }

    private function legalPage(string $code, string $title): Response
    {
        $section = Section::content($code, $this->app->i18n->current());

        return $this->render('front/pages/legal', [
            'title'       => $title,
            'description' => mb_strimwidth(trim(preg_replace('/^##\s.*$/m', '', (string) $section['body']) ?? ''), 0, 160, '…') ?: null,
            'section'     => $section,
            'contentLang' => $section['translated'] ? null : $this->app->i18n->default(),
        ]);
    }
}
