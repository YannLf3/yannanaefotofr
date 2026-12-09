<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\App;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/** Toute requête qui modifie quelque chose (POST) doit porter le jeton CSRF. */
final class VerifyCsrf implements Middleware
{
    public function handle(Request $request, App $app): ?Response
    {
        if ($request->method !== 'POST') {
            return null;
        }

        $host = (string) parse_url((string) \App\Core\Config::get('app.url'), PHP_URL_HOST);
        $requestHost = explode(':', $request->header('host'))[0];
        if (Csrf::valid($request, $requestHost !== '' ? $requestHost : $host)) {
            return null;
        }

        if (str_contains($request->header('accept'), 'application/json')) {
            return new Response('{"error":"Jeton de sécurité expiré : rechargez la page."}', 419, ['Content-Type' => 'application/json']);
        }
        Session::flash('error', 'Le formulaire a expiré. Vos modifications n’ont pas été enregistrées : rechargez la page et recommencez.');

        return Response::redirect($request->path === '/admin/connexion' ? '/admin/connexion' : '/admin', 303);
    }
}
