<?php
/**
 * Envoi en masse des rapports propriétaire (cron).
 *
 * Usage CLI :
 *   php scripts/send_owner_reports.php daily   [--dry-run] [YYYY-MM-DD]
 *   php scripts/send_owner_reports.php weekly  [--dry-run] [YYYY-MM-DD]
 *
 * Par défaut, le rapport porte sur la veille (journée terminée). Seuls les
 * hôtels dont l'abonnement est valide et dont le forfait inclut la
 * fonctionnalité reçoivent le rapport. Chaque envoi est journalisé.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI uniquement.\n");
}

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function (string $class) {
    $prefix  = 'App\\';
    $len     = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relative = substr($class, $len);
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) require $file;
});

use App\Core\Database;
use App\Core\Env;
use App\Core\OwnerReport;
use App\Core\Subscription;

Env::load(BASE_PATH . '/.env');

$period = 'daily';
$dryRun = false;
$date = date('Y-m-d', strtotime('-1 day'));

foreach (array_slice($GLOBALS['argv'] ?? [], 1) as $arg) {
    if ($arg === 'weekly' || $arg === 'daily') {
        $period = $arg;
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $arg)) {
        $date = (string) $arg;
    }
}

$pdo = Database::getInstance();
$hotels = $pdo->query("SELECT id, name FROM hotels WHERE is_active = 1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$feature = OwnerReport::featureKey($period);
$sentCount = 0;
$skipCount = 0;

foreach ($hotels as $hotel) {
    $hotelId = (int) $hotel['id'];
    if (!Subscription::allowsHotel($hotelId) || !Subscription::planFeature($hotelId, $feature)) {
        $skipCount++;
        continue;
    }
    $res = OwnerReport::send($hotelId, $period, $date, $dryRun);
    if ($res['reason'] === 'dry_run') {
        echo "[dry-run] hôtel {$hotel['name']} (#{$hotelId}) -> {$res['recipient']}\n";
    } elseif ($res['sent']) {
        $sentCount++;
        echo "[envoye] hôtel {$hotel['name']} (#{$hotelId}) -> {$res['recipient']}\n";
    } else {
        echo "[echec:{$res['reason']}] hôtel {$hotel['name']} (#{$hotelId})\n";
    }
}

echo "Terminé ({$period}, {$date}) : {$sentCount} envoyé(s), {$skipCount} ignoré(s)" . ($dryRun ? ' [dry-run]' : '') . "\n";
