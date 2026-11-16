<?php
namespace App\Models;
use App\Core\Database;
use PDO;

class Reservation {
    public static function all(int $hotelId): array {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT r.*, c.first_name, c.last_name, rm.number AS room_number 
            FROM reservations r
            JOIN clients c ON c.id = r.client_id
            JOIN rooms rm ON rm.id = r.room_id
            WHERE r.hotel_id = :hid ORDER BY r.check_in_planned DESC
        ");
        $stmt->execute([':hid' => $hotelId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function create(array $d): void {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            INSERT INTO reservations (hotel_id, client_id, room_id, check_in_planned, check_out_planned, status, created_by)
            VALUES (:hid, :client, :room, :in, :out, 'confirmed', :user)
        ");
        $stmt->execute([
            ':hid' => $d['hotel_id'], ':client' => $d['client_id'], ':room' => $d['room_id'],
            ':in' => $d['check_in_planned'], ':out' => $d['check_out_planned'], ':user' => $d['created_by']
        ]);
    }
}