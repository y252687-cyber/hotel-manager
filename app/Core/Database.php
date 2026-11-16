<?php
namespace App\Core;
use PDO;
use PDOException;
class Database {
    private static ?PDO $instance = null;
    private function __construct() {}
    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=".Env::get('DB_HOST').";port=".Env::get('DB_PORT').";dbname=".Env::get('DB_NAME').";charset=".Env::get('DB_CHARSET');
            self::$instance = new PDO($dsn, Env::get('DB_USER'), Env::get('DB_PASS'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$instance;
    }
}