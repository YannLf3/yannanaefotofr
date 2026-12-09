<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;

/**
 * « / » → « /fr/ », « /en/ » ou « /es/ » selon la langue du navigateur.
 * 302 (temporaire) car la cible dépend du visiteur ; Vary indique aux caches
 * que la réponse change selon Accept-Language.
 */
final class LocaleRedirectController extends Controller
{
    public function redirect(Request $request): Response
    {
        $lang = $this->app->i18n->negotiate($request->header('accept-language'));

        return Response::redirect($this->app->router->url('home', [], $lang), 302)
            ->withHeader('Vary', 'Accept-Language')
            ->withHeader('Cache-Control', 'private, no-cache');
    }
}
