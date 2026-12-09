<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Connexion PDO unique, ouverte à la première requête (les pages qui n'ont pas
 * besoin de la base ne paient pas la connexion).
 *
 * Réglages de sécurité :
 * - ERRMODE_EXCEPTION : une erreur SQL lève une exception, jamais d'échec silencieux ;
 * - EMULATE_PREPARES = false : vraies requêtes préparées côté serveur, les valeurs
 *   ne sont jamais concaténées dans le SQL (protection contre l'injection SQL) ;
 * - mode SQL strict : MySQL/MariaDB refusent une valeur tronquée au lieu de la couper.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            (string) Config::get('db.host'),
            (int) Config::get('db.port'),
            (string) Config::get('db.name'),
        );

        self::$pdo = new PDO($dsn, (string) Config::get('db.user'), (string) Config::get('db.pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);

        // Fuseau : on transmet le décalage courant de Europe/Paris (+01:00 / +02:00)
        // car les tables de fuseaux nommés ne sont pas garanties sur un mutualisé.
        $offset = (new \DateTimeImmutable('now', new \DateTimeZone((string) Config::get('app.timezone'))))->format('P');
        self::$pdo->exec("SET time_zone = '{$offset}', sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");

        return self::$pdo;
    }

    /**
     * Requête préparée : Database::query('SELECT … WHERE id = ?', [$id]).
     *
     * @param array<int|string, mixed> $params
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $statement = self::pdo()->prepare($sql);
        $statement->execute($params);

        return $statement;
    }
}
