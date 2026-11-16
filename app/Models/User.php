<?php
namespace App\Models;
use App\Core\Database;
use PDO;
class User {
    public static function findByEmail(string $email): ?array {
        $s = Database::getInstance()->prepare("SELECT * FROM users WHERE email = :e LIMIT 1");
        $s->execute([':e' => $email]);
        return $s->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public static function updateLastLogin(int $id): void {
        $s = Database::getInstance()->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :i");
        $s->execute([':i' => $id]);
    }
}