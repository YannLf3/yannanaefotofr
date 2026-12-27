<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Setting;

/**
 * Avertissement « nouveau message » envoyé à l'équipe (réglage « notify_email », vide = rien).
 *
 * L'e-mail ne contient AUCUNE donnée du visiteur (ni nom, ni adresse, ni message) :
 * seulement un lien vers le back office. Aucun service tiers, la fonction mail() de
 * l'hébergeur suffit. Un échec d'envoi ne fait jamais échouer le formulaire.
 */
final class Notifier
{
    public static function newMessage(): void
    {
        try {
            $to = (string) Setting::get('notify_email');
            // Un avertissement par heure au plus : un flot de messages n'inonde pas la boîte.
            if ($to === '' || !RateLimiter::hit('notify', 'global', 1, 3600)) {
                return;
            }
            $mail = self::compose($to, (string) Config::get('mail.from'), (string) Config::get('app.url'));
            if ($mail === null || !function_exists('mail') || !mail(...$mail)) {
                Logger::warning('Avertissement de nouveau message non envoyé');
            }
        } catch (\Throwable $e) {
            Logger::warning('Avertissement de nouveau message non envoyé', ['message' => $e->getMessage()]);
        }
    }

    /**
     * @return array{string, string, string, array<string, string>}|null arguments de mail(), null si une adresse est invalide
     */
    public static function compose(string $to, string $from, string $appUrl): ?array
    {
        $from = $from !== '' ? $from : 'ne-pas-repondre@' . (string) parse_url($appUrl, PHP_URL_HOST);
        // Les deux adresses vont dans des en-têtes : une adresse invalide (retour à la ligne…) est refusée.
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false || filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return [
            $to,
            mb_encode_mimeheader('Nouveau message sur le site', 'UTF-8'),
            "Vous avez un nouveau message.\r\n\r\nPour le lire : {$appUrl}/admin/messages\r\n",
            ['From' => $from, 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8'],
        ];
    }
}
