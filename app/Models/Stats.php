<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Lecture des statistiques : jours passés depuis stats_daily (agrégats),
 * aujourd'hui depuis les tables brutes (pas encore agrégé).
 */
final class Stats
{
    /** @return list<array{day: string, views: int, visitors: int}> un point par jour, jours vides inclus */
    public static function daily(int $days): array
    {
        $start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = Database::query(
            "SELECT day, views, visitors FROM stats_daily WHERE dimension = 'total' AND day >= ? AND day < CURDATE()",
            [$start],
        )->fetchAll();
        $byDay = array_column($rows, null, 'day');
        $today = Database::query('SELECT COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visits WHERE day = CURDATE()')->fetch();
        $byDay[date('Y-m-d')] = ['day' => date('Y-m-d')] + $today;

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $series[] = ['day' => $day, 'views' => (int) ($byDay[$day]['views'] ?? 0), 'visitors' => (int) ($byDay[$day]['visitors'] ?? 0)];
        }

        return $series;
    }

    /**
     * Classement sur une dimension (path, referrer, lang, device, event).
     *
     * @return list<array{value: string, views: int}>
     */
    public static function top(string $dimension, int $days, int $limit = 10): array
    {
        $columns = ['path' => 'path', 'referrer' => 'referrer_host', 'lang' => 'lang', 'device' => 'device'];
        $start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $totals = [];
        foreach (Database::query(
            'SELECT value, SUM(views) AS views FROM stats_daily WHERE dimension = ? AND day >= ? AND day < CURDATE() GROUP BY value',
            [$dimension, $start],
        )->fetchAll() as $row) {
            $totals[$row['value']] = (int) $row['views'];
        }

        // Aujourd'hui, depuis les données brutes (colonne choisie dans une liste fixe).
        if ($dimension === 'event') {
            $today = Database::query('SELECT name AS value, COUNT(*) AS views FROM events WHERE day = CURDATE() GROUP BY name')->fetchAll();
        } elseif (isset($columns[$dimension])) {
            $col = $columns[$dimension];
            $today = Database::query("SELECT {$col} AS value, COUNT(*) AS views FROM visits WHERE day = CURDATE() AND {$col} IS NOT NULL GROUP BY {$col}")->fetchAll();
        } else {
            throw new \InvalidArgumentException("Dimension inconnue : {$dimension}");
        }
        foreach ($today as $row) {
            $totals[$row['value']] = ($totals[$row['value']] ?? 0) + (int) $row['views'];
        }

        arsort($totals);
        $result = [];
        foreach (array_slice($totals, 0, $limit, true) as $value => $views) {
            $result[] = ['value' => (string) $value, 'views' => $views];
        }

        return $result;
    }

    public static function donateClicks(int $days): int
    {
        foreach (self::top('event', $days, 50) as $row) {
            if ($row['value'] === 'donate_click') {
                return $row['views'];
            }
        }

        return 0;
    }

    public static function lastMaintenance(): ?string
    {
        $value = Database::query("SELECT value FROM system_state WHERE name = 'maintenance_last_run'")->fetchColumn();

        return $value === false ? null : (string) $value;
    }
}
