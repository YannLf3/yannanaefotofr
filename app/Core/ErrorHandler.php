<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Transforme les warnings/notices PHP en exceptions (aucune erreur n'est ignorée
 * en silence) et journalise les erreurs fatales qui échappent à App::handle().
 * Exception : les dépréciations sont seulement journalisées, pour qu'une montée de
 * version de PHP chez l'hébergeur ne casse pas le site.
 * PHP n'affiche jamais rien lui-même : c'est App qui choisit la page d'erreur.
 */
final class ErrorHandler
{
    public static function handle(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false; // erreur volontairement masquée par @
        }
        if ($severity === E_DEPRECATED || $severity === E_USER_DEPRECATED) {
            Logger::warning('Dépréciation PHP', ['error' => $message, 'at' => $file . ':' . $line]);

            return true;
        }
        throw new \ErrorException($message, 0, $severity, $file, $line);
    }

    public static function register(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);

        set_error_handler(self::handle(...));

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                Logger::error('Erreur fatale', ['error' => $error['message'], 'at' => $error['file'] . ':' . $error['line']]);
            }
        });
    }
}
