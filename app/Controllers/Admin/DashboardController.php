<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\ImageProcessor;
use App\Core\Request;
use App\Core\Response;
use App\Models\Message;
use App\Models\Photo;
use App\Models\Stats;
use App\Models\Translation;
use App\Models\TranslationReview;

final class DashboardController extends AdminController
{
    protected string $nav = 'dashboard';

    public function index(Request $request): Response
    {
        $week = Stats::daily(7);
        $base = $this->app->basePath;

        return $this->view('dashboard', [
            'visits7'   => array_sum(array_column($week, 'views')),
            'visitors7' => array_sum(array_column($week, 'visitors')),
            'clicks30'  => Stats::donateClicks(30),
            'messages'  => Message::latestUnread(5),
            'missing'   => Translation::missing(),
            'outdated'  => TranslationReview::stale(),
            'noAlt'     => Photo::countMissingAlt(),
            'health'    => [
                'PHP'                       => PHP_VERSION,
                'Images WebP'               => function_exists('imagewebp') ? 'oui' : 'NON',
                'Images AVIF'               => ImageProcessor::avifSupported() ? 'oui' : 'non (WebP seul)',
                'Taille max d’un fichier'   => ini_get('upload_max_filesize') . ' (envoi total : ' . ini_get('post_max_size') . ')',
                'Dossier des photos'        => is_writable($base . '/public/uploads') ? 'inscriptible' : 'NON INSCRIPTIBLE',
                'Dossier storage'           => is_writable($base . '/storage') ? 'inscriptible' : 'NON INSCRIPTIBLE',
                'Dernière maintenance'      => Stats::lastMaintenance() ?? 'jamais',
            ],
        ]);
    }
}
