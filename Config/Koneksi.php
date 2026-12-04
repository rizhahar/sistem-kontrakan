<?php

require_once __DIR__ . '/env.php';

class database
{
    private static ?PDO $connection = null;

    // Gunakan satu koneksi PDO untuk seluruh request.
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
