<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sauvegardes téléchargeables depuis le BO (page « Sauvegarde »).
 *
 * Hostinger mutualisé sans SSH : pas de mysqldump. La base est donc exportée en
 * SQL par PDO, table par table, en écrivant au fil de l'eau dans un fichier
 * temporaire (pas tout en mémoire). Le fichier se réimporte dans phpMyAdmin.
 * Les photos partent dans un .zip « stocké » (sans recompression : WebP, AVIF et
 * JPEG sont déjà compressés, ce serait du temps perdu).
 */
final class Backup
{
    /** Tables dont on garde la structure mais pas les lignes (données jetables). */
    private const SKIP_DATA = ['rate_limits'];
    private const BATCH = 200;

    /** Écrit l'export SQL complet dans $target. */
    public static function sql(string $target): void
    {
        $pdo = Database::pdo();
        $out = fopen($target, 'wb') ?: throw new \RuntimeException('Fichier de sauvegarde impossible à créer.');

        fwrite($out, '-- Sauvegarde « À Travers Nos Yeux » du ' . date('d/m/Y H:i') . "\n"
            . "-- À importer dans phpMyAdmin (base vide ou à remplacer).\n"
            . "-- Contient les hash des mots de passe et les messages reçus : à garder en lieu sûr.\n\n"
            . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(\PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $table = (string) $table;
            if (!preg_match('/^[a-z0-9_]+$/', $table)) {
                continue; // nom inattendu : jamais interpolé dans du SQL
            }
            $create = (string) $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_NUM)[1];
            fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n\n");
            if (in_array($table, self::SKIP_DATA, true)) {
                continue;
            }
            self::rows($pdo, $table, $out);
        }

        fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($out);
    }

    /** @param resource $out */
    private static function rows(\PDO $pdo, string $table, $out): void
    {
        $statement = $pdo->query("SELECT * FROM `{$table}`");
        $batch = [];
        $columns = null;
        while (($row = $statement->fetch(\PDO::FETCH_ASSOC)) !== false) {
            $columns ??= '(`' . implode('`, `', array_keys($row)) . '`)';
            $batch[] = '(' . implode(', ', array_map(fn ($v) => self::literal($pdo, $v), $row)) . ')';
            if (count($batch) === self::BATCH) {
                fwrite($out, "INSERT INTO `{$table}` {$columns} VALUES\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }
        if ($batch !== []) {
            fwrite($out, "INSERT INTO `{$table}` {$columns} VALUES\n" . implode(",\n", $batch) . ";\n");
        }
        fwrite($out, "\n");
    }

    private static function literal(\PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }
        $value = (string) $value;
        // Colonnes binaires (empreintes SHA-256, HMAC) : en hexadécimal, sûr à l'import
        if (!mb_check_encoding($value, 'UTF-8')) {
            return '0x' . bin2hex($value);
        }

        return $pdo->quote($value);
    }

    /**
     * Archive .zip des photos : les originaux ré-encodés (storage/masters) et toutes
     * les variantes publiées (public/uploads/photos). Renvoie le nombre de fichiers.
     *
     * @param array<string, string> $dirs dossier dans l'archive => dossier sur le disque
     */
    public static function zip(string $target, array $dirs): int
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('L’extension zip de PHP n’est pas active sur le serveur.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($target, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Archive impossible à créer.');
        }
        $count = 0;
        foreach ($dirs as $prefix => $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                /** @var \SplFileInfo $file */
                $name = $file->getFilename();
                if (!$file->isFile() || str_starts_with($name, '.')) {
                    continue; // .htaccess, .gitkeep
                }
                $local = $prefix . '/' . ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($dir))), '/');
                $zip->addFile($file->getPathname(), $local);
                $zip->setCompressionName($local, \ZipArchive::CM_STORE);
                $count++;
            }
        }
        $zip->close();

        return $count;
    }

    /** Taille totale d'un dossier, pour l'afficher avant le téléchargement. */
    public static function size(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }
        $total = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $total += $file->isFile() ? $file->getSize() : 0;
        }

        return $total;
    }
}
