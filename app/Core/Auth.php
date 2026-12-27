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
 * - 5 échecs / 15 min par couple IP + e-mail et 20 essais / 15 min par IP (AuthController) :
 *   un inconnu qui connaît l'e-mail ne peut pas bloquer le compte à distance ;
 * - en dernier filet, compte verrouillé 15 min après 50 échecs consécutifs (User) ;
 * - nouvel identifiant de session à la connexion ; expiration après 2 h d'inactivité
 *   ou 12 h au total ;
 * - la session retient l'empreinte du hash du mot de passe : quand il change (page
 *   « Comptes », « Mon compte »), les autres sessions de ce compte sont fermées.
 */
final class Auth
{
    private const IDLE_SECONDS = 7200;
    private const ABSOLUTE_SECONDS = 43200;

    // Faux hashs précalculés (mot de passe aléatoire jeté), aux paramètres par défaut de
    // User::algo(). Les générer à chaque fois doublait le temps de réponse d'un e-mail inconnu.
    private const DUMMY_ARGON2ID = '$argon2id$v=19$m=65536,t=4,p=1$M2FzUWxtZUhtLlR2ZHNpMw$qfmn+SLhcQ+gsamyiv8nHxYMTznzH2nhGKp9If02Kic';
    private const DUMMY_BCRYPT = '$2y$10$lqSUsCVRRiDO19pQu1fc5OrTo3wtsHtTKGtQkU4OiEQxo1wFiRdTa';

    /** @var array<string, mixed>|null|false false = pas encore chargé */
    private static array|null|false $user = false;

    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);

        // La collation de la base ignore les accents : « yánn@… » trouverait « yann@… » et
        // ouvrirait un nouveau quota d'échecs à chaque variante. On exige l'adresse exacte.
        if ($user === null || User::normalizeEmail((string) $user['email']) !== User::normalizeEmail($email)) {
            password_verify($password, self::dummyHash());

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
        Session::set('pw', self::fingerprint($newHash ?? (string) $user['password_hash']));
        Session::set('login_at', time());
        Session::set('seen_at', time());
        self::$user = false;

        return true;
    }

    /** Faux hash vérifié quand l'e-mail est inconnu : même coût qu'un vrai. */
    public static function dummyHash(): string
    {
        return User::algo() === PASSWORD_BCRYPT ? self::DUMMY_BCRYPT : self::DUMMY_ARGON2ID;
    }

    /** Sujet du quota d'échecs (haché par RateLimiter) : une IP et une adresse normalisée. */
    public static function failureKey(string $ip, string $email): string
    {
        return $ip . '|' . User::normalizeEmail($email);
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

        $user = User::find($id);
        // Mot de passe changé depuis la connexion (ou compte supprimé) : session refusée
        if ($user === null || !hash_equals((string) Session::get('pw', ''), self::fingerprint((string) $user['password_hash']))) {
            return self::$user = null;
        }
        Session::set('seen_at', $now);
        unset($user['password_hash']);

        return self::$user = $user;
    }

    /** Après un changement de son propre mot de passe : la session en cours reste ouverte. */
    public static function refreshFingerprint(): void
    {
        $user = User::find((int) Session::get('user_id'));
        if ($user !== null) {
            Session::set('pw', self::fingerprint((string) $user['password_hash']));
        }
        self::$user = false;
    }

    /** Empreinte du hash (jamais le hash lui-même) gardée en session. */
    private static function fingerprint(string $hash): string
    {
        return hash('sha256', $hash);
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
