<?php
namespace App\Controllers;
use App\Core\Controller;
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

        View::renderWithLayout('reports/revenues', 'app', [
            'todayRevenue' => $todayRevenue,
            'monthRevenue' => $monthRevenue,
            'todayExpense' => $todayExpense,
            'monthExpense' => $monthExpense,
            'todayProfit' => $todayRevenue - $todayExpense,
            'monthProfit' => $monthRevenue - $monthExpense,
        ]);
    }
    
    public function index(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        View::renderWithLayout('reports/index', 'app');
    }
}