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

class AdminController extends Controller
{
    private function checkAdmin(): void
    {
        if (!Auth::check() || Auth::roleId() !== 1) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }
    }

    private function checkHotelAdmin(): void
    {
        // Autorise le Super Admin (1) ou l'Admin Hôtel (2)
        if (!Auth::check() || !in_array(Auth::roleId(), [1, 2])) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }
    }

    public function dashboard(Request $r): void
    {
        $this->checkAdmin();
        $pdo = Database::getInstance();
        
        $totalHotels = $pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
        $activeHotels = $pdo->query("SELECT COUNT(*) FROM hotels WHERE is_active = 1")->fetchColumn();
        $totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id > 1")->fetchColumn();
        $totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();

        $latestHotels = $pdo->query("SELECT * FROM hotels ORDER BY created_at DESC LIMIT 5")->fetchAll(\PDO::FETCH_ASSOC);

        View::renderWithLayout('admin/dashboard', 'admin', [
            'totalHotels' => $totalHotels,
            'activeHotels' => $activeHotels,
            'totalUsers' => $totalUsers,
            'totalRooms' => $totalRooms,
            'latestHotels' => $latestHotels
        ]);
    }

    // ========== HÔTELS ==========
    public function hotels(Request $r): void
    {
        $this->checkAdmin();
        $pdo = Database::getInstance();
        
        $search = trim((string) $r->get('search', ''));
        $status = $r->get('status', 'all');
        
        $sql = "SELECT h.*, (SELECT COUNT(*) FROM users u WHERE u.hotel_id = h.id) AS user_count FROM hotels h WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (h.name LIKE :search OR h.address LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        if ($status === 'active') {
            $sql .= " AND h.is_active = 1";
        } elseif ($status === 'inactive') {
            $sql .= " AND h.is_active = 0";
        }

        $sql .= " ORDER BY h.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $hotels = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $stats = [
            'total' => $pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn(),
            'active' => $pdo->query("SELECT COUNT(*) FROM hotels WHERE is_active = 1")->fetchColumn(),
            'inactive' => $pdo->query("SELECT COUNT(*) FROM hotels WHERE is_active = 0")->fetchColumn(),
        ];

        View::renderWithLayout('admin/hotels', 'admin', [
            'hotels' => $hotels,
            'stats' => $stats,
            'search' => $search,
            'status' => $status,
            'csrfField' => Csrf::field(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error')
        ]);
    }

    public function storeHotel(Request $r): void
    {
        $this->checkAdmin();
        Csrf::check();
        $pdo = Database::getInstance();

        $hotelName = trim($r->post('name'));
        $hotelEmail = trim($r->post('email'));

        $stmt = $pdo->prepare("INSERT INTO hotels (name, slug, address, phone, email, is_active) VALUES (:n, :s, :a, :p, :e, 1)");
        $stmt->execute([
            ':n' => $hotelName,
            ':s' => strtolower(str_replace(' ', '-', $hotelName)) . '-' . rand(100, 999),
            ':a' => $r->post('address'),
            ':p' => $r->post('phone'),
            ':e' => $hotelEmail
        ]);
        $hotelId = (int) $pdo->lastInsertId();

        // Identifiants Gestionnaire
        $initials = strtolower(substr(preg_replace('/[^a-zA-Z]/', '', $hotelName), 0, 3));
        $adminEmail = "admin@{$initials}.hm"; 
        $adminPassword = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%'), 0, 12);

        $stmt = $pdo->prepare("
            INSERT INTO users (hotel_id, role_id, first_name, last_name, email, password_hash, is_active, must_change_password) 
            VALUES (:h, 2, 'Gestionnaire', :hotel_name, :e, :p, 1, 1)
        ");
        $stmt->execute([
            ':h' => $hotelId,
            ':hotel_name' => $hotelName,
            ':e' => $adminEmail,
            ':p' => password_hash($adminPassword, PASSWORD_DEFAULT)
        ]);

        Session::set('new_hotel_credentials', [
            'hotel_name' => $hotelName,
            'email' => $adminEmail,
            'password' => $adminPassword
        ]);

        Session::flash('success', 'Hôtel créé. Les identifiants du gestionnaire sont disponibles ci-dessous.');
        $this->redirect(Env::get('APP_URL') . '/admin/hotels');
    }

    public function editHotel(Request $r, int $id): void
    {
        $this->checkAdmin();
        $pdo = Database::getInstance();
        
        $stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $hotel = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$hotel) {
            Session::flash('error', 'Hôtel introuvable.');
            $this->redirect(Env::get('APP_URL') . '/admin/hotels');
        }

        View::renderWithLayout('admin/hotels_edit', 'admin', [
            'hotel' => $hotel,
            'csrfField' => Csrf::field(),
        ]);
    }

    public function updateHotel(Request $r, int $id): void
    {
        $this->checkAdmin();
        Csrf::check();
        $pdo = Database::getInstance();

        $stmt = $pdo->prepare("UPDATE hotels SET name=:n, address=:a, phone=:p, email=:e WHERE id=:id");
        $stmt->execute([
            ':n' => $r->post('name'),
            ':a' => $r->post('address'),
            ':p' => $r->post('phone'),
            ':e' => $r->post('email'),
            ':id' => $id
        ]);

        Session::flash('success', 'Hôtel mis à jour.');
        $this->redirect(Env::get('APP_URL') . '/admin/hotels');
    }

    public function toggleHotel(Request $r, int $id): void
    {
        $this->checkAdmin();
        Csrf::check();
        $pdo = Database::getInstance();
        
        $stmt = $pdo->prepare("UPDATE hotels SET is_active = NOT is_active WHERE id = :id");
        $stmt->execute([':id' => $id]);
        
        Session::flash('success', 'Statut de l\'hôtel modifié.');
        $this->redirect(Env::get('APP_URL') . '/admin/hotels');
    }

       public function deleteHotel(Request $r, int $id): void
    {
        $this->checkAdmin();
        Csrf::check();
        $pdo = Database::getInstance();

        // 1. On vérifie s'il y a des utilisateurs (comme avant)
        $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE hotel_id = :id");
        $check->execute([':id' => $id]);
        if ((int) $check->fetchColumn() > 0) {
            Session::flash('error', 'Impossible de supprimer : des utilisateurs sont rattachés à cet hôtel. Supprimez-les d\'abord.');
            $this->redirect(Env::get('APP_URL') . '/admin/hotels');
        }

        // 2. On supprime tout ce qui est rattaché à l'hôtel (dans le bon ordre pour éviter les erreurs)
        try {
            $pdo->beginTransaction();

            // Supprimer les reçus (liés aux paiements)
            $pdo->prepare("DELETE FROM receipts WHERE hotel_id = :id")->execute([':id' => $id]);
            
            // Supprimer les paiements
            $pdo->prepare("DELETE FROM payments WHERE hotel_id = :id")->execute([':id' => $id]);
            
            // Supprimer les dépenses
            $pdo->prepare("DELETE FROM expenses WHERE hotel_id = :id")->execute([':id' => $id]);
            
            // Supprimer les séjours (stays)
            $pdo->prepare("DELETE FROM stays WHERE hotel_id = :id")->execute([':id' => $id]);
            
            // Supprimer les réservations
            $pdo->prepare("DELETE FROM reservations WHERE hotel_id = :id")->execute([':id' => $id]);
            
            // Supprimer les clients
            $pdo->prepare("DELETE FROM clients WHERE hotel_id = :id")->execute([':id' => $id]);
            
            // Supprimer les chambres
            $pdo->prepare("DELETE FROM rooms WHERE hotel_id = :id")->execute([':id' => $id]);
            
            // Supprimer les catégories de chambres
            $pdo->prepare("DELETE FROM room_categories WHERE hotel_id = :id")->execute([':id' => $id]);

            // 3. Enfin, supprimer l'hôtel
            $pdo->prepare("DELETE FROM hotels WHERE id = :id")->execute([':id' => $id]);

            $pdo->commit();
            Session::flash('success', 'Hôtel et toutes ses données ont été supprimés avec succès.');

        } catch (\Exception $e) {
            $pdo->rollBack();
            Session::flash('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }

        $this->redirect(Env::get('APP_URL') . '/admin/hotels');
    }

    // ========== UTILISATEURS ==========
    public function users(Request $r): void
    {
        $this->checkHotelAdmin();
        $pdo = Database::getInstance();
        
        $hotelId = Auth::hotelId();
        $isSuperAdmin = (Auth::roleId() === 1);

        $sql = "SELECT u.*, h.name AS hotel_name, r.name AS role_name 
                FROM users u 
                LEFT JOIN hotels h ON h.id = u.hotel_id 
                LEFT JOIN roles r ON r.id = u.role_id 
                WHERE u.role_id > 1";
        
        $params = [];
        if (!$isSuperAdmin) {
            $sql .= " AND u.hotel_id = :hid";
            $params[':hid'] = $hotelId;
        }
        
        $sql .= " ORDER BY u.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $users = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if ($isSuperAdmin) {
            $hotels = $pdo->query("SELECT * FROM hotels WHERE is_active = 1")->fetchAll(\PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = :hid");
            $stmt->execute([':hid' => $hotelId]);
            $hotels = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }
        
        $roles = $pdo->query("SELECT * FROM roles WHERE id > 1")->fetchAll(\PDO::FETCH_ASSOC);

        View::renderWithLayout('admin/users', $isSuperAdmin ? 'admin' : 'app', [
            'users' => $users,
            'hotels' => $hotels,
            'roles' => $roles,
            'isSuperAdmin' => $isSuperAdmin,
            'csrfField' => Csrf::field(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error')
        ]);
    }

    public function storeUser(Request $r): void
    {
        $this->checkHotelAdmin();
        Csrf::check();
        $pdo = Database::getInstance();

        $hotelId = (Auth::roleId() === 1) ? (int) $r->post('hotel_id') : Auth::hotelId();

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :e");
        $stmt->execute([':e' => $r->post('email')]);
        if ($stmt->fetch()) {
            Session::flash('error', 'Cet email est déjà utilisé.');
            $this->redirect(Env::get('APP_URL') . (Auth::roleId() === 1 ? '/admin/users' : '/admin/users'));
        }

        $stmt = $pdo->prepare("INSERT INTO users (hotel_id, role_id, first_name, last_name, email, password_hash, is_active) VALUES (:h, :r, :f, :l, :e, :p, 1)");
        $stmt->execute([
            ':h' => $hotelId,
            ':r' => $r->post('role_id'),
            ':f' => $r->post('first_name'),
            ':l' => $r->post('last_name'),
            ':e' => $r->post('email'),
            ':p' => password_hash($r->post('password'), PASSWORD_DEFAULT)
        ]);

        Session::flash('success', 'Utilisateur créé avec succès.');
        $this->redirect(Env::get('APP_URL') . '/admin/users');
    }

    public function editUser(Request $r, int $id): void
    {
        $this->checkHotelAdmin();
        $pdo = Database::getInstance();
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$user) {
            Session::flash('error', 'Utilisateur introuvable.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

        // Vérifier que le gestionnaire modifie bien un utilisateur de son hôtel
        if (Auth::roleId() === 2 && $user['hotel_id'] != Auth::hotelId()) {
            Session::flash('error', 'Accès refusé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

        $isSuperAdmin = (Auth::roleId() === 1);
        if ($isSuperAdmin) {
            $hotels = $pdo->query("SELECT * FROM hotels WHERE is_active = 1")->fetchAll(\PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM hotels WHERE id = :hid");
            $stmt->execute([':hid' => Auth::hotelId()]);
            $hotels = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }
        
        $roles = $pdo->query("SELECT * FROM roles WHERE id > 1")->fetchAll(\PDO::FETCH_ASSOC);

        View::renderWithLayout('admin/users_edit', $isSuperAdmin ? 'admin' : 'app', [
            'user' => $user,
            'hotels' => $hotels,
            'roles' => $roles,
            'isSuperAdmin' => $isSuperAdmin,
            'csrfField' => Csrf::field(),
        ]);
    }

    public function updateUser(Request $r, int $id): void
    {
        $this->checkHotelAdmin();
        Csrf::check();
        $pdo = Database::getInstance();

        // Vérifier les droits
        if (Auth::roleId() === 2) {
            $stmt = $pdo->prepare("SELECT hotel_id FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            if ($stmt->fetchColumn() != Auth::hotelId()) {
                Session::flash('error', 'Accès refusé.');
                $this->redirect(Env::get('APP_URL') . '/admin/users');
            }
        }

        $passwordSql = "";
        $params = [
            ':h' => (Auth::roleId() === 1) ? $r->post('hotel_id') : Auth::hotelId(),
            ':r' => $r->post('role_id'),
            ':f' => $r->post('first_name'),
            ':l' => $r->post('last_name'),
            ':e' => $r->post('email'),
            ':id' => $id
        ];

        if (!empty($r->post('password'))) {
            $passwordSql = ", password_hash = :p";
            $params[':p'] = password_hash($r->post('password'), PASSWORD_DEFAULT);
        }

        $stmt = $pdo->prepare("UPDATE users SET hotel_id = :h, role_id = :r, first_name = :f, last_name = :l, email = :e $passwordSql WHERE id = :id");
        $stmt->execute($params);

        Session::flash('success', 'Utilisateur mis à jour.');
        $this->redirect(Env::get('APP_URL') . '/admin/users');
    }

    public function deleteUser(Request $r, int $id): void
    {
        $this->checkHotelAdmin();
        Csrf::check();
        $pdo = Database::getInstance();

        if ($id === Auth::id()) {
            Session::flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

        if (Auth::roleId() === 2) {
            $stmt = $pdo->prepare("SELECT hotel_id FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            if ($stmt->fetchColumn() != Auth::hotelId()) {
                Session::flash('error', 'Accès refusé.');
                $this->redirect(Env::get('APP_URL') . '/admin/users');
            }
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);

        Session::flash('success', 'Utilisateur supprimé.');
        $this->redirect(Env::get('APP_URL') . '/admin/users');
    }
}