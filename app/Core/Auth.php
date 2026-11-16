<?php

namespace App\Core;

use App\Models\User;

class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);

        if (!$user || !$user['is_active']) {
            self::logAttempt($email, false);
            return false;
        }

        if (!password_verify($password, $user['password_hash'])) {
            self::logAttempt($email, false);
            return false;
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::updatePassword($user['id'], $password);
        }

        self::login($user);
        self::logAttempt($email, true);
        return true;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        Session::set('auth_user_id', $user['id']);
        Session::set('auth_hotel_id', $user['hotel_id']);
        Session::set('auth_role_id', $user['role_id']);
        Session::set('auth_user_name', $user['first_name'] . ' ' . $user['last_name']);
        User::updateLastLogin($user['id']);
        Session::set('_last_regeneration', time());
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function check(): bool
    {
        return Session::has('auth_user_id');
    }

    public static function id(): ?int
    {
        return Session::get('auth_user_id');
    }

    public static function hotelId(): ?int
    {
        return Session::get('auth_hotel_id');
    }

    public static function userName(): string
    {
        return Session::get('auth_user_name', 'Utilisateur');
    }

    // ==========================================
    // NOUVELLES MÉTHODES POUR LES RÔLES
    // ==========================================
    public static function roleId(): ?int
    {
        return Session::get('auth_role_id');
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

    // ==========================================
    // LOG DES TENTATIVES
    // ==========================================
    private static function logAttempt(string $email, bool $success): void
    {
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
    }
}