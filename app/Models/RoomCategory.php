<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class RoomCategory
{
    public static function all(int $hotelId): array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM room_categories WHERE hotel_id = :hid ORDER BY name ASC");
        $stmt->execute([':hid' => $hotelId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id, int $hotelId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM room_categories WHERE id = :id AND hotel_id = :hid LIMIT 1");
        $stmt->execute([':id' => $id, ':hid' => $hotelId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            INSERT INTO room_categories (hotel_id, name, description, base_price, capacity)
            VALUES (:hid, :name, :desc, :price, :cap)
        ");
        $stmt->execute([
            ':hid'   => $data['hotel_id'],
            ':name'  => $data['name'],
            ':desc'  => $data['description'] ?? null,
            ':price' => $data['base_price'],
            ':cap'   => $data['capacity'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, int $hotelId, array $data): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            UPDATE room_categories 
            SET name = :name, description = :desc, base_price = :price, capacity = :cap
            WHERE id = :id AND hotel_id = :hid
        ");
        return $stmt->execute([
            ':id'    => $id,
            ':hid'   => $hotelId,
            ':name'  => $data['name'],
            ':desc'  => $data['description'] ?? null,
            ':price' => $data['base_price'],
            ':cap'   => $data['capacity'],
        ]);
    }

    public static function delete(int $id, int $hotelId): bool
    {
        $pdo = Database::getInstance();
        // On vérifie qu'aucune chambre n'utilise cette catégorie
        $check = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE category_id = :id AND hotel_id = :hid");
        $check->execute([':id' => $id, ':hid' => $hotelId]);
        if ((int) $check->fetchColumn() > 0) {
            return false; // Impossible de supprimer, des chambres y sont liées
        }

        $stmt = $pdo->prepare("DELETE FROM room_categories WHERE id = :id AND hotel_id = :hid");
        return $stmt->execute([':id' => $id, ':hid' => $hotelId]);
    }

    public static function countByHotel(int $hotelId): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM room_categories WHERE hotel_id = :hid");
        $stmt->execute([':hid' => $hotelId]);
        return (int) $stmt->fetchColumn();
    }
}