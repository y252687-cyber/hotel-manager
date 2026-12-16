<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Env;
use App\Core\View;
use App\Core\Database;

class ExpenseController extends Controller {
    public function index(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM expenses WHERE hotel_id = :hid ORDER BY expense_date DESC");
        $stmt->execute([':hid' => Auth::hotelId()]);
        View::renderWithLayout('expenses/index', 'app', [
            'expenses' => $stmt->fetchAll(\PDO::FETCH_ASSOC), 
            'csrfField' => Csrf::field(), 
            'success' => Session::flash('success')
        ]);
    }
    
    public function store(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $category = trim((string) $r->post('category', ''));
        $label = trim((string) $r->post('label', ''));
        $amount = (float) $r->post('amount', 0);
        $date = trim((string) $r->post('expense_date', ''));

        $dateOk = \DateTimeImmutable::createFromFormat('Y-m-d', $date) !== false;
        if ($label === '' || strlen($label) > 255 || strlen($category) > 100
            || $amount <= 0 || !$dateOk || $date > date('Y-m-d')) {
            Session::flash('error', 'Dépense invalide : libellé, montant positif et date valide (non future) requis.');
            $this->redirect(Env::get('APP_URL') . '/expenses');
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("INSERT INTO expenses (hotel_id, category, label, amount, expense_date, recorded_by) VALUES (:hid, :cat, :label, :amount, :date, :user)");
        $stmt->execute([
            ':hid' => Auth::hotelId(), 
            ':cat' => $category !== '' ? $category : null,
            ':label' => $label,
            ':amount' => $amount,
            ':date' => $date,
            ':user' => Auth::id()
        ]);
        Session::flash('success', 'Dépense enregistrée.');
        $this->redirect(Env::get('APP_URL') . '/expenses');
    }
}