<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Message;

/**
 * Tâches quotidiennes SANS cron (« pseudo-cron ») : la première requête du jour les
 * déclenche, après l'envoi de la page (le visiteur n'attend pas).
 *
 * - suppression des sels de la veille (le hash des visiteurs devient irréversible) ;
 * - agrégation des jours terminés dans stats_daily (recalcul idempotent) ;
 * - purge des visites brutes de plus de 13 mois, des messages de plus de 12 mois,
 *   des limites de débit expirées, des fichiers temporaires et des vieux journaux.
 *
 * Verrou MySQL GET_LOCK : si deux visiteurs arrivent en même temps, un seul exécute.
 */
final class Maintenance
{
    public static function runIfDue(string $basePath): void
    {
        $stamp = $basePath . '/storage/tmp/.daily';
        if (is_file($stamp) && trim((string) file_get_contents($stamp)) === date('Y-m-d')) {
            return; // déjà fait aujourd'hui : simple lecture de fichier, aucune requête SQL
        }

        try {
            if ((int) Database::query("SELECT GET_LOCK('atny_daily', 0)")->fetchColumn() !== 1) {
                return;
            }
            try {
                self::run($basePath);
                @file_put_contents($stamp, date('Y-m-d'), LOCK_EX);
            } finally {
                Database::query("SELECT RELEASE_LOCK('atny_daily')");
            }
        } catch (\Throwable $e) {
            Logger::error('Maintenance quotidienne en échec', ['error' => $e->getMessage()]);
        }
    }

    public static function run(string $basePath): void
    {
        Database::query('DELETE FROM daily_salts WHERE day < CURDATE()');
        self::aggregate();
        Database::query('DELETE FROM visits WHERE day < CURDATE() - INTERVAL 13 MONTH');
        Database::query('DELETE FROM events WHERE day < CURDATE() - INTERVAL 13 MONTH');
        Message::purgeOld();
        Database::query('DELETE FROM rate_limits WHERE window_start < NOW() - INTERVAL 1 DAY');

        self::purgeFiles($basePath);

        Database::query(
            "INSERT INTO system_state (name, value) VALUES ('maintenance_last_run', NOW())
             ON DUPLICATE KEY UPDATE value = VALUES(value)",
        );
    }

    /**
     * Dossiers temporaires et sauvegardes du BO de plus de 24 h (elles contiennent les hash
     * des mots de passe et les messages), journaux de plus de 30 jours. Rien d'autre.
     */
    public static function purgeFiles(string $basePath): void
    {
        $tmp = $basePath . '/storage/tmp';
        $yesterday = time() - 86400;

        foreach (glob($tmp . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (filemtime($dir) < $yesterday) {
                array_map('unlink', glob($dir . '/*') ?: []);
                @rmdir($dir);
            }
        }

        $expired = [
            [$tmp . '/sauvegarde-*.sql', $yesterday],
            [$tmp . '/sauvegarde-*.zip', $yesterday],
            [$basePath . '/storage/logs/app-*.log', time() - 30 * 86400],
        ];
        foreach ($expired as [$pattern, $limit]) {
            foreach (glob($pattern) ?: [] as $file) {
                if (is_file($file) && filemtime($file) < $limit) {
                    @unlink($file); // déjà supprimé par une autre requête : sans importance
                }
            }
        }
    }

    /** Agrège chaque jour terminé pas encore traité (ou tous les jours bruts au premier passage). */
    public static function aggregate(): void
    {
        $until = Database::query("SELECT value FROM system_state WHERE name = 'stats_aggregated_until'")->fetchColumn();
        $from = $until !== false
            ? date('Y-m-d', strtotime($until . ' +1 day'))
            : (Database::query('SELECT LEAST(COALESCE((SELECT MIN(day) FROM visits), CURDATE()), COALESCE((SELECT MIN(day) FROM events), CURDATE()))')->fetchColumn() ?: date('Y-m-d'));
        $yesterday = date('Y-m-d', strtotime('yesterday'));

        for ($day = $from; $day <= $yesterday; $day = date('Y-m-d', strtotime($day . ' +1 day'))) {
            self::aggregateDay($day);
            Database::query(
                "INSERT INTO system_state (name, value) VALUES ('stats_aggregated_until', ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value)",
                [$day],
            );
        }
    }

    public static function aggregateDay(string $day): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            Database::query('DELETE FROM stats_daily WHERE day = ?', [$day]);
            $groups = [
                'total'    => "''",
                'path'     => 'path',
                'referrer' => 'referrer_host',
                'lang'     => 'lang',
                'device'   => 'device',
            ];
            foreach ($groups as $dimension => $column) {
                $where = $dimension === 'referrer' ? ' AND referrer_host IS NOT NULL' : '';
                $group = $dimension === 'total' ? '' : " GROUP BY {$column}";
                Database::query(
                    "INSERT INTO stats_daily (day, dimension, value, views, visitors)
                     SELECT day, ?, {$column}, COUNT(*), COUNT(DISTINCT visitor_hash)
                     FROM visits WHERE day = ?{$where}{$group}" . ($dimension === 'total' ? ' GROUP BY day' : ', day'),
                    [$dimension, $day],
                );
            }
            Database::query(
                "INSERT INTO stats_daily (day, dimension, value, views, visitors)
                 SELECT day, 'event', name, COUNT(*), 0 FROM events WHERE day = ? GROUP BY day, name",
                [$day],
            );
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
