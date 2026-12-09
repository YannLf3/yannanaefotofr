<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Ordre manuel (tri des photos, des projets, de la série d'un projet).
 *
 * On réécrit toujours l'ordre COMPLET (0, 1, 2…) dans une transaction : rejouer la
 * même requête donne le même résultat (idempotent) et deux positions ne peuvent pas
 * se retrouver égales. Noms de table/colonnes : constantes du code uniquement.
 */
final class Ordering
{
    /**
     * @param list<int> $ids nouvel ordre souhaité ; les ID hors du périmètre sont ignorés
     */
    public static function reorder(string $table, string $key, array $ids, ?string $scopeColumn = null, ?int $scopeValue = null): void
    {
        foreach ([$table, $key, (string) $scopeColumn] as $identifier) {
            if ($identifier !== '' && !preg_match('/^[a-z_]+$/', $identifier)) {
                throw new \InvalidArgumentException("Identifiant SQL invalide : {$identifier}");
            }
        }

        $current = self::ids($table, $key, $scopeColumn, $scopeValue);
        // Garde l'ordre demandé pour les ID connus, puis ajoute ceux qui manqueraient.
        $wanted = array_values(array_unique(array_filter($ids, fn ($id) => in_array($id, $current, true))));
        $final = array_merge($wanted, array_values(array_diff($current, $wanted)));

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $where = $scopeColumn !== null ? " AND {$scopeColumn} <=> ?" : '';
            foreach ($final as $position => $id) {
                $params = [$position, $id];
                if ($scopeColumn !== null) {
                    $params[] = $scopeValue;
                }
                Database::query("UPDATE {$table} SET position = ? WHERE {$key} = ?{$where}", $params);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Monte (-1) ou descend (+1) un élément d'un cran. */
    public static function move(string $table, string $key, int $id, int $direction, ?string $scopeColumn = null, ?int $scopeValue = null): void
    {
        $ids = self::ids($table, $key, $scopeColumn, $scopeValue);
        $index = array_search($id, $ids, true);
        $target = $index === false ? false : $index + ($direction < 0 ? -1 : 1);
        if ($index === false || $target < 0 || $target >= count($ids)) {
            return;
        }
        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        self::reorder($table, $key, $ids, $scopeColumn, $scopeValue);
    }

    /** @return list<int> */
    private static function ids(string $table, string $key, ?string $scopeColumn, ?int $scopeValue): array
    {
        $where = $scopeColumn !== null ? " WHERE {$scopeColumn} <=> ?" : '';
        $params = $scopeColumn !== null ? [$scopeValue] : [];

        return array_map('intval', Database::query(
            "SELECT {$key} FROM {$table}{$where} ORDER BY position, {$key}",
            $params,
        )->fetchAll(\PDO::FETCH_COLUMN));
    }
}
