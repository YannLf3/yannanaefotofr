<?php

declare(strict_types=1);

use App\Controllers\Front\HomeController;
use App\Controllers\Front\LocaleRedirectController;
use App\Controllers\Front\PageController;
use App\Core\Router;

/*
 * Table des routes. {@clé} = segment traduit (resources/lang/xx.php → routes.clé).
 * L'ordre compte : une route fixe doit précéder une route à paramètre qui la recouvre
 * (ex. /blog/tag/{slug} avant /blog/{slug}).
 */
return static function (Router $router): void {
    $router->global('GET', '/', 'root', [LocaleRedirectController::class, 'redirect']);

    $router->localized('GET', '/', 'home', [HomeController::class, 'index']);

    // Pages dont le contenu arrive en phase 3 (squelette commun en attendant).
    $router->localized('GET', '/{@about}', 'about', [PageController::class, 'placeholder']);
    $router->localized('GET', '/{@gallery}', 'gallery', [PageController::class, 'placeholder']);
    $router->localized('GET', '/{@projects}', 'projects', [PageController::class, 'placeholder']);
    $router->localized('GET', '/{@blog}', 'blog', [PageController::class, 'placeholder']);
    $router->localized('GET', '/{@contact}', 'contact', [PageController::class, 'placeholder']);
    $router->localized('GET', '/{@legal}', 'legal', [PageController::class, 'placeholder']);
    $router->localized('GET', '/{@privacy}', 'privacy', [PageController::class, 'placeholder']);
};
