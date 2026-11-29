<?php

require_once __DIR__ . '/env.php';

class database
{
    //untuk menyimpan koneksi
    private static ?PDO $conn = null;

    //membuat koneksi hanya jika belum ada
    public function connect(): PDO
    {
        if(self::$conn === null){
            $dsn = "mysqlhost=" . DBHOST . 
                "; dbname=" . DBNAME . 
                "; dbuser=" . DBUSER .
                "; dbpass=" . DBPASS;
                self::$conn = new PDO($dsn, DBUSER, DBPASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION ,
                    PDO::ATTR_DEFAULT_FETCH_MODE =>  PDO::FETCH_ASSOC
                ]);
        }
        //pakai ulang koneksi yang sudah ada
        return self::$conn;
    }
}