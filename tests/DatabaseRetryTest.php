<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use PHPUnit\Framework\TestCase;

final class DatabaseRetryTest extends TestCase
{
    /** Même forme que les erreurs de connexion de PDO : le code MySQL est dans getCode(). */
    private static function refusal(int $code): \PDOException
    {
        return new \PDOException('refus', $code);
    }

    public function testRetriesWhenTheServerRefusesConnections(): void
    {
        $calls = 0;
        $pauses = [];
        $result = Database::withRetry(function () use (&$calls): string {
            return ++$calls < 3 ? throw self::refusal(1226) : 'connecté';
        }, function (int $pause) use (&$pauses): void {
            $pauses[] = $pause;
        });

        self::assertSame('connecté', $result);
        self::assertCount(2, $pauses);
        self::assertGreaterThan($pauses[0], $pauses[1]);
    }

    public function testGivesUpAfterFourAttempts(): void
    {
        $calls = 0;
        try {
            Database::withRetry(function () use (&$calls): never {
                $calls++;
                throw self::refusal(2002);
            }, fn (int $pause) => null);
            self::fail('Une erreur était attendue.');
        } catch (\PDOException) {
            self::assertSame(4, $calls);
        }
    }

    public function testWrongPasswordFailsAtOnce(): void
    {
        $calls = 0;
        try {
            Database::withRetry(function () use (&$calls): never {
                $calls++;
                throw self::refusal(1045);
            }, fn (int $pause) => null);
            self::fail('Une erreur était attendue.');
        } catch (\PDOException) {
            self::assertSame(1, $calls);
        }
    }
}
