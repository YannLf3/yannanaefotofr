<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Codes à usage unique (TOTP, RFC 6238 : SHA-1, 6 chiffres, 30 secondes), comme ceux
 * de Google Authenticator, Aegis, 1Password… Écrit à la main : aucune dépendance.
 *
 * Le secret est chiffré en base (AES-256-GCM, clé dérivée d'APP_KEY) : une sauvegarde
 * de la base qui fuite ne suffit pas à fabriquer des codes.
 */
final class Totp
{
    private const PERIOD = 30;
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** Secret aléatoire de 160 bits, en base32 (32 caractères). */
    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function code(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::base32Decode($secret), true);
        $offset = ord($hash[19]) & 0x0f;
        $number = (unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff) % 1000000;

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Accepte le code du pas courant, du précédent et du suivant (horloges décalées).
     *
     * @return int|null le pas reconnu (à mémoriser : un code ne sert qu'une fois)
     */
    public static function matchingStep(string $secret, string $code, ?int $time = null): ?int
    {
        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return null;
        }
        $now = intdiv($time ?? time(), self::PERIOD);
        foreach ([$now, $now - 1, $now + 1] as $step) {
            if (hash_equals(self::code($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /** Lien ouvert par l'application d'authentification du téléphone. */
    public static function uri(string $secret, string $account, string $issuer): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secret . '&issuer=' . rawurlencode($issuer);
    }

    public static function encrypt(string $secret, string $appKey): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($secret, 'aes-256-gcm', self::key($appKey), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Chiffrement du secret impossible.');
        }

        return base64_encode($iv . $tag . $cipher);
    }

    /** @return string|null null si la valeur est abîmée ou si APP_KEY a changé */
    public static function decrypt(string $stored, string $appKey): ?string
    {
        $raw = base64_decode($stored, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key($appKey), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));

        return $plain === false ? null : $plain;
    }

    private static function key(string $appKey): string
    {
        return hash_hkdf('sha256', $appKey, 32, 'totp');
    }

    private static function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    private static function base32Decode(string $text): string
    {
        $bits = '';
        foreach (str_split($text) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr((int) bindec($byte));
            }
        }

        return $out;
    }
}
