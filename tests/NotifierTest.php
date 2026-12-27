<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Notifier;
use PHPUnit\Framework\TestCase;

final class NotifierTest extends TestCase
{
    public function testMailHasOnlyALinkToTheBackOffice(): void
    {
        [$to, , $body, $headers] = Notifier::compose('equipe@example.test', '', 'https://exemple.test');

        self::assertSame('equipe@example.test', $to);
        self::assertStringContainsString('https://exemple.test/admin/messages', $body);
        self::assertSame('ne-pas-repondre@exemple.test', $headers['From']);
    }

    public function testInvalidAddressesAreRefused(): void
    {
        self::assertNull(Notifier::compose("a@example.test\r\nBcc: b@example.test", '', 'https://exemple.test'));
        self::assertNull(Notifier::compose('a@example.test', 'pas une adresse', 'https://exemple.test'));
    }
}
