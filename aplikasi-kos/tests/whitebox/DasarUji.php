<?php
use PHPUnit\Framework\TestCase;

/** Kelas dasar: mengembalikan database ke data awal (Object Diagram) sebelum tiap test. */
abstract class DasarUji extends TestCase
{
    protected function setUp(): void
    {
        $sql = dirname(__DIR__, 2) . '/database/db_kos.sql';
        exec('mysql -uroot < ' . escapeshellarg($sql) . ' 2>&1', $keluar, $kode);
        $this->assertSame(0, $kode, implode("\n", $keluar));
    }

    protected function sql(string $query): string
    {
        return trim((string) shell_exec('mysql -uroot db_kos -N -e ' . escapeshellarg($query)));
    }
}
