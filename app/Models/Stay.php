<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class Stay
{
    public static function all(int $hotelId, string $filter = 'active'): array
    {
        $pdo = Database::getInstance();
        $sql = "SELECT s.*, c.first_name, c.last_name, r.number AS room_number, r.price_per_hour AS room_price_per_hour, r.price_per_night AS room_price_per_night, cat.name AS category_name,
                TIMESTAMPDIFF(MINUTE, NOW(), s.planned_check_out) AS minutes_left
                FROM stays s
                JOIN clients c ON c.id = s.client_id
                JOIN rooms r ON r.id = s.room_id
                JOIN room_categories cat ON cat.id = r.category_id
                WHERE s.hotel_id = :hid";

        if ($filter === 'all_active') {
            // '' = ancien statut des séjours créés avant la migration 001
            $sql .= " AND s.status IN ('pending', 'active', '')";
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
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getInstance();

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
        $stmt->bindValue(':balance_val', $data['agreed_rate']);
        $stmt->bindValue(':user_id', $data['created_by'], PDO::PARAM_INT);

        $stmt->execute();

        return (int) $pdo->lastInsertId();
    }

    /**
     * Clôture transactionnelle verrouillée : refuse si le séjour n'est pas
     * actif ou s'il reste un solde dû (ou un trop-perçu anormal).
     * Renvoie un code d'erreur lisible ou null en cas de succès.
     */
    public static function checkout(int $id, int $hotelId): ?string
    {
        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM stays WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);
            $stay = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stay) {
                $pdo->rollBack();
                return 'Séjour introuvable.';
            }
            if ($stay['status'] !== 'active') {
                $pdo->rollBack();
                return 'Ce séjour ne peut pas être clôturé.';
            }
            $balance = (float) $stay['balance'];
            if ($balance > 0.005) {
                $pdo->rollBack();
                return 'Impossible de clôturer : le client doit encore ' . number_format($balance, 0, ',', ' ') . ' FCFA.';
            }
            if ($balance < -0.005) {
                $pdo->rollBack();
                return 'Anomalie comptable : solde négatif. Contactez un administrateur.';
            }

            $stmt = $pdo->prepare("UPDATE stays SET status = 'closed', check_out_at = NOW() WHERE id = :id AND hotel_id = :hid");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);

            $updRoom = $pdo->prepare("UPDATE rooms SET status = 'cleaning' WHERE id = :room AND hotel_id = :hid");
            $updRoom->execute([':room' => $stay['room_id'], ':hid' => $hotelId]);

            $pdo->commit();
            return null;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[stay] checkout failed: ' . $e->getMessage());
            return 'Erreur lors de la clôture.';
        }
    }

    /** Annule un séjour encore en attente de paiement (pending). */
    public static function cancel(int $id, int $hotelId): ?string
    {
        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM stays WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);
            $stay = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$stay) {
                $pdo->rollBack();
                return 'Séjour introuvable.';
            }
            if (!in_array($stay['status'], ['pending', ''], true)) {
                $pdo->rollBack();
                return 'Seul un séjour en attente de paiement peut être annulé.';
            }
            if ((float) $stay['paid_amount'] > 0.005) {
                $pdo->rollBack();
                return 'Ce séjour a déjà été encaissé et ne peut plus être annulé.';
            }

            $stmt = $pdo->prepare("UPDATE stays SET status = 'cancelled', check_out_at = NOW() WHERE id = :id AND hotel_id = :hid");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);

            $pdo->commit();
            return null;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[stay] cancel failed: ' . $e->getMessage());
            return 'Erreur lors de l\'annulation.';
        }
    }

    public static function extend(int $id, int $hotelId, int $extraHours, float $extraAmount): bool
    {
        $pdo = Database::getInstance();

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT status FROM stays WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $stmt->execute([':id' => $id, ':hid' => $hotelId]);
            $status = $stmt->fetchColumn();
            if ($status !== 'active') {
                $pdo->rollBack();
                return false;
            }

            $stmt = $pdo->prepare("
                UPDATE stays
                SET planned_check_out = DATE_ADD(planned_check_out, INTERVAL :hours HOUR),
                    agreed_rate = agreed_rate + :amount_rate,
                    balance = balance + :amount_balance
                WHERE id = :id AND hotel_id = :hid AND status = 'active'
            ");
            $stmt->bindValue(':hours', $extraHours, PDO::PARAM_INT);
            $stmt->bindValue(':amount_rate', $extraAmount);
            $stmt->bindValue(':amount_balance', $extraAmount);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->bindValue(':hid', $hotelId, PDO::PARAM_INT);
            $stmt->execute();

            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[stay] extend failed: ' . $e->getMessage());
            return false;
        }
    }
}
