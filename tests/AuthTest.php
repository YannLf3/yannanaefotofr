<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Auth;
use App\Models\User;
use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    public function testDummyHashCostsTheSameAsARealOne(): void
    {
        // Échoue si une nouvelle version de PHP change le coût par défaut : régénérer les faux hashs.
        self::assertFalse(password_needs_rehash(Auth::dummyHash(), User::algo()));
    }

    public function testFailureQuotaIsPerIpAndNormalizedEmail(): void
    {
        $key = Auth::failureKey('203.0.113.1', 'yann@example.test');

        // Casse et espaces ne donnent pas un nouveau quota
        self::assertSame($key, Auth::failureKey('203.0.113.1', '  Yann@Example.TEST '));
        // Une autre IP n'est pas bloquée par les échecs de la première
        self::assertNotSame($key, Auth::failureKey('203.0.113.2', 'yann@example.test'));
        self::assertNotSame($key, Auth::failureKey('203.0.113.1', 'anae@example.test'));
    }
}
