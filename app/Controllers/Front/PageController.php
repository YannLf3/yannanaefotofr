<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;

/**
 * Pages en attente (phase 3) : la navigation, les URL traduites et les hreflang
 * fonctionnent déjà ; seul le contenu manque. Chaque méthode sera remplacée par
 * un vrai contrôleur (AboutController, GalleryController…).
 */
final class PageController extends Controller
{
    /** Correspondance nom de route → clé du titre dans les fichiers de langue. */
    private const TITLES = [
        'about'    => 'nav.about',
        'gallery'  => 'nav.gallery',
        'projects' => 'nav.projects',
        'blog'     => 'nav.blog',
        'contact'  => 'nav.contact',
        'legal'    => 'footer.legal',
        'privacy'  => 'footer.privacy',
    ];

    public function placeholder(Request $request): Response
    {
        $title = t(self::TITLES[$request->routeName] ?? 'nav.home');

        return $this->render('front/placeholder', ['title' => $title, 'noindex' => true]);
    }
}
