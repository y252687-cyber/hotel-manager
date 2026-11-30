<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Env;
use App\Core\Database;
use App\Core\View;
use App\Models\Stay;
use App\Models\Client;
use PDO;

class StayController extends Controller
{
    public function index(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $hotelId = Auth::hotelId();
        $pdo = Database::getInstance();

        $stays = Stay::all($hotelId, 'all_active');

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND DATE(check_in_at) = CURDATE()");
        $stmt->execute([':hid' => $hotelId]);
        $arrivalsToday = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND DATE(planned_check_out) = CURDATE()");
        $stmt->execute([':hid' => $hotelId]);
        $departuresToday = (int) $stmt->fetchColumn();

        $stats = [
            'active_stays' => count(array_filter($stays, fn($s) => $s['status'] === 'active')),
            'arrivals_today' => $arrivalsToday,
            'departures_today' => $departuresToday,
        ];

        View::renderWithLayout('stays/index', 'app', [
            'action'  => 'list',
            'stays'   => $stays,
            'stats'   => $stats,
            'error'   => Session::flash('error'),
            'success' => Session::flash('success'),
            'csrfField' => '',
            'clients' => [],
            'rooms'   => [],
            'stay'    => null,
        ]);
    }

    public function create(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $hotelId = Auth::hotelId();
        $pdo = Database::getInstance();
        
        $stmt = $pdo->prepare("
            SELECT r.*, c.name AS category_name 
            FROM rooms r 
            JOIN room_categories c ON c.id = r.category_id 
            WHERE r.hotel_id = :hid AND r.status = 'available'
        ");
        $stmt->execute([':hid' => $hotelId]);
        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT * FROM clients WHERE hotel_id = :hid AND is_anonymous = 0 ORDER BY first_name");
        $stmt->execute([':hid' => $hotelId]);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        View::renderWithLayout('stays/index', 'app', [
            'action'     => 'create',
            'stay'       => null,
            'stays'      => [],
            'stats'      => [],
            'clients'    => $clients,
            'rooms'      => $rooms,
            'csrfField'  => Csrf::field(),
            'error'      => Session::flash('error'),
            'success'    => null,
        ]);
    }

    public function store(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $hotelId = Auth::hotelId();
        $roomId = (int) $r->post('room_id');
        $clientId = (int) $r->post('client_id');
        $isAnonymous = (int) $r->post('is_anonymous', 0);
        
        if ($isAnonymous) {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("SELECT id FROM clients WHERE hotel_id = :hid AND is_anonymous = 1 LIMIT 1");
            $stmt->execute([':hid' => $hotelId]);
            $anon = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($anon) {
                $clientId = (int) $anon['id'];
            } else {
                $stmt = $pdo->prepare("INSERT INTO clients (hotel_id, first_name, last_name, phone, is_anonymous) VALUES (:hid, 'Client', 'Passage', '-', 1)");
                $stmt->execute([':hid' => $hotelId]);
                $clientId = (int) $pdo->lastInsertId();
            }
        }

        if (!$isAnonymous && $clientId <= 0) {
            Session::flash('error', 'Veuillez sélectionner un client ou choisir "Passage Anonyme".');
            $this->redirect(Env::get('APP_URL') . '/stays/create');
        }

        $type = $r->post('type', 'day_pass');
        $duration = (int) $r->post('duration_hours', 1);
        
        $checkIn = new \DateTime();
        if ($type === 'day_pass') {
            $checkOut = (clone $checkIn)->modify("+{$duration} hours");
        } else {
            $checkOut = (clone $checkIn)->modify("+1 day")->setTime(12, 0);
        }

        $agreedRate = (float) $r->post('agreed_rate', 0);

        try {
            $newStayId = Stay::create([
                'hotel_id'          => $hotelId,
                'client_id'         => $clientId,
                'room_id'           => $roomId,
                'type'              => $type,
                'is_anonymous'      => $isAnonymous,
                'planned_check_out' => $checkOut->format('Y-m-d H:i:s'),
                'agreed_rate'       => $agreedRate,
                'created_by'        => Auth::id(),
            ]);

            Session::flash('success', 'Séjour créé. Cliquez sur "Encaisser" pour démarrer le décompte.');
            $this->redirect(Env::get('APP_URL') . '/stays/' . $newStayId . '/pay');
            
        } catch (\Exception $e) {
            Session::flash('error', 'Erreur: ' . $e->getMessage());
            $this->redirect(Env::get('APP_URL') . '/stays/create');
        }
    }

    public function checkout(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $stay = Stay::find($id, Auth::hotelId());
        if (!$stay) {
            Session::flash('error', 'Séjour introuvable.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        if ($stay['status'] !== 'active') {
            Session::flash('error', 'Ce séjour ne peut pas être clôturé.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        if ((float) $stay['balance'] > 0) {
            Session::flash('error', 'Impossible de clôturer : le client doit encore ' . number_format((float) $stay['balance']) . ' FCFA.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        if (Stay::checkout($id, Auth::hotelId())) {
            Session::flash('success', 'Séjour clôturé. Chambre en nettoyage.');
        } else {
            Session::flash('error', 'Erreur lors de la clôture.');
        }
        $this->redirect(Env::get('APP_URL') . '/stays');
    }

    public function extend(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $hours = (int) $r->post('extra_hours', 1);
        $amount = (float) $r->post('extra_amount', 0);

        if (Stay::extend($id, Auth::hotelId(), $hours, $amount)) {
            Session::flash('success', "Séjour prolongé de {$hours} heure(s).");
        } else {
            Session::flash('error', 'Erreur lors de la prolongation.');
        }
        $this->redirect(Env::get('APP_URL') . '/stays');
    }
}