<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\Stats;

final class StatsController extends AdminController
{
    protected string $nav = 'stats';
    private const PERIODS = [7, 30, 90, 365];

    public function index(Request $request): Response
    {
        $days = (int) $request->queryString('jours', '30');
        if (!in_array($days, self::PERIODS, true)) {
            $days = 30;
        }
        $series = Stats::daily($days);

        return $this->view('stats/index', [
            'days'      => $days,
            'periods'   => self::PERIODS,
            'series'    => $series,
            'views'     => array_sum(array_column($series, 'views')),
            'visitors'  => array_sum(array_column($series, 'visitors')),
            'clicks'    => Stats::donateClicks($days),
            'pages'     => Stats::top('path', $days),
            'referrers' => Stats::top('referrer', $days),
            'langs'     => Stats::top('lang', $days),
            'devices'   => Stats::top('device', $days),
        ]);
    }
}
