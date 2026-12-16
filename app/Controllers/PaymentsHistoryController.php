<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Auth;
use App\Core\Env;
use App\Core\View;
use App\Core\Database;

class PaymentsHistoryController extends Controller
{
    public function index(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        
        $pdo = Database::getInstance();
        $hotelId = Auth::hotelId();

        // Filtres
        $startDate = (string) $r->get('start_date', date('Y-m-01'));
        $endDate = (string) $r->get('end_date', date('Y-m-d'));
        $method = (string) $r->get('method', 'all');
        if (\DateTimeImmutable::createFromFormat('Y-m-d', $startDate) === false) $startDate = date('Y-m-01');
        if (\DateTimeImmutable::createFromFormat('Y-m-d', $endDate) === false) $endDate = date('Y-m-d');
        if ($startDate > $endDate) { [$startDate, $endDate] = [$endDate, $startDate]; }
        if (!in_array($method, ['all','cash','transfer','mobile_money','card','other'], true)) $method = 'all';

        $sql = "SELECT p.*, r.number AS room_number 
                FROM payments p
                LEFT JOIN stays s ON s.id = p.stay_id
                LEFT JOIN rooms r ON r.id = s.room_id
                WHERE p.hotel_id = :hid 
                AND DATE(p.paid_at) >= :start 
                AND DATE(p.paid_at) <= :end";
        
        $params = [':hid' => $hotelId, ':start' => $startDate, ':end' => $endDate];

        if ($method !== 'all') {
            $sql .= " AND p.method = :method";
            $params[':method'] = $method;
        }

        $sql .= " ORDER BY p.paid_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Traduction des moyens
        $methodsLabels = [
            'cash' => 'Espèces',
            'transfer' => 'Virement',
            'mobile_money' => 'Mobile Money',
            'card' => 'Carte Bancaire',
            'other' => 'Autre'
        ];

        // Statistiques
        $totalAmount = 0;
        $totalCash = 0;
        $totalTransfer = 0;
        $totalMobile = 0;
        $totalCard = 0;
        $totalOther = 0;
        $count = count($payments);

        foreach ($payments as &$p) {
            $p['method_label'] = $methodsLabels[$p['method']] ?? $p['method'];
            $totalAmount += $p['amount'];
            if ($p['method'] === 'cash') $totalCash += $p['amount'];
            if ($p['method'] === 'transfer') $totalTransfer += $p['amount'];
            if ($p['method'] === 'mobile_money') $totalMobile += $p['amount'];
            if ($p['method'] === 'card') $totalCard += $p['amount'];
            if ($p['method'] === 'other') $totalOther += $p['amount'];
        }
        unset($p);

        View::renderWithLayout('payments/index', 'app', [
            'payments' => $payments,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'method' => $method,
            'totalAmount' => $totalAmount,
            'totalCash' => $totalCash,
            'totalTransfer' => $totalTransfer,
            'totalMobile' => $totalMobile,
            'totalCard' => $totalCard,
            'totalOther' => $totalOther,
            'count' => $count,
            'methodsLabels' => $methodsLabels
        ]);
    }
}