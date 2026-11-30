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

        // 1. Recettes du jour
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE hotel_id = :hid AND DATE(paid_at) = CURDATE()");
        $stmt->execute([':hid' => $hotelId]);
        $todayRevenue = (float) $stmt->fetchColumn();

        // 2. Chambres occupées / libres / total
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available
            FROM rooms WHERE hotel_id = :hid
        ");
        $stmt->execute([':hid' => $hotelId]);
        $roomStats = $stmt->fetch(\PDO::FETCH_ASSOC);

        // 3. Clients présents
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND status = 'active'");
        $stmt->execute([':hid' => $hotelId]);
        $clientsPresent = (int) $stmt->fetchColumn();

        // 4. Séjours en cours (pour le tableau)
        $stmt = $pdo->prepare("
            SELECT s.*, r.number AS room_number, c.first_name, c.last_name, c.is_anonymous
            FROM stays s
            JOIN rooms r ON r.id = s.room_id
            JOIN clients c ON c.id = s.client_id
            WHERE s.hotel_id = :hid AND s.status = 'active'
            ORDER BY s.check_in_at DESC LIMIT 5
        ");
        $stmt->execute([':hid' => $hotelId]);
        $activeStays = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // 5. Arrivées à venir (pour le tableau)
        $stmt = $pdo->prepare("
            SELECT res.*, r.number AS room_number, c.first_name, c.last_name
            FROM reservations res
            JOIN rooms r ON r.id = res.room_id
            JOIN clients c ON c.id = res.client_id
            WHERE res.hotel_id = :hid AND res.status = 'confirmed' AND res.check_in_planned >= CURDATE()
            ORDER BY res.check_in_planned ASC LIMIT 5
        ");
        $stmt->execute([':hid' => $hotelId]);
        $upcomingReservations = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // 6. Dernières transactions (pour le tableau)
        $stmt = $pdo->prepare("
            SELECT p.*, r.number AS room_number
            FROM payments p
            LEFT JOIN stays s ON s.id = p.stay_id
            LEFT JOIN rooms r ON r.id = s.room_id
            WHERE p.hotel_id = :hid
            ORDER BY p.paid_at DESC LIMIT 5
        ");
        $stmt->execute([':hid' => $hotelId]);
        $rawPayments = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        // Traduction des moyens de paiement
        $recentPayments = array_map(function($p) {
            $methods = [
                'cash' => 'Espèces',
                'transfer' => 'Virement',
                'mobile_money' => 'Mobile Money',
                'card' => 'Carte Bancaire',
                'other' => 'Autre'
            ];
            $p['method_label'] = $methods[$p['method']] ?? $p['method'];
            return $p;
        }, $rawPayments);

        // 7. Calcul des arrivées et départs du jour (pour les nouveaux KPI)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND DATE(check_in_at) = CURDATE()");
        $stmt->execute([':hid' => $hotelId]);
        $arrivalsToday = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND DATE(planned_check_out) = CURDATE()");
        $stmt->execute([':hid' => $hotelId]);
        $departuresToday = (int) $stmt->fetchColumn();

        // Envoi de toutes les données à la vue
        View::renderWithLayout('dashboard/index', 'app', [
            'todayRevenue'         => $todayRevenue,
            'totalRooms'           => (int) ($roomStats['total'] ?? 0),
            'occupiedRooms'        => (int) ($roomStats['occupied'] ?? 0),
            'availableRooms'       => (int) ($roomStats['available'] ?? 0),
            'clientsPresent'       => $clientsPresent,
            'activeStays'          => $activeStays,
            'upcomingReservations' => $upcomingReservations,
            'recentPayments'       => $recentPayments,
            'arrivalsToday'        => $arrivalsToday,
            'departuresToday'      => $departuresToday,
        ]);
    }
}