<?php

declare(strict_types=1);

namespace Tests;

use App\Core\App;
use PHPUnit\Framework\TestCase;

final class AppKeyTest extends TestCase
{
    public function testOnlyALongKeyWithoutSpacesIsAccepted(): void
    {
        self::assertTrue(App::isStrongKey(bin2hex(random_bytes(32))));
        self::assertFalse(App::isStrongKey(''));
        self::assertFalse(App::isStrongKey('trop-courte'));
        // Valeur lue quand .env.example est copié sans remplir la clé
        self::assertFalse(App::isStrongKey('# 64 caractères hexadécimaux (secret HMAC : limites de débit, stats)'));
    }
}
