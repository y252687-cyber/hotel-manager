<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Room
{
    public static function all(int $hotelId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT r.*, c.name AS category_name
            FROM rooms r
            JOIN room_categories c ON c.id = r.category_id
            WHERE r.hotel_id = :hid
            ORDER BY r.number ASC
        ");
        $stmt->execute([':hid' => $hotelId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id, int $hotelId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = :id AND hotel_id = :hid LIMIT 1");
        $stmt->execute([':id' => $id, ':hid' => $hotelId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            INSERT INTO rooms (hotel_id, category_id, number, floor, status, price_per_hour, price_per_night, notes)
            VALUES (:hid, :cat, :num, :floor, :status, :price_h, :price_n, :notes)
        ");
        $stmt->execute([
            ':hid'     => $data['hotel_id'],
            ':cat'     => $data['category_id'],
            ':num'     => $data['number'],
            ':floor'   => $data['floor'] ?? null,
            ':status'  => $data['status'] ?? 'available',
            ':price_h' => $data['price_per_hour'] ?? 0,
            ':price_n' => $data['price_per_night'] ?? 0,
            ':notes'   => $data['notes'] ?? null,
        ]);
    }

    public static function update(int $id, int $hotelId, array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            UPDATE rooms 
            SET category_id = :cat, number = :num, floor = :floor, status = :status, 
                price_per_hour = :price_h, price_per_night = :price_n, notes = :notes
            WHERE id = :id AND hotel_id = :hid
        ");
        $stmt->execute([
            ':id'      => $id,
            ':hid'     => $hotelId,
            ':cat'     => $data['category_id'],
            ':num'     => $data['number'],
            ':floor'   => $data['floor'] ?? null,
            ':status'  => $data['status'],
            ':price_h' => $data['price_per_hour'] ?? 0,
            ':price_n' => $data['price_per_night'] ?? 0,
            ':notes'   => $data['notes'] ?? null,
        ]);
    }

    public static function delete(int $id, int $hotelId): bool
    {
        $pdo = Database::getInstance();
        $check = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE room_id = :id AND hotel_id = :hid AND status IN ('pending','active','')");
        $check->execute([':id' => $id, ':hid' => $hotelId]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $check = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE room_id = :id AND hotel_id = :hid AND status IN ('pending','confirmed')");
        $check->execute([':id' => $id, ':hid' => $hotelId]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = :id AND hotel_id = :hid");
        return $stmt->execute([':id' => $id, ':hid' => $hotelId]);
    }

    public static function stats(int $hotelId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
                SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied,
                SUM(CASE WHEN status = 'cleaning' THEN 1 ELSE 0 END) AS cleaning,
                SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) AS maintenance
            FROM rooms
            WHERE hotel_id = :hid
        ");
        $stmt->execute([':hid' => $hotelId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}