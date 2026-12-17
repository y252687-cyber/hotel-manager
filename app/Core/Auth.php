<?php

namespace App\Core;

use App\Models\User;

class Auth
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const ATTEMPT_WINDOW_MINUTES = 15;
    private const IDLE_TIMEOUT_SECONDS = 1800;
    private const REGEN_SECONDS = 900;

    public static function attempt(string $email, string $password): bool
    {
        $email = trim($email);

        if (self::tooManyAttempts($email)) {
            return false;
        }

        $user = User::findByEmail($email);

        if (!$user || !(int) $user['is_active']) {
            self::logAttempt($email, false);
            return false;
        }

        // Un hôtel suspendu/désactivé ou sans abonnement valide ne peut plus se connecter
        if ((int) ($user['role_id'] ?? 0) !== 1
            && (!self::hotelIsActive($user['hotel_id'] ?? null)
                || !Subscription::allowsHotel((int) $user['hotel_id']))) {
            self::logAttempt($email, false);
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            self::logAttempt($email, false);
            return false;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::updatePassword((int) $user['id'], $password, (bool) ($user['must_change_password'] ?? false));
        }

        self::login($user);
        self::logAttempt($email, true);
        return true;
    }

    private static function hotelIsActive($hotelId): bool
    {
        if ($hotelId === null || $hotelId === '') {
            return false;
        }
        $stmt = Database::getInstance()->prepare("SELECT is_active FROM hotels WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => (int) $hotelId]);
        $v = $stmt->fetchColumn();
        return $v !== false && (int) $v === 1;
    }

    private static function tooManyAttempts(string $email): bool
    {
        try {
            $stmt = Database::getInstance()->prepare(
                "SELECT COUNT(*) FROM login_attempts
                 WHERE email = :e AND success = 0
                   AND attempted_at >= (NOW() - INTERVAL :mins MINUTE)"
            );
            $stmt->bindValue(':e', $email);
            $stmt->bindValue(':mins', self::ATTEMPT_WINDOW_MINUTES, \PDO::PARAM_INT);
            $stmt->execute();
            return (int) $stmt->fetchColumn() >= self::MAX_FAILED_ATTEMPTS;
        } catch (\Throwable $e) {
            error_log('[auth] Rate-limit check failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        Csrf::rotate();
        Session::set('auth_user_id', $user['id']);
        Session::set('auth_hotel_id', $user['hotel_id']);
        Session::set('auth_role_id', $user['role_id']);
        Session::set('auth_user_name', $user['first_name'] . ' ' . $user['last_name']);
        Session::set('auth_must_change_password', (int) ($user['must_change_password'] ?? 0));
        User::updateLastLogin((int) $user['id']);
        $now = time();
        Session::set('_last_regeneration', $now);
        Session::set('_last_activity', $now);
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    /**
     * Revérifie en base que le compte est toujours actif, que son hôtel
     * est toujours actif et que rôle/hôtel n'ont pas changé.
     * Applique aussi l'expiration d'inactivité et la régénération périodique.
     */
    public static function revalidate(): bool
    {
        if (!self::check()) {
            return false;
        }

        $now = time();
        $lastActivity = (int) Session::get('_last_activity', $now);
        if ($now - $lastActivity > self::IDLE_TIMEOUT_SECONDS) {
            self::logout();
            return false;
        }
        Session::set('_last_activity', $now);

        $lastRegen = (int) Session::get('_last_regeneration', $now);
        if ($now - $lastRegen > self::REGEN_SECONDS) {
            session_regenerate_id(true);
            Session::set('_last_regeneration', $now);
        }

        $user = User::findById((int) self::id());
        if (!$user || !(int) $user['is_active']) {
            self::logout();
            return false;
        }
        if ((int) ($user['role_id'] ?? 0) !== 1
            && (!self::hotelIsActive($user['hotel_id'] ?? null)
                || !Subscription::allowsHotel((int) $user['hotel_id']))) {
            self::logout();
            return false;
        }

        Session::set('auth_hotel_id', $user['hotel_id']);
        Session::set('auth_role_id', $user['role_id']);
        Session::set('auth_user_name', $user['first_name'] . ' ' . $user['last_name']);
        Session::set('auth_must_change_password', (int) ($user['must_change_password'] ?? 0));
        return true;
    }

    public static function mustChangePassword(): bool
    {
        return (int) Session::get('auth_must_change_password', 0) === 1;
    }

    public static function changePassword(int $userId, string $current, string $new): bool
    {
        $user = User::findById($userId);
        if (!$user || !password_verify($current, $user['password_hash'])) {
            return false;
        }
        User::updatePassword($userId, $new, false);
        Session::set('auth_must_change_password', 0);
        Csrf::rotate();
        return true;
    }

    public static function check(): bool
    {
        return Session::has('auth_user_id');
    }

    public static function id(): ?int
    {
        $v = Session::get('auth_user_id');
        return $v === null ? null : (int) $v;
    }

    public static function hotelId(): ?int
    {
        $v = Session::get('auth_hotel_id');
        return ($v === null || $v === '') ? null : (int) $v;
    }

    public static function userName(): string
    {
        return (string) Session::get('auth_user_name', 'Utilisateur');
    }

    public static function roleId(): ?int
    {
        $v = Session::get('auth_role_id');
        return $v === null ? null : (int) $v;
    }

    public static function roleName(): string
    {
        $roles = [
            1 => 'Super Admin',
            2 => 'Admin Hôtel',
            3 => 'Gestionnaire',
            4 => 'Réceptionniste',
            5 => 'Comptable',
        ];
        $roleId = self::roleId();
        return $roles[$roleId] ?? 'Inconnu';
    }

    private static function logAttempt(string $email, bool $success): void
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare("
                INSERT INTO login_attempts (email, ip_address, user_agent, success)
                VALUES (:email, :ip, :ua, :success)
            ");
            $stmt->execute([
                ':email'   => $email,
                ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                ':ua'      => $_SERVER['HTTP_USER_AGENT'] ?? '',
                ':success' => $success ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            error_log('[auth] Failed to log login attempt: ' . $e->getMessage());
        }
    }
}
