<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Maintenance;
use PHPUnit\Framework\TestCase;

final class MaintenanceTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . '/atny-purge-' . bin2hex(random_bytes(4));
        mkdir($this->base . '/storage/tmp', 0777, true);
        mkdir($this->base . '/storage/logs', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->base));
    }

    public function testPurgesOnlyExpiredBackupsAndLogs(): void
    {
        $removed = [
            $this->file('tmp/sauvegarde-aaaa.sql', 2),
            $this->file('tmp/sauvegarde-bbbb.zip', 2),
            $this->file('logs/app-2000-01-01.log', 31),
        ];
        $kept = [
            $this->file('tmp/sauvegarde-cccc.sql', 0),
            $this->file('tmp/autre.zip', 40),
            $this->file('tmp/.daily', 40),
            $this->file('logs/app-2000-01-02.log', 29),
            $this->file('logs/autre.log', 40),
        ];

        Maintenance::purgeFiles($this->base);

        foreach ($removed as $file) {
            self::assertFileDoesNotExist($file);
        }
        foreach ($kept as $file) {
            self::assertFileExists($file);
        }
    }

    private function file(string $name, int $daysOld): string
    {
        $path = $this->base . '/storage/' . $name;
        touch($path, time() - $daysOld * 86400 - 60);

        return $path;
    }
}
