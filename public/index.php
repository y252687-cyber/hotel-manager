<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

define('BASE_PATH', dirname(__DIR__));

$logDir = BASE_PATH . '/storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0770, true);
}
ini_set('error_log', $logDir . '/app.log');

spl_autoload_register(function (string $class) {
    $prefix  = 'App\\';
    $baseDir = BASE_PATH . '/app/';
    $len     = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relative = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) require $file;
});

use App\Core\Env;

try {
    Env::load(BASE_PATH . '/.env');
} catch (\Throwable $e) {
    error_log('[boot] ' . $e->getMessage());
    http_response_code(500);
    die('Erreur de configuration du serveur.');
}

$debug = filter_var(Env::get('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $debug ? '1' : '0');

// Sécurité : en-têtes HTTP (CSP compatible avec les styles/scripts inline existants)
$appUrl = (string) Env::get('APP_URL', '');
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || str_starts_with($appUrl, 'https://');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if ($isHttps) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Opcache : uniquement en développement (jamais en production)
if ($debug && function_exists('opcache_reset')) {
    opcache_reset();
}

use App\Core\App;

// Dépendances Composer (Dompdf…) — requis pour les reçus PDF
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
}

try {
    $app = new App();
    $app->run();
} catch (\Throwable $e) {
    error_log('[app] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if ($debug) {
        echo '<pre>' . htmlspecialchars($e->getMessage()) . "\n" . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        echo 'Une erreur interne est survenue. Merci de réessayer plus tard.';
    }
}
