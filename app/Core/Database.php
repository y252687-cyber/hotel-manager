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
            $portRaw = (string) Env::get('DB_PORT', '3306');
            $dbname  = (string) Env::get('DB_NAME', 'hotel_manager');
            $charset = (string) Env::get('DB_CHARSET', 'utf8mb4');
            $user    = (string) Env::get('DB_USER', 'root');
            $pass    = (string) Env::get('DB_PASS', '');

            // Validation stricte des paramètres de connexion (anti-injection DSN)
            if (!preg_match('/^[A-Za-z0-9._-]+$/', $host)) {
                $host = '127.0.0.1';
            }
            $port = filter_var($portRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
            if ($port === false) {
                $port = 3306;
            }
            if (!preg_match('/^[A-Za-z0-9_]+$/', $dbname)) {
                $dbname = 'hotel_manager';
            }
            if (!in_array($charset, ['utf8mb4', 'utf8'], true)) {
                $charset = 'utf8mb4';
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
                // Ne jamais exposer le DSN, l'utilisateur ou le message SQL à l'écran
                error_log('[db] Échec de connexion : ' . $e->getMessage());
                throw new \RuntimeException('Base de données indisponible.');
            }
        }

        return self::$instance;
    }
}
