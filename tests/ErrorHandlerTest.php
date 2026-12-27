<?php

declare(strict_types=1);

namespace Tests;

use App\Core\ErrorHandler;
use App\Core\Logger;
use PHPUnit\Framework\TestCase;

final class ErrorHandlerTest extends TestCase
{
    private int $level;

    protected function setUp(): void
    {
        $this->level = error_reporting(E_ALL); // comme en production (register)
    }

    protected function tearDown(): void
    {
        error_reporting($this->level);
    }

    public function testDeprecationIsLoggedNotThrown(): void
    {
        $dir = sys_get_temp_dir() . '/atny-log-' . bin2hex(random_bytes(4));
        Logger::init($dir, 'test');
        try {
            self::assertTrue(ErrorHandler::handle(E_DEPRECATED, 'ancienne fonction', 'x.php', 1));
            self::assertStringContainsString('ancienne fonction', (string) file_get_contents($dir . '/app-' . date('Y-m-d') . '.log'));
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
            Logger::init('', '-');
        }
    }

    public function testOtherErrorsStillThrow(): void
    {
        $this->expectException(\ErrorException::class);
        ErrorHandler::handle(E_WARNING, 'avertissement', 'x.php', 1);
    }
}
