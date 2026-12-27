<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Comptes du back office (Yann, Anaé). */
final class User
{
    // Filet contre une attaque répartie sur de nombreuses IP. La limite courante (5 échecs par
    // IP et par e-mail, AuthController) ne bloque que l'attaquant, jamais le compte.
    public const LOCK_AFTER = 50;         // échecs consécutifs avant verrouillage du compte
    public const LOCK_MINUTES = 15;

    /** Algorithme de hachage : Argon2id si le PHP du serveur le propose, sinon bcrypt. */
    public static function algo(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    /** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        $row = Database::query('SELECT * FROM users WHERE email = ?', [self::normalizeEmail($email)])->fetch();

        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $row = Database::query('SELECT id, email, display_name, password_hash FROM users WHERE id = ?', [$id])->fetch();

        return $row ?: null;
    }

    /** Données de double authentification, à part : find() et all() ne les exposent pas. */
    public static function totp(int $id): ?array
    {
        $row = Database::query('SELECT password_hash, totp_secret, totp_recovery FROM users WHERE id = ?', [$id])->fetch();

        return $row && $row['totp_secret'] !== null ? $row : null;
    }

    /** @param list<string> $recoveryCodes en clair : seules leurs empreintes sont gardées */
    public static function enableTotp(int $id, string $encrypted, int $step, array $recoveryCodes): void
    {
        Database::query(
            'UPDATE users SET totp_secret = ?, totp_last_step = ?, totp_recovery = ? WHERE id = ?',
            [$encrypted, $step, json_encode(array_map(self::recoveryHash(...), $recoveryCodes)), $id],
        );
    }

    public static function disableTotp(int $id): void
    {
        Database::query('UPDATE users SET totp_secret = NULL, totp_last_step = NULL, totp_recovery = NULL WHERE id = ?', [$id]);
    }

    /** Faux si ce code (ou un plus récent) a déjà servi : une seule requête, pas de course. */
    public static function useTotpStep(int $id, int $step): bool
    {
        return Database::query(
            'UPDATE users SET totp_last_step = ?, last_login_at = NOW() WHERE id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)',
            [$step, $id, $step],
        )->rowCount() === 1;
    }

    /** Retire le code de secours utilisé. */
    public static function useRecoveryCode(int $id, string $stored, string $code): bool
    {
        $hashes = json_decode($stored, true);
        $hashes = is_array($hashes) ? $hashes : [];
        $left = array_values(array_diff($hashes, [self::recoveryHash($code)]));
        if (count($left) === count($hashes)) {
            return false;
        }

        return Database::query(
            'UPDATE users SET totp_recovery = ? WHERE id = ? AND totp_recovery = ?',
            [json_encode($left), $id, $stored],
        )->rowCount() === 1;
    }

    /** Codes aléatoires de 40 bits : une empreinte simple suffit (rien à deviner par dictionnaire). */
    private static function recoveryHash(string $code): string
    {
        return hash('sha256', strtolower((string) preg_replace('/[^0-9a-fA-F]/', '', $code)));
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function create(string $email, string $name, string $password): int
    {
        Database::query(
            'INSERT INTO users (email, display_name, password_hash) VALUES (?, ?, ?)',
            [self::normalizeEmail($email), $name, password_hash($password, self::algo())],
        );

        return (int) Database::pdo()->lastInsertId();
    }

    public static function isLocked(array $user): bool
    {
        return $user['locked_until'] !== null && strtotime((string) $user['locked_until']) > time();
    }

    /** Échec de connexion : +1 ; au LOCK_AFTER-ième, verrou de LOCK_MINUTES et remise à zéro du compteur. */
    public static function recordFailure(int $id): void
    {
        Database::query(
            'UPDATE users SET
               locked_until  = IF(failed_logins + 1 >= ?, NOW() + INTERVAL ? MINUTE, locked_until),
               failed_logins = IF(failed_logins + 1 >= ?, 0, failed_logins + 1)
             WHERE id = ?',
            [self::LOCK_AFTER, self::LOCK_MINUTES, self::LOCK_AFTER, $id],
        );
    }

    public static function recordSuccess(int $id, ?string $newHash): void
    {
        Database::query(
            'UPDATE users SET failed_logins = 0, locked_until = NULL, last_login_at = NOW(),
               password_hash = COALESCE(?, password_hash) WHERE id = ?',
            [$newHash, $id],
        );
    }

    public static function updatePassword(int $id, string $password): void
    {
        Database::query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, self::algo()), $id]);
    }

    /** Nouveau mot de passe donné par l'autre compte : le verrou éventuel est levé aussi. */
    public static function resetPassword(int $id, string $password): void
    {
        Database::query(
            'UPDATE users SET password_hash = ?, failed_logins = 0, locked_until = NULL WHERE id = ?',
            [password_hash($password, self::algo()), $id],
        );
    }

    /**
     * Comptes du back office pour la page « Comptes » (jamais le hash).
     *
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return Database::query(
            'SELECT id, email, display_name, last_login_at, locked_until, created_at, totp_secret IS NOT NULL AS has_totp
             FROM users ORDER BY id',
        )->fetchAll();
    }
}
