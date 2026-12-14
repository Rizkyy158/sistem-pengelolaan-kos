<?php
/**
 * Database
 *
 * Satu-satunya tempat membuat koneksi PDO (prinsip DRY).
 * Semua model memakai koneksi yang sama sehingga transaksi database
 * dapat mencakup beberapa model sekaligus.
 */
class Database
{
    private static ?PDO $koneksi = null;

    /** Mengembalikan koneksi PDO yang sama pada setiap pemanggilan. */
    public static function koneksi(): PDO
    {
        if (self::$koneksi === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            self::$koneksi = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$koneksi;
    }

    /**
     * Menjalankan $kerja di dalam satu transaksi.
     * Jika terjadi galat, semua perubahan dibatalkan (rollback).
     *
     * @return mixed nilai yang dikembalikan oleh $kerja
     */
    public static function transaksi(callable $kerja)
    {
        $db = self::koneksi();
        $db->beginTransaction();

        try {
            $hasil = $kerja();
            $db->commit();
            return $hasil;
        } catch (Throwable $galat) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $galat;
        }
    }
}
