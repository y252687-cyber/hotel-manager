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

class SettingsController extends Controller {
    public function index(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = :hid");
        $stmt->execute([':hid' => Auth::hotelId()]);
        View::renderWithLayout('settings/index', 'app', [
            'hotel' => $stmt->fetch(\PDO::FETCH_ASSOC), 
            'csrfField' => Csrf::field(), 
            'success' => Session::flash('success')
        ]);
    }
    
    public function update(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("UPDATE hotels SET name=:n, address=:a, phone=:p, email=:e WHERE id=:hid");
        $stmt->execute([
            ':n' => $r->post('name'), 
            ':a' => $r->post('address'), 
            ':p' => $r->post('phone'), 
            ':e' => $r->post('email'), 
            ':hid' => Auth::hotelId()
        ]);
        Session::flash('success', 'Paramètres mis à jour.');
        $this->redirect(Env::get('APP_URL') . '/settings');
    }
}