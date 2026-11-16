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
        if ($filter === 'active') $sql .= " AND s.status = 'active'";
        $sql .= " ORDER BY s.check_in_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':hid' => $hotelId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id, int $hotelId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT s.*, TIMESTAMPDIFF(MINUTE, NOW(), s.planned_check_out) AS minutes_left 
            FROM stays s 
            WHERE s.id = :id AND s.hotel_id = :hid LIMIT 1
        ");
        $stmt->execute([':id' => $id, ':hid' => $hotelId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            INSERT INTO stays (hotel_id, client_id, room_id, type, is_anonymous, check_in_at, planned_check_out, agreed_rate, status, created_by)
            VALUES (:hid, :client, :room, :type, :anon, NOW(), :planned_out, :rate, 'active', :user)
        ");
        $stmt->execute([
            ':hid'         => $data['hotel_id'],
            ':client'      => $data['client_id'],
            ':room'        => $data['room_id'],
            ':type'        => $data['type'],
            ':anon'        => $data['is_anonymous'],
            ':planned_out' => $data['planned_check_out'],
            ':rate'        => $data['agreed_rate'],
            ':user'        => $data['created_by'],
        ]);
        $stayId = (int) $pdo->lastInsertId();

        $updRoom = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = :room AND hotel_id = :hid");
        $updRoom->execute([':room' => $data['room_id'], ':hid' => $data['hotel_id']]);

        return $stayId;
    }

    public static function checkout(int $id, int $hotelId): bool
    {
        $pdo = Database::getInstance();
        $stay = self::find($id, $hotelId);
        if (!$stay) return false;

        // 1. Clôturer le séjour
        $stmt = $pdo->prepare("UPDATE stays SET status = 'closed', check_out_at = NOW() WHERE id = :id AND hotel_id = :hid");
        $stmt->execute([':id' => $id, ':hid' => $hotelId]);

        // 2. Mettre la chambre en nettoyage
        $updRoom = $pdo->prepare("UPDATE rooms SET status = 'cleaning' WHERE id = :room AND hotel_id = :hid");
        $updRoom->execute([':room' => $stay['room_id'], ':hid' => $hotelId]);

        return true;
    }

    public static function extend(int $id, int $hotelId, int $extraHours, float $extraAmount): bool
    {
        $pdo = Database::getInstance();
        $stay = self::find($id, $hotelId);
        if (!$stay) return false;

        // 1. Prolonger l'heure de sortie
        $stmt = $pdo->prepare("
            UPDATE stays 
            SET planned_check_out = DATE_ADD(planned_check_out, INTERVAL :hours HOUR),
                agreed_rate = agreed_rate + :amount
            WHERE id = :id AND hotel_id = :hid
        ");
        $stmt->execute([':hours' => $extraHours, ':amount' => $extraAmount, ':id' => $id, ':hid' => $hotelId]);
        
        return true;
    }
}