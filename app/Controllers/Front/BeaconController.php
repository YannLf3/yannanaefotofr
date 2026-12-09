<?php

declare(strict_types=1);

namespace App\Controllers\Front;

use App\Controllers\Controller;
use App\Core\Analytics;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;

/**
 * Compte les clics sur « Soutenir sur Patreon » (navigator.sendBeacon, sans cookie).
 * Le lien lui-même pointe directement vers Patreon : ce comptage n'est qu'un signal.
 */
final class BeaconController extends Controller
{
    public function donate(Request $request): Response
    {
        $noContent = new Response('', 204);

        // Même origine uniquement (un autre site ne peut pas gonfler le compteur facilement).
        $host = explode(':', $request->header('host'))[0];
        $origin = $request->header('origin') !== '' ? $request->header('origin') : $request->header('referer');
        if ($host === '' || parse_url($origin, PHP_URL_HOST) !== $host || !Analytics::shouldTrack($request)) {
            return $noContent;
        }
        if (!RateLimiter::hit('beacon', $request->ip, 60, 3600)) {
            return $noContent;
        }

        $data = json_decode($request->body(), true);
        $path = is_string($data['path'] ?? null) ? $data['path'] : '';
        $lang = is_string($data['lang'] ?? null) ? $data['lang'] : '';
        if (str_starts_with($path, '/') && strlen($path) <= 255 && $this->app->i18n->isSupported($lang)) {
            Analytics::recordEvent('donate_click', $path, $lang);
        }

        return $noContent;
    }
}
