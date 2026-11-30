<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Stay
{
    public static function all(int $hotelId, string $filter = 'active'): array
    {
        $pdo = Database::getInstance();
        $sql = "SELECT s.*, c.first_name, c.last_name, r.number AS room_number, cat.name AS category_name,
                TIMESTAMPDIFF(MINUTE, NOW(), s.planned_check_out) AS minutes_left
                FROM stays s
                JOIN clients c ON c.id = s.client_id
                JOIN rooms r ON r.id = s.room_id
                JOIN room_categories cat ON cat.id = r.category_id
                WHERE s.hotel_id = :hid";
        
        if ($filter === 'all_active') {
            $sql .= " AND s.status IN ('pending', 'active')";
        } elseif ($filter === 'active') {
            $sql .= " AND s.status = 'active'";
        }
        
        $sql .= " ORDER BY s.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':hid' => $hotelId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id, int $hotelId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT s.*, 
                   TIMESTAMPDIFF(MINUTE, NOW(), s.planned_check_out) AS minutes_left 
            FROM stays s 
            WHERE s.id = :id AND s.hotel_id = :hid LIMIT 1
        ");
        $stmt->execute([':id' => $id, ':hid' => $hotelId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        
        // On utilise des paramètres 100% uniques pour éviter l'erreur HY093
        $stmt = $pdo->prepare("
            INSERT INTO stays (hotel_id, client_id, room_id, type, is_anonymous, check_in_at, planned_check_out, agreed_rate, paid_amount, balance, status, created_by)
            VALUES (:hid, :client_id, :room_id, :type, :anon, NOW(), :planned_out, :rate, 0, :balance_val, 'pending', :user_id)
        ");
        
        $stmt->bindValue(':hid', $data['hotel_id'], PDO::PARAM_INT);
        $stmt->bindValue(':client_id', $data['client_id'], PDO::PARAM_INT);
        $stmt->bindValue(':room_id', $data['room_id'], PDO::PARAM_INT);
        $stmt->bindValue(':type', $data['type'], PDO::PARAM_STR);
        $stmt->bindValue(':anon', $data['is_anonymous'], PDO::PARAM_INT);
        $stmt->bindValue(':planned_out', $data['planned_check_out'], PDO::PARAM_STR);
        $stmt->bindValue(':rate', $data['agreed_rate']);
        $stmt->bindValue(':balance_val', $data['agreed_rate']); // Valeur séparée pour le solde
        $stmt->bindValue(':user_id', $data['created_by'], PDO::PARAM_INT);
        
        $stmt->execute();
        
        return (int) $pdo->lastInsertId();
    }

    public static function checkout(int $id, int $hotelId): bool
    {
        $pdo = Database::getInstance();
        $stay = self::find($id, $hotelId);
        if (!$stay) return false;

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("UPDATE stays SET status = 'closed', check_out_at = NOW() WHERE id = :id AND hotel_id = :hid");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);

            $updRoom = $pdo->prepare("UPDATE rooms SET status = 'cleaning' WHERE id = :room AND hotel_id = :hid");
            $updRoom->execute([':room' => $stay['room_id'], ':hid' => $hotelId]);

            $pdo->commit();
            return true;
        } catch (\Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }

    public static function extend(int $id, int $hotelId, int $extraHours, float $extraAmount): bool
    {
        $pdo = Database::getInstance();
        $stay = self::find($id, $hotelId);
        if (!$stay) return false;

        // CORRECTION ICI : on sépare :amount en :amount_rate et :amount_balance
        $stmt = $pdo->prepare("
            UPDATE stays 
            SET planned_check_out = DATE_ADD(planned_check_out, INTERVAL :hours HOUR),
                agreed_rate = agreed_rate + :amount_rate,
                balance = balance + :amount_balance
            WHERE id = :id AND hotel_id = :hid
        ");
        
        $stmt->bindValue(':hours', $extraHours, PDO::PARAM_INT);
        $stmt->bindValue(':amount_rate', $extraAmount);
        $stmt->bindValue(':amount_balance', $extraAmount);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':hid', $hotelId, PDO::PARAM_INT);
        
        $stmt->execute();
        
        return true;
    }
}