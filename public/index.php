<?php
declare(strict_types=1);

// On force l'affichage des erreurs AVANT tout
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    $baseDir = BASE_PATH . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relative = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) require $file;
});

use App\Core\Env;
try {
    Env::load(BASE_PATH . '/.env');
} catch (\RuntimeException $e) {
    die("Erreur critique : " . $e->getMessage());
}

use App\Core\App;
$app = new App();
$app->run();