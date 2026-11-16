<?php

namespace App\Core;

class Permission
{
    public static function can(string $permission): bool
    {
        if (!Auth::check()) return false;

        // Le Super Admin (role_id = 1) a TOUS les droits
        if (Auth::roleId() === 1) return true;

        $pdo = Database::getInstance();
        
        // 1. Vérifier les permissions du rôle
        $stmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM role_permissions rp 
            JOIN permissions p ON p.id = rp.permission_id 
            WHERE rp.role_id = :role AND p.code = :code
        ");
        $stmt->execute([':role' => Auth::roleId(), ':code' => $permission]);
        
        if ((int) $stmt->fetchColumn() > 0) return true;

        // 2. Vérifier les surcharges individuelles (si l'admin a donné un droit spécial)
        $stmt = $pdo->prepare("
            SELECT granted 
            FROM user_permissions up 
            JOIN permissions p ON p.id = up.permission_id 
            WHERE up.user_id = :user AND p.code = :code
        ");
        $stmt->execute([':user' => Auth::id(), ':code' => $permission]);
        $granted = $stmt->fetchColumn();

        if ($granted !== false) return (bool) $granted;

        return false;
    }
}