<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Authentification du back office.
 *
 * Choix de sécurité :
 * - un seul message d'erreur, que l'e-mail existe ou non (pas d'énumération des comptes) ;
 * - si l'e-mail est inconnu, on vérifie quand même un faux hash : le temps de réponse
 *   est le même dans les deux cas (pas de fuite par chronométrage) ;
 * - verrouillage du compte 15 min après 5 échecs + limite par IP (20 essais / 15 min) ;
 * - nouvel identifiant de session à la connexion ; expiration après 2 h d'inactivité
 *   ou 12 h au total.
 */
final class Auth
{
    private const IDLE_SECONDS = 7200;
    private const ABSOLUTE_SECONDS = 43200;

    /** @var array<string, mixed>|null|false false = pas encore chargé */
    private static array|null|false $user = false;

    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);

        if ($user === null) {
            password_verify($password, password_hash('leurre-temps-constant', User::algo()));

            return false;
        }
        if (User::isLocked($user)) {
            password_verify($password, (string) $user['password_hash']); // même coût en temps

            return false;
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            User::recordFailure((int) $user['id']);

            return false;
        }

        // Le hash est mis à jour si l'algorithme ou ses paramètres ont changé (ex. bcrypt → Argon2id).
        $newHash = password_needs_rehash((string) $user['password_hash'], User::algo())
            ? password_hash($password, User::algo())
            : null;
        User::recordSuccess((int) $user['id'], $newHash);

        Session::regenerate();
        Csrf::rotate();
        Session::set('user_id', (int) $user['id']);
        Session::set('login_at', time());
        Session::set('seen_at', time());
        self::$user = false;

        return true;
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (self::$user !== false) {
            return self::$user;
        }

        $id = Session::get('user_id');
        $now = time();
        if (!is_int($id)
            || $now - (int) Session::get('seen_at', 0) > self::IDLE_SECONDS
            || $now - (int) Session::get('login_at', 0) > self::ABSOLUTE_SECONDS) {
            return self::$user = null;
        }

        Session::set('seen_at', $now);
        $user = User::find($id);
        unset($user['password_hash']);

        return self::$user = $user ?: null;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::destroy();
    }
}
