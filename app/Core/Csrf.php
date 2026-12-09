<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Protection CSRF du back office (jeton synchronisé, stocké en session).
 *
 * Attaque visée : un site malveillant fait soumettre à votre navigateur, connecté
 * au BO, un formulaire « supprimer la photo 12 ». Il ne peut pas lire le jeton
 * (même origine obligatoire), donc la requête est refusée.
 * Le jeton arrive soit dans le champ caché _csrf, soit dans l'en-tête X-CSRF-Token (fetch).
 */
final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf');
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            Session::set('_csrf', $token);
        }

        return $token;
    }

    public static function rotate(): void
    {
        Session::set('_csrf', bin2hex(random_bytes(32)));
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function valid(Request $request, string $expectedHost): bool
    {
        // Défense supplémentaire : si le navigateur annonce une origine, elle doit être la nôtre.
        $origin = $request->header('origin');
        if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== $expectedHost) {
            return false;
        }

        $sent = $request->post['_csrf'] ?? $request->header('x-csrf-token');
        $expected = Session::get('_csrf');

        // hash_equals : comparaison en temps constant (pas de fuite par mesure du temps de réponse).
        return is_string($sent) && is_string($expected) && $expected !== '' && hash_equals($expected, $sent);
    }
}
