<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Request;
use App\Core\Response;

/**
 * Filtre exécuté avant le contrôleur. Renvoie une Response pour interrompre
 * (redirection vers la connexion, refus CSRF…) ou null pour laisser passer.
 */
interface Middleware
{
    public function handle(Request $request, App $app): ?Response;
}
