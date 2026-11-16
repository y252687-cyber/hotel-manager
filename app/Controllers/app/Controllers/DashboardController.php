<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Env;
use App\Core\Database;
use App\Core\View;

class DashboardController extends Controller
{
    public function index(): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $hotelId = Auth::hotelId();
        $pdo = Database::getInstance();

        // 1. Recettes du jour (somme des paiements d'aujourd'hui)
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE hotel_id = :hid AND DATE(paid_at) = CURDATE()");
        $stmt->execute([':hid' => $hotelId]);
        $todayRevenue = (float) $stmt->fetchColumn();

        // 2. Chambres occupées / total
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available
            FROM rooms WHERE hotel_id = :hid
        ");
        $stmt->execute([':hid' => $hotelId]);
        $roomStats = $stmt->fetch(\PDO::FETCH_ASSOC);

        // 3. Clients présents (séjours actifs)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND status = 'active'");
        $stmt->execute([':hid' => $hotelId]);
        $clientsPresent = (int) $stmt->fetchColumn();

        // On passe les données à la vue
        View::renderWithLayout('dashboard/index', 'app', [
            'todayRevenue'   => $todayRevenue,
            'totalRooms'     => (int) $roomStats['total'],
            'occupiedRooms'  => (int) $roomStats['occupied'],
            'availableRooms' => (int) $roomStats['available'],
            'clientsPresent' => $clientsPresent,
        ]);
    }
}