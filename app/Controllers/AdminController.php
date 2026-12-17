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

    /** Rôles attribuables selon l'acteur : jamais le Super Admin (1). */
    private function allowedRoleIds(): array
    {
        return Auth::roleId() === 1 ? [2, 3, 4, 5] : [3, 4, 5];
    }

    private function emailTaken(string $email, ?int $excludeId = null): bool
    {
        $stmt = Database::getInstance()->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(:e)" . ($excludeId ? " AND id != :x" : "") . " LIMIT 1");
        $params = [':e' => trim($email)];
        if ($excludeId) $params[':x'] = $excludeId;
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    private function hotelExistsActive(int $hotelId): bool
    {
        $stmt = Database::getInstance()->prepare("SELECT is_active FROM hotels WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $hotelId]);
        $v = $stmt->fetchColumn();
        return $v !== false && (int) $v === 1;
    }

    private function countActiveHotelAdmins(int $hotelId): int
    {
        $stmt = Database::getInstance()->prepare("SELECT COUNT(*) FROM users WHERE hotel_id = :h AND role_id = 2 AND is_active = 1");
        $stmt->execute([':h' => $hotelId]);
        return (int) $stmt->fetchColumn();
    }

    private function slugify(string $name): string
    {
        $s = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        if ($s === false) $s = $name;
        $s = strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
        $s = trim($s, '-');
        return $s !== '' ? substr($s, 0, 120) : 'hotel';
    }

    private function generateTemporaryPassword(): string
    {
        $lower = 'abcdefghijkmnpqrstuvwxyz';
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $symbols = '!@#$%&*+';
        $all = $lower . $upper . $digits . $symbols;
        $pick = static fn(string $set): string => $set[random_int(0, strlen($set) - 1)];
        $chars = [$pick($lower), $pick($upper), $pick($digits), $pick($symbols)];
        for ($i = 4; $i < 16; $i++) {
            $chars[] = $pick($all);
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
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

        $saasMrr = (float) $pdo->query("
            SELECT COALESCE(SUM(CASE WHEN s.billing_interval = 'yearly' THEN p.price_yearly / 12 ELSE p.price_monthly END), 0)
            FROM subscriptions s JOIN plans p ON p.id = s.plan_id
            WHERE s.status = 'active' AND (s.current_period_end IS NULL OR s.current_period_end > NOW())
        ")->fetchColumn();
        $saasTrials = (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'trial' AND (trial_ends_at IS NULL OR trial_ends_at > NOW())")->fetchColumn();
        $saasPastDue = (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'past_due'")->fetchColumn();
        $saasExpiring = (int) $pdo->query("
            SELECT COUNT(*) FROM subscriptions
            WHERE (status = 'trial' AND trial_ends_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY))
               OR (status = 'active' AND current_period_end BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY))
        ")->fetchColumn();

        View::renderWithLayout('admin/dashboard', 'admin', [
            'totalHotels' => $totalHotels,
            'activeHotels' => $activeHotels,
            'totalUsers' => $totalUsers,
            'totalRooms' => $totalRooms,
            'latestHotels' => $latestHotels,
            'saasMrr' => $saasMrr,
            'saasTrials' => $saasTrials,
            'saasPastDue' => $saasPastDue,
            'saasExpiring' => $saasExpiring,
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

        $hotelName = trim((string) $r->post('name', ''));
        $hotelEmail = trim((string) $r->post('email', ''));
        $address = trim((string) $r->post('address', ''));
        $phone = trim((string) $r->post('phone', ''));

        if ($hotelName === '' || strlen($hotelName) > 150 || strlen($address) > 255 || strlen($phone) > 30
            || strlen($hotelEmail) > 150 || filter_var($hotelEmail, FILTER_VALIDATE_EMAIL) === false) {
            Session::flash('error', 'Informations de l\'hôtel invalides.');
            $this->redirect(Env::get('APP_URL') . '/admin/hotels');
        }

        try {
            $pdo->beginTransaction();

            // Slug unique garanti (contrôle + suffixe aléatoire cryptographique)
            $slugBase = $this->slugify($hotelName);
            $slug = null;
            for ($i = 0; $i < 5; $i++) {
                $candidate = $slugBase . '-' . bin2hex(random_bytes(3));
                $chk = $pdo->prepare("SELECT id FROM hotels WHERE slug = :s LIMIT 1");
                $chk->execute([':s' => $candidate]);
                if ($chk->fetchColumn() === false) { $slug = $candidate; break; }
            }
            if ($slug === null) {
                throw new \RuntimeException('Impossible de générer un identifiant unique pour cet hôtel.');
            }

            $stmt = $pdo->prepare("INSERT INTO hotels (name, slug, address, phone, email, is_active) VALUES (:n, :s, :a, :p, :e, 1)");
            $stmt->execute([
                ':n' => $hotelName,
                ':s' => $slug,
                ':a' => $address !== '' ? $address : null,
                ':p' => $phone !== '' ? $phone : null,
                ':e' => $hotelEmail,
            ]);
            $hotelId = (int) $pdo->lastInsertId();

            // Identifiants du premier admin : email de contact s'il est libre,
            // sinon adresse unique liée à l'id de l'hôtel (aucune collision possible).
            $adminEmail = !$this->emailTaken($hotelEmail) ? $hotelEmail : "admin-{$hotelId}@hotel-manager.app";
            $adminPassword = $this->generateTemporaryPassword();

            $stmt = $pdo->prepare("
                INSERT INTO users (hotel_id, role_id, first_name, last_name, email, password_hash, is_active, must_change_password)
                VALUES (:h, 2, 'Admin', :hotel_name, :e, :p, 1, 1)
            ");
            $stmt->execute([
                ':h' => $hotelId,
                ':hotel_name' => substr($hotelName, 0, 100),
                ':e' => $adminEmail,
                ':p' => password_hash($adminPassword, PASSWORD_DEFAULT),
            ]);

            // Abonnement d'essai gratuit de 14 jours (forfait Pro)
            $stmt = $pdo->prepare("SELECT id FROM plans WHERE is_active = 1 ORDER BY CASE WHEN code = 'pro' THEN 0 ELSE 1 END, sort_order, id LIMIT 1");
            $stmt->execute();
            $trialPlanId = $stmt->fetchColumn();
            if ($trialPlanId === false) {
                throw new \RuntimeException('Aucun forfait actif configuré pour la période d\'essai.');
            }
            $trialEndsAt = date('Y-m-d H:i:s', strtotime('+14 days'));
            $stmt = $pdo->prepare("
                INSERT INTO subscriptions (hotel_id, plan_id, status, billing_interval, started_at, current_period_start, trial_ends_at, created_by)
                VALUES (:h, :p, 'trial', 'monthly', NOW(), NOW(), :trial_end, :creator)
            ");
            $stmt->execute([
                ':h' => $hotelId,
                ':p' => (int) $trialPlanId,
                ':trial_end' => $trialEndsAt,
                ':creator' => Auth::id(),
            ]);

            $pdo->commit();

            Session::set('new_hotel_credentials', [
                'hotel_name' => $hotelName,
                'email' => $adminEmail,
                'password' => $adminPassword,
            ]);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[admin] storeHotel failed: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de la création de l\'hôtel. Vérifiez que l\'email n\'est pas déjà utilisé.');
            $this->redirect(Env::get('APP_URL') . '/admin/hotels');
        }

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
        
        $roles = $pdo->query(Auth::roleId() === 1
            ? "SELECT * FROM roles WHERE id BETWEEN 2 AND 5 ORDER BY id"
            : "SELECT * FROM roles WHERE id BETWEEN 3 AND 5 ORDER BY id")->fetchAll(\PDO::FETCH_ASSOC);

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

        $hotelId = (Auth::roleId() === 1) ? (int) $r->post('hotel_id') : (int) Auth::hotelId();
        $roleId = (int) $r->post('role_id');
        $firstName = trim((string) $r->post('first_name', ''));
        $lastName = trim((string) $r->post('last_name', ''));
        $email = trim((string) $r->post('email', ''));
        $password = (string) $r->post('password', '');

        if (!in_array($roleId, $this->allowedRoleIds(), true)) {
            Session::flash('error', 'Rôle invalide pour votre niveau d\'accès.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if ($firstName === '' || strlen($firstName) > 100 || $lastName === '' || strlen($lastName) > 100
            || strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Session::flash('error', 'Informations utilisateur invalides.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if (!AuthController::passwordPolicyOk($password)) {
            Session::flash('error', 'Mot de passe trop faible : 10 caractères minimum, avec au moins une lettre et un chiffre.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if (!$this->hotelExistsActive($hotelId)) {
            Session::flash('error', 'Hôtel introuvable ou inactif.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if ($this->emailTaken($email)) {
            Session::flash('error', 'Cet email est déjà utilisé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        $limitError = \App\Core\Subscription::userLimitError($hotelId);
        if ($limitError !== null) {
            Session::flash('error', $limitError);
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO users (hotel_id, role_id, first_name, last_name, email, password_hash, is_active, must_change_password) VALUES (:h, :r, :f, :l, :e, :p, 1, 1)");
            $stmt->execute([
                ':h' => $hotelId,
                ':r' => $roleId,
                ':f' => $firstName,
                ':l' => $lastName,
                ':e' => strtolower($email),
                ':p' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (\PDOException $e) {
            error_log('[admin] storeUser failed: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de la création : cet email est peut-être déjà utilisé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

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

        if ((int) $user['role_id'] === 1) {
            Session::flash('error', 'Accès refusé : compte Super Admin protégé.');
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
        
        $roles = $pdo->query(Auth::roleId() === 1
            ? "SELECT * FROM roles WHERE id BETWEEN 2 AND 5 ORDER BY id"
            : "SELECT * FROM roles WHERE id BETWEEN 3 AND 5 ORDER BY id")->fetchAll(\PDO::FETCH_ASSOC);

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

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $target = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$target || (int) $target['role_id'] === 1) {
            Session::flash('error', 'Accès refusé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if (Auth::roleId() === 2 && (int) $target['hotel_id'] !== (int) Auth::hotelId()) {
            Session::flash('error', 'Accès refusé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

        $newHotelId = (Auth::roleId() === 1) ? (int) $r->post('hotel_id') : (int) Auth::hotelId();
        $newRoleId = (int) $r->post('role_id');
        $firstName = trim((string) $r->post('first_name', ''));
        $lastName = trim((string) $r->post('last_name', ''));
        $email = trim((string) $r->post('email', ''));
        $isActive = ((int) $r->post('is_active', $target['is_active'])) === 1 ? 1 : 0;

        if (!in_array($newRoleId, $this->allowedRoleIds(), true)) {
            Session::flash('error', 'Rôle invalide pour votre niveau d\'accès.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if ($id === (int) Auth::id() && ((int) $target['role_id'] !== $newRoleId || (int) $target['hotel_id'] !== $newHotelId || $isActive === 0)) {
            Session::flash('error', 'Vous ne pouvez pas modifier votre propre rôle, votre hôtel ou désactiver votre compte.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if ($firstName === '' || strlen($firstName) > 100 || $lastName === '' || strlen($lastName) > 100
            || strlen($email) > 150 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Session::flash('error', 'Informations utilisateur invalides.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if (!$this->hotelExistsActive($newHotelId)) {
            Session::flash('error', 'Hôtel introuvable ou inactif.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if ($this->emailTaken($email, $id)) {
            Session::flash('error', 'Cet email est déjà utilisé par un autre compte.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        // Ne jamais laisser un hôtel sans admin actif
        if ((int) $target['role_id'] === 2 && $newRoleId !== 2 && $this->countActiveHotelAdmins((int) $target['hotel_id']) <= 1) {
            Session::flash('error', 'Impossible : dernier administrateur actif de cet hôtel.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

        $passwordSql = "";
        $params = [
            ':h' => $newHotelId,
            ':r' => $newRoleId,
            ':f' => $firstName,
            ':l' => $lastName,
            ':e' => strtolower($email),
            ':active' => $isActive,
            ':id' => $id,
        ];

        $newPassword = (string) $r->post('password', '');
        if ($newPassword !== '') {
            if (!AuthController::passwordPolicyOk($newPassword)) {
                Session::flash('error', 'Mot de passe trop faible : 10 caractères minimum, avec au moins une lettre et un chiffre.');
                $this->redirect(Env::get('APP_URL') . '/admin/users/' . $id . '/edit');
            }
            $isSelf = $id === (int) Auth::id();
            $passwordSql = ", password_hash = :p, must_change_password = :force";
            $params[':p'] = password_hash($newPassword, PASSWORD_DEFAULT);
            $params[':force'] = $isSelf ? 0 : 1;
        }

        try {
            $stmt = $pdo->prepare("UPDATE users SET hotel_id = :h, role_id = :r, first_name = :f, last_name = :l, email = :e, is_active = :active $passwordSql WHERE id = :id");
            $stmt->execute($params);
        } catch (\PDOException $e) {
            error_log('[admin] updateUser failed: ' . $e->getMessage());
            Session::flash('error', 'Erreur lors de la mise à jour : cet email est peut-être déjà utilisé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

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

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $target = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$target || (int) $target['role_id'] === 1) {
            Session::flash('error', 'Accès refusé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if (Auth::roleId() === 2 && (int) $target['hotel_id'] !== (int) Auth::hotelId()) {
            Session::flash('error', 'Accès refusé.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }
        if ((int) $target['role_id'] === 2 && $this->countActiveHotelAdmins((int) $target['hotel_id']) <= 1) {
            Session::flash('error', 'Impossible : dernier administrateur actif de cet hôtel.');
            $this->redirect(Env::get('APP_URL') . '/admin/users');
        }

        // Historique comptable : la suppression dure est refusée, la désactivation s'impose.
        $refs = [
            "SELECT COUNT(*) FROM payments WHERE received_by = :id",
            "SELECT COUNT(*) FROM receipts WHERE issued_by = :id",
            "SELECT COUNT(*) FROM expenses WHERE recorded_by = :id",
            "SELECT COUNT(*) FROM stays WHERE created_by = :id",
            "SELECT COUNT(*) FROM reservations WHERE created_by = :id",
        ];
        foreach ($refs as $sql) {
            $chk = $pdo->prepare($sql);
            $chk->execute([':id' => $id]);
            if ((int) $chk->fetchColumn() > 0) {
                Session::flash('error', 'Cet utilisateur a un historique : désactivez son compte plutôt que le supprimer.');
                $this->redirect(Env::get('APP_URL') . '/admin/users');
            }
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);

        Session::flash('success', 'Utilisateur supprimé.');
        $this->redirect(Env::get('APP_URL') . '/admin/users');
    }
}