<?php

require_once __DIR__ . '/env.php';

/** [PBO][PEMWEB] Penyedia koneksi PDO bersama dengan konfigurasi aman untuk query database. */
class database
{
    private static ?PDO $connection = null;

    // [PBO] Simpan koneksi dalam properti statis agar pemanggil berbagi instance pada request ini.
    public function connect(): PDO
    {
        if (self::$connection === null) {
            $dsn = 'mysql:host=' . DBHOST . ';dbname=' . DBNAME . ';charset=utf8mb4';
            self::$connection = new PDO($dsn, DBUSER, DBPASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return self::$connection;
    }
}
