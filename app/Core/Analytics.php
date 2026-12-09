<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Mesure d'audience maison, conforme RGPD sans bandeau de consentement :
 * - aucun cookie, aucune IP ni User-Agent enregistrés ;
 * - « visiteur unique » = HMAC-SHA256(IP | User-Agent) avec un SEL DU JOUR aléatoire,
 *   supprimé le lendemain : le hash ne peut plus être recalculé, donc plus rattaché
 *   à une personne, et deux jours ne peuvent pas être rapprochés ;
 * - on garde seulement : date, chemin, langue, domaine référent, type d'appareil ;
 * - bots exclus, « Do Not Track » et « Global Privacy Control » respectés,
 *   préchargements du navigateur ignorés, administrateurs connectés ignorés.
 * Mesurée côté serveur : fonctionne sans JavaScript.
 */
final class Analytics
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|archiver|facebookexternalhit|embedly|preview|headless|lighthouse|pagespeed|curl|wget|python|httpclient|java\/|go-http|okhttp|monitor|uptime|scan/i';

    public static function shouldTrack(Request $request): bool
    {
        $ua = $request->header('user-agent');

        return $ua !== ''
            && !preg_match(self::BOT_PATTERN, $ua)
            && $request->header('dnt') !== '1'
            && $request->header('sec-gpc') !== '1'
            && !in_array(strtolower($request->header('sec-purpose') . $request->header('purpose')), ['prefetch', 'prefetch;prerender', 'prerender'], true)
            && !Session::cookiePresent();
    }

    public static function recordVisit(Request $request, string $lang, string $ownHost): void
    {
        if (!self::shouldTrack($request)) {
            return;
        }

        $referrer = null;
        $refHost = strtolower((string) parse_url($request->header('referer'), PHP_URL_HOST));
        if ($refHost !== '' && $refHost !== strtolower($ownHost)) {
            $referrer = substr(preg_replace('/^www\./', '', $refHost) ?? $refHost, 0, 190);
        }

        Database::query(
            'INSERT INTO visits (day, path, lang, referrer_host, device, visitor_hash) VALUES (CURDATE(), ?, ?, ?, ?, ?)',
            [substr($request->path, 0, 255), $lang, $referrer, self::device($request->header('user-agent')), self::visitorHash($request)],
        );
    }

    public static function recordEvent(string $name, string $path, string $lang): void
    {
        Database::query(
            'INSERT INTO events (day, name, path, lang) VALUES (CURDATE(), ?, ?, ?)',
            [$name, substr($path, 0, 255), $lang],
        );
    }

    public static function device(string $ua): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }

        return preg_match('/mobi|iphone|ipod|android|phone/i', $ua) ? 'mobile' : 'desktop';
    }

    private static function visitorHash(Request $request): string
    {
        // INSERT IGNORE : deux visites simultanées à minuit ne créent qu'un seul sel.
        Database::query('INSERT IGNORE INTO daily_salts (day, salt) VALUES (CURDATE(), ?)', [random_bytes(32)]);
        $salt = (string) Database::query('SELECT salt FROM daily_salts WHERE day = CURDATE()')->fetchColumn();

        return hash_hmac('sha256', $request->ip . '|' . $request->header('user-agent'), $salt, true);
    }
}
