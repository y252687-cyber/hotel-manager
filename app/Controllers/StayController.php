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
        if ($hotelId === null) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }

        $roomId = (int) $r->post('room_id');
        $clientId = (int) $r->post('client_id');
        $isAnonymous = (int) $r->post('is_anonymous', 0) === 1 ? 1 : 0;

        $type = (string) $r->post('type', 'day_pass');
        if (!in_array($type, ['day_pass', 'night'], true)) {
            Session::flash('error', 'Type de séjour invalide.');
            $this->redirect(Env::get('APP_URL') . '/stays/create');
        }

        $duration = (int) $r->post('duration_hours', 1);
        if ($type === 'day_pass' && ($duration < 1 || $duration > 72)) {
            Session::flash('error', 'La durée doit être comprise entre 1 et 72 heures.');
            $this->redirect(Env::get('APP_URL') . '/stays/create');
        }
        if (!$isAnonymous && $clientId <= 0) {
            Session::flash('error', 'Veuillez sélectionner un client ou choisir "Passage Anonyme".');
            $this->redirect(Env::get('APP_URL') . '/stays/create');
        }

        $pdo = Database::getInstance();
        $newStayId = null;

        try {
            $pdo->beginTransaction();

            // Verrouiller la chambre et revérifier sa disponibilité
            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':id' => $roomId, ':hid' => $hotelId]);
            $room = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$room || $room['status'] !== 'available') {
                throw new \RuntimeException('Chambre introuvable ou plus disponible.');
            }

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE room_id = :rid AND hotel_id = :hid AND status IN ('pending','active','')");
            $stmt->execute([':rid' => $roomId, ':hid' => $hotelId]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new \RuntimeException('Cette chambre a déjà un séjour en cours ou en attente de paiement.');
            }

            // Client : anonyme système ou client existant de cet hôtel uniquement
            if ($isAnonymous) {
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE hotel_id = :hid AND is_anonymous = 1 LIMIT 1 FOR UPDATE");
                $stmt->execute([':hid' => $hotelId]);
                $anon = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($anon) {
                    $clientId = (int) $anon['id'];
                } else {
                    $stmt = $pdo->prepare("INSERT INTO clients (hotel_id, first_name, last_name, phone, is_anonymous) VALUES (:hid, 'Client', 'Passage', '-', 1)");
                    $stmt->execute([':hid' => $hotelId]);
                    $clientId = (int) $pdo->lastInsertId();
                }
            } else {
                $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = :id AND hotel_id = :hid AND is_anonymous = 0 LIMIT 1");
                $stmt->execute([':id' => $clientId, ':hid' => $hotelId]);
                if ($stmt->fetch(PDO::FETCH_ASSOC) === false) {
                    throw new \RuntimeException('Client introuvable dans cet hôtel.');
                }
            }

            // Durée et tarif : calculés côté serveur depuis la fiche chambre
            $priceHour = (float) $room['price_per_hour'];
            $priceNight = (float) $room['price_per_night'];
            $checkIn = new \DateTime();
            if ($type === 'day_pass') {
                if ($priceHour <= 0) {
                    throw new \RuntimeException('Tarif horaire non configuré pour cette chambre.');
                }
                $checkOut = (clone $checkIn)->modify("+{$duration} hours");
                $agreedRate = $duration * $priceHour;
            } else {
                if ($priceNight <= 0) {
                    throw new \RuntimeException('Tarif nuitée non configuré pour cette chambre.');
                }
                $checkOut = (clone $checkIn)->modify("+1 day")->setTime(12, 0);
                $agreedRate = $priceNight;
            }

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

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'Erreur lors de la création du séjour.';
            if (!$e instanceof \RuntimeException) {
                error_log('[stay] store failed: ' . $e->getMessage());
            }
            Session::flash('error', $msg);
            $this->redirect(Env::get('APP_URL') . '/stays/create');
        }

        Session::flash('success', 'Séjour créé. Cliquez sur "Encaisser" pour démarrer le décompte.');
        $this->redirect(Env::get('APP_URL') . '/stays/' . $newStayId . '/pay');
    }

    public function checkout(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $error = Stay::checkout($id, (int) Auth::hotelId());
        if ($error === null) {
            Session::flash('success', 'Séjour clôturé. Chambre en nettoyage.');
        } else {
            Session::flash('error', $error);
        }
        $this->redirect(Env::get('APP_URL') . '/stays');
    }

    public function cancel(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $error = Stay::cancel($id, (int) Auth::hotelId());
        if ($error === null) {
            Session::flash('success', 'Séjour annulé.');
        } else {
            Session::flash('error', $error);
        }
        $this->redirect(Env::get('APP_URL') . '/stays');
    }

    public function extend(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $hotelId = (int) Auth::hotelId();
        $hours = (int) $r->post('extra_hours', 1);
        if ($hours < 1 || $hours > 48) {
            Session::flash('error', 'Prolongation invalide : 1 à 48 heures maximum.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM stays WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);
            $stay = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stay || $stay['status'] !== 'active') {
                throw new \RuntimeException('Seul un séjour actif peut être prolongé.');
            }

            $stmt = $pdo->prepare("SELECT price_per_hour FROM rooms WHERE id = :id AND hotel_id = :hid LIMIT 1");
            $stmt->execute([':id' => $stay['room_id'], ':hid' => $hotelId]);
            $priceHour = (float) $stmt->fetchColumn();
            if ($priceHour <= 0) {
                throw new \RuntimeException('Tarif horaire non configuré pour cette chambre : prolongation impossible.');
            }
            $amount = $hours * $priceHour;

            $stmt = $pdo->prepare("
                UPDATE stays
                SET planned_check_out = DATE_ADD(planned_check_out, INTERVAL :hours HOUR),
                    agreed_rate = agreed_rate + :amount_rate,
                    balance = balance + :amount_balance
                WHERE id = :id AND hotel_id = :hid AND status = 'active'
            ");
            $stmt->bindValue(':hours', $hours, PDO::PARAM_INT);
            $stmt->bindValue(':amount_rate', $amount);
            $stmt->bindValue(':amount_balance', $amount);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':hid', $hotelId, PDO::PARAM_INT);
            $stmt->execute();

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'Erreur lors de la prolongation.';
            if (!$e instanceof \RuntimeException) {
                error_log('[stay] extend failed: ' . $e->getMessage());
            }
            Session::flash('error', $msg);
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        Session::flash('success', "Séjour prolongé de {$hours} heure(s).");
        $this->redirect(Env::get('APP_URL') . '/stays');
    }
}
