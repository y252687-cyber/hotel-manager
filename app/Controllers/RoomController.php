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
use App\Models\Room;
use App\Models\RoomCategory;
use App\Core\Subscription;

class RoomController extends Controller
{
    private const STATUSES = ['available', 'occupied', 'cleaning', 'maintenance'];

    public function index(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $hotelId = Auth::hotelId();
        View::renderWithLayout('rooms/index', 'app', [
            'action'     => 'list',
            'rooms'      => Room::all($hotelId),
            'stats'      => Room::stats($hotelId),
            'categories' => RoomCategory::all($hotelId),
            'statuses'   => self::STATUSES,
            'csrfField'  => '',
            'room'       => null,
            'error'      => Session::flash('error'),
            'success'    => Session::flash('success'),
        ]);
    }

    public function create(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        
        // 🔒 SÉCURITÉ : Seul le Gestionnaire (rooms.create) peut créer
        if (!\App\Core\Permission::can('rooms.create')) {
            Session::flash('error', 'Seul l\'administrateur de l\'hôtel peut ajouter de nouvelles chambres.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }

        View::renderWithLayout('rooms/index', 'app', [
            'action'     => 'create',
            'room'       => null,
            'rooms'      => [],
            'stats'      => [],
            'categories' => RoomCategory::all(Auth::hotelId()),
            'statuses'   => self::STATUSES,
            'csrfField'  => Csrf::field(),
            'error'      => Session::flash('error'),
            'success'    => null,
        ]);
    }

    public function edit(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        
        // 🔒 SÉCURITÉ : Seul le Gestionnaire peut modifier les prix (via le formulaire d'édition)
        // La réceptionniste n'a pas besoin d'accéder à ce formulaire, elle a les boutons rapides.
        if (!\App\Core\Permission::can('rooms.create')) {
            Session::flash('error', 'Accès refusé. Utilisez les boutons d\'état pour changer la disponibilité.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }

        $room = Room::find($id, Auth::hotelId());
        if (!$room) {
            Session::flash('error', 'Chambre introuvable.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }

        View::renderWithLayout('rooms/index', 'app', [
            'action'     => 'edit',
            'room'       => $room,
            'rooms'      => [],
            'stats'      => [],
            'categories' => RoomCategory::all(Auth::hotelId()),
            'statuses'   => self::STATUSES,
            'csrfField'  => Csrf::field(),
            'error'      => Session::flash('error'),
            'success'    => null,
        ]);
    }

    public function store(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        
        if (!\App\Core\Permission::can('rooms.create')) {
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }
        
        Csrf::check();

        $data = $this->validate($r);
        if (is_string($data)) {
            Session::flash('error', $data);
            $this->redirect(Env::get('APP_URL') . '/rooms/create');
        }

        $data['hotel_id'] = Auth::hotelId();

        $limitError = Subscription::roomLimitError((int) $data['hotel_id']);
        if ($limitError !== null) {
            Session::flash('error', $limitError);
            $this->redirect(Env::get('APP_URL') . '/rooms/create');
        }

        try {
            Room::create($data);
            Session::flash('success', 'Chambre créée avec succès.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                Session::flash('error', 'Le numéro de chambre "' . htmlspecialchars($data['number']) . '" existe déjà dans cet hôtel.');
            } else {
                Session::flash('error', 'Une erreur est survenue lors de la création de la chambre.');
            }
            $this->redirect(Env::get('APP_URL') . '/rooms/create');
        }
    }

    public function update(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        
        // 🔒 SÉCURITÉ : Seul le Gestionnaire peut mettre à jour les prix
        if (!\App\Core\Permission::can('rooms.create')) {
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }
        
        Csrf::check();

        $data = $this->validate($r);
        if (is_string($data)) {
            Session::flash('error', $data);
            $this->redirect(Env::get('APP_URL') . '/rooms/' . $id . '/edit');
        }

        try {
            Room::update($id, Auth::hotelId(), $data);
            Session::flash('success', 'Chambre mise à jour.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                Session::flash('error', 'Le numéro de chambre "' . htmlspecialchars($data['number']) . '" est déjà utilisé par une autre chambre de cet hôtel.');
            } else {
                Session::flash('error', 'Une erreur est survenue lors de la mise à jour.');
            }
            $this->redirect(Env::get('APP_URL') . '/rooms/' . $id . '/edit');
        }
    }

    public function destroy(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        
        if (!\App\Core\Permission::can('rooms.delete')) {
            Session::flash('error', 'Seul l\'administrateur peut supprimer une chambre.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }
        
        Csrf::check();

        if (Room::delete($id, Auth::hotelId())) {
            Session::flash('success', 'Chambre supprimée.');
        } else {
            Session::flash('error', 'Impossible : un séjour est en cours dans cette chambre.');
        }
        $this->redirect(Env::get('APP_URL') . '/rooms');
    }

    public function updateStatus(Request $r, int $id): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        
        // 🔒 SÉCURITÉ : La réceptionniste ET le gestionnaire peuvent changer le statut.
        // On vérifie juste qu'ils ont le droit de modifier la chambre (rooms.edit ou rooms.create)
        if (!\App\Core\Permission::can('rooms.edit') && !\App\Core\Permission::can('rooms.create')) {
            Session::flash('error', 'Accès refusé.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }
        
        Csrf::check();

        $newStatus = $r->post('status');
        $allowed = ['available', 'occupied', 'cleaning', 'maintenance'];

        if (!in_array($newStatus, $allowed, true)) {
            Session::flash('error', 'Statut invalide.');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }

        // Le statut "occupied" est dérivé des séjours : jamais manuel.
        if ($newStatus === 'occupied') {
            Session::flash('error', 'Le statut occupé est automatique (premier encaissement).');
            $this->redirect(Env::get('APP_URL') . '/rooms');
        }

        $hotelId = (int) Auth::hotelId();
        $pdo = Database::getInstance();

        $stmt = $pdo->prepare("SELECT id, status FROM stays WHERE room_id = :rid AND hotel_id = :hid AND status IN ('pending','active','') ORDER BY id DESC");
        $stmt->execute([':rid' => $id, ':hid' => $hotelId]);
        $openStays = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if ($openStays) {
            if ($newStatus !== 'cleaning') {
                Session::flash('error', 'Statut impossible : un séjour est en cours/en attente dans cette chambre.');
                $this->redirect(Env::get('APP_URL') . '/rooms');
            }
            // Passage en nettoyage = clôture : uniquement si soldé et actif.
            foreach ($openStays as $os) {
                if (in_array($os['status'], ['pending', ''], true)) {
                    Session::flash('error', 'Séjour en attente de paiement : encaissez-le ou annulez-le d\'abord.');
                    $this->redirect(Env::get('APP_URL') . '/rooms');
                }
            }
            $error = \App\Models\Stay::checkout((int) $openStays[0]['id'], $hotelId);
            if ($error !== null) {
                Session::flash('error', $error);
                $this->redirect(Env::get('APP_URL') . '/rooms');
            }
        }

        $stmt = $pdo->prepare("UPDATE rooms SET status = :st WHERE id = :id AND hotel_id = :hid");
        $stmt->execute([':st' => $newStatus, ':id' => $id, ':hid' => $hotelId]);

        Session::flash('success', 'Statut de la chambre mis à jour.');
        $this->redirect(Env::get('APP_URL') . '/rooms');
    }

    private function validate(Request $r)
    {
        $categoryId = (int) $r->post('category_id', 0);
        $number     = trim((string) $r->post('number', ''));
        $floor      = $r->post('floor', null);
        $status     = (string) $r->post('status', 'available');
        $priceHour  = (float) $r->post('price_per_hour', 0);
        $priceNight = (float) $r->post('price_per_night', 0);
        $notes      = trim((string) $r->post('notes', ''));

        if ($categoryId <= 0) return 'Catégorie obligatoire.';
        if (empty($number)) return 'Numéro obligatoire.';
        if (!in_array($status, self::STATUSES, true)) return 'Statut invalide.';
        if ($priceNight <= 0) return 'Le tarif de nuitée/journée doit être supérieur à 0.';
        if ($priceHour < 0) return 'Le tarif horaire ne peut pas être négatif.';
        if (strlen($number) > 20) return 'Numéro de chambre trop long.';
        if ($floor !== null && $floor !== '' && ((int) $floor < 0 || (int) $floor > 50)) return 'Étage invalide.';
        if (RoomCategory::find($categoryId, (int) Auth::hotelId()) === null) return 'Catégorie introuvable dans cet hôtel.';

        return [
            'category_id'     => $categoryId,
            'number'          => $number,
            'floor'           => $floor !== null && $floor !== '' ? (int) $floor : null,
            'status'          => $status,
            'price_per_hour'  => $priceHour,
            'price_per_night' => $priceNight,
            'notes'           => $notes ?: null,
        ];
    }
}