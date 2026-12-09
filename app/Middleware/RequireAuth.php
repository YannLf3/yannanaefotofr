<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;

/** Toute page du BO exige une session valide ; sinon → page de connexion. */
final class RequireAuth implements Middleware
{
    public function handle(Request $request, App $app): ?Response
    {
        if (Auth::user() !== null) {
            return null;
        }

        // Appel fetch (import de photos, tri) : 401 en JSON plutôt qu'une redirection HTML.
        if (str_contains($request->header('accept'), 'application/json')) {
            return new Response('{"error":"Session expirée, reconnectez-vous."}', 401, ['Content-Type' => 'application/json']);
        }

        return Response::redirect('/admin/connexion');
    }
}
