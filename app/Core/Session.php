<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Session PHP durcie, démarrée UNIQUEMENT sur le back office (le site public ne
 * pose aucun cookie : c'est ce qui permet des stats sans bandeau de consentement).
 *
 * - Cookie HttpOnly (illisible en JS), Secure en HTTPS, SameSite=Lax (pas envoyé
 *   par un formulaire d'un autre site) ;
 * - préfixe « __Host- » en HTTPS : le navigateur refuse ce cookie s'il n'est pas
 *   Secure, sur « / », sans attribut Domain → impossible à injecter depuis un
 *   autre sous-domaine de yannleflohic.fr ;
 * - use_strict_mode : un identifiant de session inventé par un attaquant est refusé ;
 * - fichiers de session dans storage/sessions (pas le /tmp partagé du mutualisé).
 */
final class Session
{
    public const COOKIE_PLAIN = 'atny_admin';
    public const COOKIE_SECURE = '__Host-atny_admin';

    public static function start(bool $secure, string $savePath): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (!is_dir($savePath)) {
            mkdir($savePath, 0700, true);
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '43200');
        session_save_path($savePath);
        session_name($secure ? self::COOKIE_SECURE : self::COOKIE_PLAIN);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** Vrai si le visiteur porte un cookie de session admin (sert à exclure l'admin des stats). */
    public static function cookiePresent(): bool
    {
        return isset($_COOKIE[self::COOKIE_SECURE]) || isset($_COOKIE[self::COOKIE_PLAIN]);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Nouvel identifiant de session (à la connexion) : neutralise la fixation de session. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $params['path'],
            'secure'   => $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_destroy();
    }

    /** Message affiché une seule fois à la page suivante (schéma PRG). */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    public static function pullFlash(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $messages;
    }
}
