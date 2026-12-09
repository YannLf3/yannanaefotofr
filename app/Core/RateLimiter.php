<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Limite de débit par adresse IP, sans jamais stocker l'IP : on garde
 * HMAC-SHA256(IP, APP_KEY). Sans la clé secrète, impossible de retrouver l'IP.
 *
 * Fenêtre fixe : premier coup → fenêtre ouverte pour $window secondes ; au-delà de
 * $max coups dans la fenêtre → refus. Une seule requête SQL atomique (pas de course
 * entre deux requêtes simultanées).
 */
final class RateLimiter
{
    /** Enregistre un coup ; renvoie false si la limite est dépassée. */
    public static function hit(string $bucket, string $ip, int $max, int $window): bool
    {
        $key = hash_hmac('sha256', $ip, (string) Config::get('app.key'), true);

        // Dans ON DUPLICATE KEY UPDATE, les affectations s'évaluent de gauche à droite :
        // `hits` est calculé avec l'ANCIEN window_start, puis window_start est mis à jour.
        Database::query(
            'INSERT INTO rate_limits (bucket, key_hash, window_start, hits) VALUES (?, ?, NOW(), 1)
             ON DUPLICATE KEY UPDATE
               hits = IF(window_start < NOW() - INTERVAL ? SECOND, 1, hits + 1),
               window_start = IF(window_start < NOW() - INTERVAL ? SECOND, NOW(), window_start)',
            [$bucket, $key, $window, $window],
        );

        $hits = (int) Database::query(
            'SELECT hits FROM rate_limits WHERE bucket = ? AND key_hash = ?',
            [$bucket, $key],
        )->fetchColumn();

        return $hits <= $max;
    }
}
