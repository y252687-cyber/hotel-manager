<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Client
{
    public static function all(int $hotelId, string $search = ''): array
    {
        $pdo = Database::getInstance();
        $sql = "SELECT * FROM clients WHERE hotel_id = :hid";
        $params = [':hid' => $hotelId];

        if (!empty($search)) {
            $sql .= " AND (first_name LIKE :search OR last_name LIKE :search OR phone LIKE :search OR email LIKE :search)";
            $escaped = addcslashes($search, '\\%_');
            $params[':search'] = '%' . $escaped . '%';
        }

        $sql .= " ORDER BY created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id, int $hotelId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = :id AND hotel_id = :hid LIMIT 1");
        $stmt->execute([':id' => $id, ':hid' => $hotelId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function create(array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            INSERT INTO clients (hotel_id, first_name, last_name, phone, email, id_document_type, id_document_number, address, notes)
            VALUES (:hid, :first_name, :last_name, :phone, :email, :id_type, :id_num, :address, :notes)
        ");
        $stmt->execute([
            ':hid'        => $data['hotel_id'],
            ':first_name' => $data['first_name'],
            ':last_name'  => $data['last_name'],
            ':phone'      => $data['phone'],
            ':email'      => $data['email'] ?? null,
            ':id_type'    => $data['id_document_type'] ?? null,
            ':id_num'     => $data['id_document_number'] ?? null,
            ':address'    => $data['address'] ?? null,
            ':notes'      => $data['notes'] ?? null,
        ]);
    }

    public static function update(int $id, int $hotelId, array $data): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            UPDATE clients 
            SET first_name = :first_name, last_name = :last_name, phone = :phone, email = :email, 
                id_document_type = :id_type, id_document_number = :id_num, address = :address, notes = :notes
            WHERE id = :id AND hotel_id = :hid
        ");
        $stmt->execute([
            ':id'         => $id,
            ':hid'        => $hotelId,
            ':first_name' => $data['first_name'],
            ':last_name'  => $data['last_name'],
            ':phone'      => $data['phone'],
            ':email'      => $data['email'] ?? null,
            ':id_type'    => $data['id_document_type'] ?? null,
            ':id_num'     => $data['id_document_number'] ?? null,
            ':address'    => $data['address'] ?? null,
            ':notes'      => $data['notes'] ?? null,
        ]);
    }

    public static function delete(int $id, int $hotelId): bool
    {
        $pdo = Database::getInstance();
        
        // Empêcher la suppression si le client a des séjours ou réservations
        $check = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE client_id = :id AND hotel_id = :hid");
        $check->execute([':id' => $id, ':hid' => $hotelId]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $check = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE client_id = :id AND hotel_id = :hid");
        $check->execute([':id' => $id, ':hid' => $hotelId]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }

        $stmt = $pdo->prepare("DELETE FROM clients WHERE id = :id AND hotel_id = :hid");
        return $stmt->execute([':id' => $id, ':hid' => $hotelId]);
    }
}