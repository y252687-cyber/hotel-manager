<?php

namespace App\Core;

class Permission
{
    /** @var array<string,bool> */
    private static array $cache = [];

    /**
     * Matrice de repli par rôle, utilisée uniquement si le code de
     * permission n'existe pas encore dans la table `permissions`
     * (après exécution des migrations, la base fait foi).
     */
    private const FALLBACK = [
        // 2=Admin Hôtel, 3=Gestionnaire, 4=Réceptionniste, 5=Comptable
        'dashboard.view'     => [2, 3, 4, 5],
        'stays.view'         => [2, 3, 4],
        'stays.create'       => [2, 3, 4],
        'stays.checkout'     => [2, 3, 4],
        'stays.extend'       => [2, 3, 4],
        'stays.cancel'       => [2, 3, 4],
        'rooms.view'         => [2, 3, 4, 5],
        'rooms.create'       => [2, 3],
        'rooms.edit'         => [2, 3, 4],
        'rooms.delete'       => [2],
        'categories.view'    => [2, 3, 4, 5],
        'categories.manage'  => [2, 3],
        'clients.view'       => [2, 3, 4],
        'clients.create'     => [2, 3, 4],
        'clients.edit'       => [2, 3, 4],
        'clients.delete'     => [2, 3],
        'reservations.view'  => [2, 3, 4],
        'reservations.create'=> [2, 3, 4],
        'reservations.checkin'=> [2, 3, 4],
        'payments.view'      => [2, 3, 4, 5],
        'payments.create'    => [2, 3, 4],
        'expenses.view'      => [2, 3, 5],
        'expenses.create'    => [2, 3, 5],
        'reports.view'       => [2, 3, 5],
        'settings.manage'    => [2],
        'settings.edit'      => [2],
        'users.manage'       => [2],
        'subscriptions.manage' => [],
        'billing.view'       => [2],
    ];

    public static function can(string $permission): bool
    {
        if (!Auth::check()) return false;

        // Le Super Admin (role_id = 1) a TOUS les droits
        if (Auth::roleId() === 1) return true;

        $cacheKey = (Auth::id() ?? 0) . '|' . (Auth::roleId() ?? 0) . '|' . $permission;
        if (array_key_exists($cacheKey, self::$cache)) {
            return self::$cache[$cacheKey];
        }

        try {
            $pdo = Database::getInstance();

            $stmt = $pdo->prepare("SELECT id FROM permissions WHERE code = :code LIMIT 1");
            $stmt->execute([':code' => $permission]);
            $permId = $stmt->fetchColumn();

            if ($permId === false) {
                // Code absent en base : matrice de repli par rôle
                $allowed = in_array(Auth::roleId(), self::FALLBACK[$permission] ?? [], true);
                return self::$cache[$cacheKey] = $allowed;
            }

            // 1. Surcharge individuelle explicite (prioritaire si présente)
            $stmt = $pdo->prepare("SELECT granted FROM user_permissions WHERE user_id = :user AND permission_id = :pid LIMIT 1");
            $stmt->execute([':user' => Auth::id(), ':pid' => $permId]);
            $granted = $stmt->fetchColumn();
            if ($granted !== false) {
                return self::$cache[$cacheKey] = (bool) $granted;
            }

            // 2. Permissions du rôle
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM role_permissions WHERE role_id = :role AND permission_id = :pid");
            $stmt->execute([':role' => Auth::roleId(), ':pid' => $permId]);
            return self::$cache[$cacheKey] = (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable $e) {
            error_log('[permission] ' . $e->getMessage());
            // En cas d'indisponibilité de la table de droits, repli sur la matrice par rôle
            $allowed = in_array(Auth::roleId(), self::FALLBACK[$permission] ?? [], true);
            return self::$cache[$cacheKey] = $allowed;
        }
    }
}
