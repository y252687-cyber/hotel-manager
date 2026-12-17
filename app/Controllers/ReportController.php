<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Subscription;
use App\Core\Request;
use App\Core\Auth;
use App\Core\Env;
use App\Core\View;
use App\Core\Database;

class ReportController extends Controller {
    
    public function revenues(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        $pdo = Database::getInstance();
        $hid = Auth::hotelId();

        $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE hotel_id = :hid AND DATE(paid_at) = CURDATE()");
        $stmt->execute([':hid' => $hid]); 
        $todayRevenue = $stmt->fetchColumn() ?? 0;
        
        $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE hotel_id = :hid AND MONTH(paid_at) = MONTH(CURDATE()) AND YEAR(paid_at) = YEAR(CURDATE())");
        $stmt->execute([':hid' => $hid]); 
        $monthRevenue = $stmt->fetchColumn() ?? 0;

        $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE hotel_id = :hid AND expense_date = CURDATE()");
        $stmt->execute([':hid' => $hid]); 
        $todayExpense = $stmt->fetchColumn() ?? 0;

        $stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE hotel_id = :hid AND MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE())");
        $stmt->execute([':hid' => $hid]); 
        $monthExpense = $stmt->fetchColumn() ?? 0;

        $canAdvanced = Subscription::planFeature((int) $hid, 'advanced_reports');
        $canExport = Subscription::planFeature((int) $hid, 'exports_csv');
        $byMethod = [];
        if ($canAdvanced) {
            $stmt = $pdo->prepare("
                SELECT method, COUNT(*) AS n, COALESCE(SUM(amount),0) AS total
                FROM payments
                WHERE hotel_id = :hid AND MONTH(paid_at) = MONTH(CURDATE()) AND YEAR(paid_at) = YEAR(CURDATE())
                GROUP BY method ORDER BY total DESC
            ");
            $stmt->execute([':hid' => $hid]);
            $byMethod = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        View::renderWithLayout('reports/revenues', 'app', [
            'todayRevenue' => $todayRevenue,
            'monthRevenue' => $monthRevenue,
            'todayExpense' => $todayExpense,
            'monthExpense' => $monthExpense,
            'todayProfit' => $todayRevenue - $todayExpense,
            'monthProfit' => $monthRevenue - $monthExpense,
            'canAdvanced' => $canAdvanced,
            'canExport' => $canExport,
            'byMethod' => $byMethod,
            'error' => \App\Core\Session::flash('error'),
            'success' => \App\Core\Session::flash('success'),
        ]);
    }

    /** Export CSV des paiements du mois (fonctionnalité exports_csv requise). */
    public function exportCsv(Request $r): void {
        if (!Auth::check()) $this->redirect(\App\Core\Env::get('APP_URL') . '/login');
        $hid = (int) Auth::hotelId();

        if (!Subscription::planFeature($hid, 'exports_csv')) {
            \App\Core\Session::flash('error', 'L\'export CSV n\'est pas inclus dans votre forfait actuel. Contactez l\'administrateur pour évoluer.');
            $this->redirect(\App\Core\Env::get('APP_URL') . '/revenues');
        }

        $month = (string) $r->get('month', date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT p.paid_at, p.amount, p.method, p.reference,
                   r.number AS room_number, c.first_name, c.last_name, s.is_anonymous,
                   u.first_name AS cashier_first, u.last_name AS cashier_last
            FROM payments p
            JOIN stays s ON s.id = p.stay_id
            LEFT JOIN clients c ON c.id = s.client_id
            LEFT JOIN rooms r ON r.id = s.room_id
            LEFT JOIN users u ON u.id = p.received_by
            WHERE p.hotel_id = :hid AND DATE(p.paid_at) BETWEEN :start AND LAST_DAY(:start)
            ORDER BY p.paid_at ASC, p.id ASC
        ");
        $stmt->execute([':hid' => $hid, ':start' => $month . '-01']);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $methodLabels = ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'transfer' => 'Virement', 'card' => 'Carte bancaire', 'other' => 'Autre', 'manual' => 'Manuel'];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="paiements-' . $month . '.csv"');
        $out = fopen('php://output', 'w');
        // BOM UTF-8 pour Excel + séparateur point-virgule (habitudes FR)
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Chambre', 'Client', 'Montant (FCFA)', 'Moyen', 'Référence', 'Encaissé par'], ';');
        foreach ($rows as $row) {
            $client = (int) $row['is_anonymous'] === 1
                ? 'Passage anonyme'
                : trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            fputcsv($out, [
                date('d/m/Y H:i', strtotime($row['paid_at'])),
                $row['room_number'] ?? '',
                $client,
                (float) $row['amount'],
                $methodLabels[$row['method']] ?? $row['method'],
                $row['reference'] ?? '',
                trim(($row['cashier_first'] ?? '') . ' ' . ($row['cashier_last'] ?? '')),
            ], ';');
        }
        fclose($out);
        exit;
    }
    
    public function index(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        View::renderWithLayout('reports/index', 'app');
    }
}