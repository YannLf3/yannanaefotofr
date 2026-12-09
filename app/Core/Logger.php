<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Journal applicatif : une ligne JSON par événement dans storage/logs/app-AAAA-MM-JJ.log.
 *
 * Règle de sécurité : on ne journalise JAMAIS de mot de passe, jeton, cookie ni
 * e-mail. Les clés de contexte sensibles sont masquées par une liste noire de
 * secours, mais la vraie règle est de ne pas les passer.
 */
final class Logger
{
    private const REDACTED_KEYS = ['password', 'pass', 'token', 'csrf', 'cookie', 'authorization', 'email', 'secret', 'key'];

    private static string $dir = '';
    private static string $requestId = '-';

    public static function init(string $dir, string $requestId): void
    {
        self::$dir = $dir;
        self::$requestId = $requestId;
    }

    /** @param array<string, mixed> $context */
    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    /** @param array<string, mixed> $context */
    private static function write(string $level, string $message, array $context): void
    {
        foreach ($context as $k => $v) {
            if (in_array(strtolower((string) $k), self::REDACTED_KEYS, true)) {
                $context[$k] = '[masqué]';
            }
        }

        $line = json_encode([
            'ts'         => date('c'),
            'level'      => $level,
            'message'    => $message,
            'request_id' => self::$requestId,
            'context'    => $context,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);

        $dir = self::$dir !== '' ? self::$dir : sys_get_temp_dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        // En dernier recours (dossier non inscriptible), on passe par error_log de PHP.
        if (@file_put_contents($dir . '/app-' . date('Y-m-d') . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log($line);
        }
    }
}
