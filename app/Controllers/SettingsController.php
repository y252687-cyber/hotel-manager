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
        $hotel = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$hotel) {
            Session::flash('error', 'Aucun hôtel associé à votre compte.');
            $this->redirect(Env::get('APP_URL') . (Auth::roleId() === 1 ? '/admin/dashboard' : '/dashboard'));
        }
        View::renderWithLayout('settings/index', 'app', [
            'hotel' => $hotel,
            'csrfField' => Csrf::field(), 
            'success' => Session::flash('success')
        ]);
    }
    
    public function update(Request $r): void {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $name = trim((string) $r->post('name', ''));
        $address = trim((string) $r->post('address', ''));
        $phone = trim((string) $r->post('phone', ''));
        $email = trim((string) $r->post('email', ''));
        if ($name === '' || strlen($name) > 150 || strlen($address) > 255 || strlen($phone) > 30
            || strlen($email) > 150 || ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            Session::flash('error', 'Informations invalides : vérifiez le nom, l\'adresse, le téléphone et l\'email.');
            $this->redirect(Env::get('APP_URL') . '/settings');
        }

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("UPDATE hotels SET name=:n, address=:a, phone=:p, email=:e WHERE id=:hid");
        $stmt->execute([
            ':n' => $name,
            ':a' => $address,
            ':p' => $phone !== '' ? $phone : null,
            ':e' => $email !== '' ? $email : null,
            ':hid' => Auth::hotelId()
        ]);
        Session::flash('success', 'Paramètres mis à jour.');
        $this->redirect(Env::get('APP_URL') . '/settings');
    }
}