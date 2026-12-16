<?php

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $host    = (string) Env::get('DB_HOST', '127.0.0.1');
            $port    = (string) Env::get('DB_PORT', '3306');
            $dbname  = (string) Env::get('DB_NAME', 'hotel_manager');
            $charset = (string) Env::get('DB_CHARSET', 'utf8mb4');
            $user    = (string) Env::get('DB_USER', 'root');
            $pass    = (string) Env::get('DB_PASS', '');

            // Sécurité : si charset vide ou contient une collation (_unicode_ci), on force utf8mb4
            if ($charset === '' || str_contains($charset, '_')) {
                $charset = 'utf8mb4';
            }

            // Sécurité : si host vide, on force 127.0.0.1
            if ($host === '') {
                $host = '127.0.0.1';
            }

            // Sécurité : si port vide, on force 3306
            if ($port === '') {
                $port = '3306';
            }

            // Sécurité : si dbname vide, on force hotel_manager
            if ($dbname === '') {
                $dbname = 'hotel_manager';
            }

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

            try {
                self::$instance = new PDO(
                    $dsn,
                    $user,
                    $pass,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset}",
                    ]
                );
            } catch (PDOException $e) {
                die(
                    'Erreur de connexion BDD : ' . $e->getMessage()
                    . ' | DSN: ' . $dsn
                    . ' | USER: ' . $user
                );
            }
        }

        return self::$instance;
    }
}