<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Messages du formulaire de contact (lus uniquement dans le BO, aucun e-mail). */
final class Message
{
    public const PER_PAGE = 30;
    public const RETENTION_MONTHS = 12;

    private static ?int $unread = null;

    public static function unreadCount(): int
    {
        return self::$unread ??= (int) Database::query('SELECT COUNT(*) FROM messages WHERE read_at IS NULL')->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public static function page(int $page): array
    {
        $offset = max(0, $page - 1) * self::PER_PAGE;

        return Database::query(
            'SELECT id, name, email, LEFT(body, 140) AS excerpt, lang, read_at, created_at
             FROM messages ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?',
            [self::PER_PAGE, $offset],
        )->fetchAll();
    }

    public static function count(): int
    {
        return (int) Database::query('SELECT COUNT(*) FROM messages')->fetchColumn();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        return Database::query('SELECT * FROM messages WHERE id = ?', [$id])->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function latestUnread(int $limit): array
    {
        return Database::query(
            'SELECT id, name, LEFT(body, 100) AS excerpt, created_at FROM messages
             WHERE read_at IS NULL ORDER BY created_at DESC LIMIT ?',
            [$limit],
        )->fetchAll();
    }

    public static function markRead(int $id): void
    {
        Database::query('UPDATE messages SET read_at = NOW() WHERE id = ? AND read_at IS NULL', [$id]);
    }

    public static function markUnread(int $id): void
    {
        Database::query('UPDATE messages SET read_at = NULL WHERE id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM messages WHERE id = ?', [$id]);
    }

    public static function create(string $name, string $email, string $body, string $lang): void
    {
        Database::query(
            'INSERT INTO messages (name, email, body, lang) VALUES (?, ?, ?, ?)',
            [$name, $email, $body, $lang],
        );
    }

    /** Conservation limitée (politique de confidentialité) : purge au-delà de 12 mois. */
    public static function purgeOld(): int
    {
        return Database::query(
            'DELETE FROM messages WHERE created_at < NOW() - INTERVAL ? MONTH',
            [self::RETENTION_MONTHS],
        )->rowCount();
    }
}
