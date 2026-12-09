<?php

declare(strict_types=1);

/*
 * Applique les migrations SQL de database/migrations/ dans l'ordre (001, 002…).
 *
 *   php bin/migrate.php                 applique les migrations en attente (base locale)
 *   php bin/migrate.php --status        liste les migrations et leur état
 *   php bin/migrate.php --export [N]    écrit sur la sortie standard un fichier SQL à
 *                                       importer dans phpMyAdmin (production sans SSH),
 *                                       à partir de la migration N (défaut : toutes)
 *
 * Attention : sous MySQL/MariaDB, CREATE/ALTER TABLE valident immédiatement
 * (pas de retour arrière). Une migration qui échoue au milieu doit être corrigée
 * à la main : d'où des migrations courtes, une table ou un thème par fichier.
 */

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

const TRACKING_TABLE = <<<SQL
CREATE TABLE IF NOT EXISTS schema_migrations (
  version    VARCHAR(64) NOT NULL,
  applied_at DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

/** @return array<string, string> version => chemin, triés */
function migrationFiles(): array
{
    $files = [];
    foreach (glob(BASE_PATH . '/database/migrations/*.sql') ?: [] as $path) {
        $version = basename($path, '.sql');
        if (preg_match('/^\d{3}_[a-z0-9_]+$/', $version)) {
            $files[$version] = $path;
        }
    }
    ksort($files);

    return $files;
}

/**
 * Découpe un fichier SQL en instructions : on retire les commentaires « -- »,
 * puis on coupe sur les « ; » en fin de ligne. Suffisant pour nos migrations
 * (pas de procédures stockées ni de « ; » à l'intérieur de chaînes).
 *
 * @return list<string>
 */
function statements(string $sql): array
{
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $parts = preg_split('/;\s*$/m', (string) $sql) ?: [];

    return array_values(array_filter(array_map('trim', $parts), fn (string $s) => $s !== ''));
}

$args = array_slice($argv, 1);
$mode = $args[0] ?? '--apply';

if ($mode === '--export') {
    // Pas de connexion à la base : on produit un script autonome et rejouable.
    $from = isset($args[1]) ? str_pad($args[1], 3, '0', STR_PAD_LEFT) : '000';
    echo "-- Export généré le " . date('Y-m-d H:i') . " par bin/migrate.php --export\n";
    echo "SET NAMES utf8mb4;\n\n" . TRACKING_TABLE . "\n\n";
    foreach (migrationFiles() as $version => $path) {
        if (strcmp(substr($version, 0, 3), $from) < 0) {
            continue;
        }
        echo "-- ==== {$version} ====\n";
        foreach (statements((string) file_get_contents($path)) as $statement) {
            echo $statement, ";\n\n";
        }
        echo "INSERT INTO schema_migrations (version) VALUES ('{$version}');\n\n";
    }
    exit(0);
}

Env::load(BASE_PATH . '/config/.env');
Config::set(require BASE_PATH . '/config/config.php');
$pdo = Database::pdo();
$pdo->exec(TRACKING_TABLE);

$applied = array_flip($pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN));

if ($mode === '--status') {
    foreach (migrationFiles() as $version => $path) {
        printf("%s  %s\n", isset($applied[$version]) ? '[x]' : '[ ]', $version);
    }
    exit(0);
}

if ($mode !== '--apply') {
    fwrite(STDERR, "Option inconnue : {$mode}\n");
    exit(2);
}

$count = 0;
foreach (migrationFiles() as $version => $path) {
    if (isset($applied[$version])) {
        continue;
    }
    echo "→ {$version}… ";
    try {
        foreach (statements((string) file_get_contents($path)) as $statement) {
            $pdo->exec($statement);
        }
        Database::query('INSERT INTO schema_migrations (version) VALUES (?)', [$version]);
    } catch (PDOException $e) {
        echo "ÉCHEC\n";
        fwrite(STDERR, $e->getMessage() . "\n");
        exit(1);
    }
    echo "ok\n";
    $count++;
}

echo $count === 0 ? "Base à jour.\n" : "{$count} migration(s) appliquée(s).\n";
