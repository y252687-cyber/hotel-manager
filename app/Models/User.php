<?php
namespace App\Models;
use App\Core\Database;
use PDO;
class User {
    public static function findByEmail(string $email): ?array {
        $s = Database::getInstance()->prepare("SELECT * FROM users WHERE email = :e LIMIT 1");
        $s->execute([':e' => $email]);
        $u = $s->fetch(PDO::FETCH_ASSOC);
        return $u ?: null;
    }
    public static function findById(int $id): ?array {
        $s = Database::getInstance()->prepare("SELECT * FROM users WHERE id = :i LIMIT 1");
        $s->execute([':i' => $id]);
        $u = $s->fetch(PDO::FETCH_ASSOC);
        return $u ?: null;
    }
    public static function updateLastLogin(int $id): void {
        $s = Database::getInstance()->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :i");
        $s->execute([':i' => $id]);
    }
    public static function updatePassword(int $id, string $plainPassword, bool $forceChange = false): void {
        $s = Database::getInstance()->prepare(
            "UPDATE users SET password_hash = :p, must_change_password = :f WHERE id = :i"
        );
        $s->execute([
            ':p' => password_hash($plainPassword, PASSWORD_DEFAULT),
            ':f' => $forceChange ? 1 : 0,
            ':i' => $id,
        ]);
    }
}
