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
use App\Models\Reservation;
use App\Models\Stay;

class ReservationController extends Controller {
    
    // 🔒 SÉCURITÉ GLOBALE : On vérifie les droits au début de chaque méthode
    private function checkAccess(): void {
        if (!Auth::check()) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }
        if (!\App\Core\Permission::can('reservations.view')) {
            Session::flash('error', 'Accès refusé : vous n\'avez pas le droit de gérer les réservations.');
            $this->redirect(Env::get('APP_URL') . '/dashboard');
        }
    }

    public function index(Request $r): void {
        $this->checkAccess();
        
        $pdo = Database::getInstance();
        
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE hotel_id = :hid AND is_anonymous = 0");
        $stmt->execute([':hid' => Auth::hotelId()]);
        $clients = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE hotel_id = :hid AND status = 'available'");
        $stmt->execute([':hid' => Auth::hotelId()]);
        $rooms = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        View::renderWithLayout('reservations/index', 'app', [
            'reservations' => Reservation::all(Auth::hotelId()),
            'clients' => $clients, 
            'rooms' => $rooms, 
            'csrfField' => Csrf::field(),
            'success' => Session::flash('success')
        ]);
    }

    public function store(Request $r): void {
        $this->checkAccess();
        Csrf::check();
        
        Reservation::create([
            'hotel_id' => Auth::hotelId(), 
            'client_id' => (int)$r->post('client_id'),
            'room_id' => (int)$r->post('room_id'), 
            'check_in_planned' => $r->post('check_in'),
            'check_out_planned' => $r->post('check_out'), 
            'created_by' => Auth::id()
        ]);
        Session::flash('success', 'Réservation enregistrée.');
        $this->redirect(Env::get('APP_URL') . '/reservations');
    }

    public function checkin(Request $r, int $id): void {
        $this->checkAccess();
        Csrf::check();
        
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = :id AND hotel_id = :hid");
        $stmt->execute([':id' => $id, ':hid' => Auth::hotelId()]);
        $res = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$res) {
            Session::flash('error', 'Réservation introuvable.');
            $this->redirect(Env::get('APP_URL') . '/reservations');
        }

        // Créer le séjour réel
        Stay::create([
            'hotel_id' => Auth::hotelId(),
            'client_id' => $res['client_id'],
            'room_id' => $res['room_id'],
            'type' => 'night',
            'is_anonymous' => 0,
            'planned_check_out' => $res['check_out_planned'] . ' 12:00:00',
            'agreed_rate' => 0,
            'created_by' => Auth::id()
        ]);

        // Mettre à jour le statut de la réservation
        $pdo->prepare("UPDATE reservations SET status = 'checked_in' WHERE id = :id")->execute([':id' => $id]);

        Session::flash('success', 'Check-in effectué.');
        $this->redirect(Env::get('APP_URL') . '/stays');
    }
}