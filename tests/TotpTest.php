<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Totp;
use PHPUnit\Framework\TestCase;

final class TotpTest extends TestCase
{
    // Secret des vecteurs publics de la RFC 6238 (« 12345678901234567890 » en base32)
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function testRfcVectors(): void
    {
        self::assertSame('287082', Totp::code(self::SECRET, intdiv(59, 30)));
        self::assertSame('081804', Totp::code(self::SECRET, intdiv(1111111109, 30)));
        self::assertSame('005924', Totp::code(self::SECRET, intdiv(1234567890, 30)));
    }

    public function testOnlyNeighbouringStepsAreAccepted(): void
    {
        self::assertSame(1, Totp::matchingStep(self::SECRET, '287082', 59));
        self::assertSame(1, Totp::matchingStep(self::SECRET, '287082', 89));
        self::assertNull(Totp::matchingStep(self::SECRET, '287082', 120));
        self::assertNull(Totp::matchingStep(self::SECRET, '28708', 59));
    }

    public function testSecretIsUnreadableWithoutTheSameKey(): void
    {
        $secret = Totp::newSecret();
        $stored = Totp::encrypt($secret, str_repeat('a', 64));

        self::assertSame(32, strlen($secret));
        self::assertStringNotContainsString($secret, $stored);
        self::assertSame($secret, Totp::decrypt($stored, str_repeat('a', 64)));
        self::assertNull(Totp::decrypt($stored, str_repeat('b', 64)));
    }
}
