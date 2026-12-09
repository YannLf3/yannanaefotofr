<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Env;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    public function testParsesValuesQuotesAndComments(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, implode("\n", [
            '# commentaire',
            'TEST_PLAIN=valeur   # commentaire de fin',
            'TEST_QUOTED="avec # dièse"',
            'TEST_EMPTY=',
            'test_minuscule=ignorée',
            'TEST_BOOL=true',
        ]));

        Env::load($file);
        unlink($file);

        self::assertSame('valeur', Env::get('TEST_PLAIN'));
        self::assertSame('avec # dièse', Env::get('TEST_QUOTED'));
        self::assertSame('défaut', Env::get('TEST_EMPTY', 'défaut'));
        self::assertNull(Env::get('test_minuscule'));
        self::assertTrue(Env::bool('TEST_BOOL'));
    }

    public function testMissingFileThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        Env::load('/chemin/inexistant/.env');
    }
}
