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
use PDO;

class ReservationController extends Controller
{
    private function checkAccess(): void
    {
        if (!Auth::check()) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }
        if (!\App\Core\Permission::can('reservations.view')) {
            Session::flash('error', 'Accès refusé : vous n\'avez pas le droit de gérer les réservations.');
            $this->redirect(Env::get('APP_URL') . '/dashboard');
        }
    }

    public function index(Request $r): void
    {
        $this->checkAccess();

        $pdo = Database::getInstance();
        $hotelId = (int) Auth::hotelId();

        $stmt = $pdo->prepare("SELECT * FROM clients WHERE hotel_id = :hid AND is_anonymous = 0");
        $stmt->execute([':hid' => $hotelId]);
        $clients = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Toutes les chambres sauf maintenance : la disponibilité se juge
        // sur la période demandée, pas sur le statut actuel.
        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE hotel_id = :hid AND status != 'maintenance' ORDER BY number");
        $stmt->execute([':hid' => $hotelId]);
        $rooms = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        View::renderWithLayout('reservations/index', 'app', [
            'reservations' => Reservation::all($hotelId),
            'clients' => $clients,
            'rooms' => $rooms,
            'csrfField' => Csrf::field(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function store(Request $r): void
    {
        $this->checkAccess();
        Csrf::check();

        $hotelId = (int) Auth::hotelId();
        $clientId = (int) $r->post('client_id');
        $roomId = (int) $r->post('room_id');
        $in = trim((string) $r->post('check_in', ''));
        $out = trim((string) $r->post('check_out', ''));

        $inDate = \DateTimeImmutable::createFromFormat('Y-m-d', $in);
        $outDate = \DateTimeImmutable::createFromFormat('Y-m-d', $out);
        if (!$inDate || !$outDate || $outDate <= $inDate) {
            Session::flash('error', 'Dates invalides : le départ doit être après l\'arrivée.');
            $this->redirect(Env::get('APP_URL') . '/reservations');
        }
        if ($outDate->diff($inDate)->days > 365) {
            Session::flash('error', 'Réservation trop longue (365 jours maximum).');
            $this->redirect(Env::get('APP_URL') . '/reservations');
        }

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id FROM clients WHERE id = :id AND hotel_id = :hid AND is_anonymous = 0 LIMIT 1 FOR UPDATE");
            $stmt->execute([':id' => $clientId, ':hid' => $hotelId]);
            if ($stmt->fetch(PDO::FETCH_ASSOC) === false) {
                throw new \RuntimeException('Client introuvable dans cet hôtel.');
            }

            $stmt = $pdo->prepare("SELECT id, status FROM rooms WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':id' => $roomId, ':hid' => $hotelId]);
            $room = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$room || $room['status'] === 'maintenance') {
                throw new \RuntimeException('Chambre introuvable ou en maintenance.');
            }

            if (self::hasOverlap($pdo, $hotelId, $roomId, $in, $out)) {
                throw new \RuntimeException('Cette chambre n\'est pas libre sur ces dates.');
            }

            Reservation::create([
                'hotel_id' => $hotelId,
                'client_id' => $clientId,
                'room_id' => $roomId,
                'check_in_planned' => $in,
                'check_out_planned' => $out,
                'created_by' => Auth::id(),
            ]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'Erreur lors de l\'enregistrement de la réservation.';
            if (!$e instanceof \RuntimeException) {
                error_log('[reservation] store failed: ' . $e->getMessage());
            }
            Session::flash('error', $msg);
            $this->redirect(Env::get('APP_URL') . '/reservations');
        }

        Session::flash('success', 'Réservation enregistrée.');
        $this->redirect(Env::get('APP_URL') . '/reservations');
    }

    public function checkin(Request $r, int $id): void
    {
        $this->checkAccess();
        Csrf::check();

        $hotelId = (int) Auth::hotelId();
        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$res) {
                throw new \RuntimeException('Réservation introuvable.');
            }
            if ($res['status'] !== 'confirmed') {
                throw new \RuntimeException('Cette réservation ne peut plus être enregistrée (statut : ' . $res['status'] . ').');
            }

            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = :rid AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':rid' => $res['room_id'], ':hid' => $hotelId]);
            $room = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$room || $room['status'] !== 'available') {
                throw new \RuntimeException('Chambre plus disponible pour l\'arrivée.');
            }
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE room_id = :rid AND hotel_id = :hid AND status IN ('pending','active','')");
            $stmt->execute([':rid' => $res['room_id'], ':hid' => $hotelId]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new \RuntimeException('Cette chambre a déjà un séjour en cours ou en attente.');
            }

            $nights = max(1, (new \DateTimeImmutable($res['check_in_planned']))
                ->diff(new \DateTimeImmutable($res['check_out_planned']))->days);
            $rate = $nights * (float) $room['price_per_night'];
            if ($rate <= 0) {
                throw new \RuntimeException('Tarif nuitée non configuré pour cette chambre.');
            }

            $plannedOut = $res['check_out_planned'] . ' 12:00:00';
            if (strtotime($plannedOut) <= time()) {
                $plannedOut = date('Y-m-d H:i:s', strtotime("+{$nights} days"));
            }

            Stay::create([
                'hotel_id' => $hotelId,
                'client_id' => $res['client_id'],
                'room_id' => $res['room_id'],
                'type' => 'night',
                'is_anonymous' => 0,
                'planned_check_out' => $plannedOut,
                'agreed_rate' => $rate,
                'created_by' => Auth::id(),
            ]);

            $stmt = $pdo->prepare("UPDATE reservations SET status = 'checked_in' WHERE id = :id AND hotel_id = :hid");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'Erreur lors du check-in.';
            if (!$e instanceof \RuntimeException) {
                error_log('[reservation] checkin failed: ' . $e->getMessage());
            }
            Session::flash('error', $msg);
            $this->redirect(Env::get('APP_URL') . '/reservations');
        }

        Session::flash('success', 'Check-in effectué. Encaissez le séjour pour le démarrer.');
        $this->redirect(Env::get('APP_URL') . '/stays');
    }

    public function cancel(Request $r, int $id): void
    {
        $this->checkAccess();
        Csrf::check();

        $stmt = Database::getInstance()->prepare(
            "UPDATE reservations SET status = 'cancelled'
             WHERE id = :id AND hotel_id = :hid AND status IN ('pending','confirmed')"
        );
        $stmt->execute([':id' => $id, ':hid' => (int) Auth::hotelId()]);

        if ($stmt->rowCount() > 0) {
            Session::flash('success', 'Réservation annulée.');
        } else {
            Session::flash('error', 'Cette réservation ne peut plus être annulée.');
        }
        $this->redirect(Env::get('APP_URL') . '/reservations');
    }

    private static function hasOverlap(\PDO $pdo, int $hotelId, int $roomId, string $in, string $out): bool
    {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM reservations
            WHERE hotel_id = :hid AND room_id = :rid
              AND status IN ('pending','confirmed')
              AND check_in_planned < :out AND check_out_planned > :in
        ");
        $stmt->execute([':hid' => $hotelId, ':rid' => $roomId, ':in' => $in, ':out' => $out]);
        if ((int) $stmt->fetchColumn() > 0) {
            return true;
        }

        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM stays
            WHERE hotel_id = :hid AND room_id = :rid
              AND status IN ('pending','active','')
              AND DATE(check_in_at) < :out AND planned_check_out > :inDateTime
        ");
        $stmt->execute([
            ':hid' => $hotelId,
            ':rid' => $roomId,
            ':in' => $in,
            ':out' => $out,
            ':inDateTime' => $in . ' 00:00:00',
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
