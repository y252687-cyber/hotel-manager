<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Env;
use App\Core\Database;
use App\Models\Stay;
use PDO;

// Dompdf est chargé via l'autoload Composer (vendor/autoload.php, voir public/index.php).

class PaymentController extends Controller
{
    public function showPay(Request $r, int $stayId): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $stay = Stay::find($stayId, Auth::hotelId());
        if (!$stay) {
            Session::flash('error', 'Séjour introuvable.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }
        
        if (in_array($stay['status'], ['closed', 'cancelled'], true)) {
            Session::flash('error', 'Ce séjour est déjà clôturé ou annulé.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        \App\Core\View::renderWithLayout('payments/pay', 'app', [
            'stay' => $stay,
            'csrfField' => Csrf::field(),
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
            'receipt' => self::lastReceiptForStay((int) $stayId),
        ]);
    }

    /** Dernier reçu lié au séjour (pour permettre l'impression depuis cette page). */
    private static function lastReceiptForStay(int $stayId): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT r.id, r.number
            FROM receipts r
            JOIN payments p ON p.id = r.payment_id
            WHERE p.stay_id = :sid
            ORDER BY r.id DESC
            LIMIT 1
        ");
        $stmt->execute([':sid' => $stayId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function processPay(Request $r, int $stayId): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $stay = Stay::find($stayId, Auth::hotelId());
        if (!$stay) {
            Session::flash('error', 'Séjour introuvable.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        if (in_array($stay['status'], ['closed', 'cancelled'], true)) {
            Session::flash('error', 'Action impossible : séjour clôturé ou annulé.');
            $this->redirect(Env::get('APP_URL') . '/stays');
        }

        $method = (string) $r->post('method', 'cash');
        if (!in_array($method, ['cash', 'transfer', 'mobile_money', 'card', 'other'], true)) {
            Session::flash('error', 'Moyen de paiement invalide.');
            $this->redirect(Env::get('APP_URL') . '/stays/' . $stayId . '/pay');
        }
        $reference = trim((string) $r->post('reference', ''));
        if (strlen($reference) > 100) {
            Session::flash('error', 'Référence de transaction trop longue.');
            $this->redirect(Env::get('APP_URL') . '/stays/' . $stayId . '/pay');
        }
        $amount = (float) $r->post('amount', 0);

        if ($amount <= 0) {
            Session::flash('error', 'Le montant doit être supérieur à 0.');
            $this->redirect(Env::get('APP_URL') . '/stays/' . $stayId . '/pay');
        }

        $pdo = Database::getInstance();
        
        try {
            $pdo->beginTransaction();

            // Revérifier le séjour sous verrou (protection double encaissement)
            $lock = $pdo->prepare("SELECT * FROM stays WHERE id = :id AND hotel_id = :hid FOR UPDATE");
            $lock->execute([':id' => $stayId, ':hid' => Auth::hotelId()]);
            $lockedStay = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$lockedStay || in_array($lockedStay['status'], ['closed', 'cancelled'], true)) {
                throw new \Exception('Séjour introuvable ou déjà clôturé.');
            }
            $stay = $lockedStay;

            $currentPaid = (float) $stay['paid_amount'];
            $totalRate = (float) $stay['agreed_rate'];
            $newBalance = $totalRate - ($currentPaid + $amount);

            if ($newBalance < 0) {
                throw new \Exception("Le montant dépasse le solde restant. Solde actuel : " . ($totalRate - $currentPaid) . " FCFA.");
            }

            // 1. Enregistrer le paiement (bindValue pour sécurité)
            $stmt = $pdo->prepare("INSERT INTO payments (hotel_id, stay_id, amount, method, reference, paid_at, received_by) VALUES (:hid, :stay_id, :amount, :method, :reference, NOW(), :user_id)");
            $stmt->bindValue(':hid', Auth::hotelId(), PDO::PARAM_INT);
            $stmt->bindValue(':stay_id', $stayId, PDO::PARAM_INT);
            $stmt->bindValue(':amount', $amount);
            $stmt->bindValue(':method', $method, PDO::PARAM_STR);
            $stmt->bindValue(':reference', $reference !== '' ? $reference : null, $reference !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $stmt->bindValue(':user_id', Auth::id(), PDO::PARAM_INT);
            $stmt->execute();
            
            $paymentId = (int) $pdo->lastInsertId();

            // 2. Démarrer le chrono SI c'est le premier paiement
            $plannedCheckOut = $stay['planned_check_out'];
            
            if (in_array($stay['status'], ['pending', ''], true)) {
                $originalStart = strtotime($stay['check_in_at']);
                $originalEnd = strtotime($stay['planned_check_out']);
                $durationSeconds = $originalEnd - $originalStart;
                $plannedCheckOut = date('Y-m-d H:i:s', time() + $durationSeconds);
            }

            // 3. Mettre à jour le séjour (bindValue pour éviter le doublon :amount)
            $stmt = $pdo->prepare("
                UPDATE stays 
                SET check_in_at = NOW(), 
                    planned_check_out = :planned_out, 
                    status = 'active',
                    paid_amount = paid_amount + :amount_paid,
                    balance = balance - :amount_balance
                WHERE id = :stay_id AND hotel_id = :hid
            ");
            $stmt->bindValue(':planned_out', $plannedCheckOut, PDO::PARAM_STR);
            $stmt->bindValue(':amount_paid', $amount);
            $stmt->bindValue(':amount_balance', $amount);
            $stmt->bindValue(':stay_id', $stayId, PDO::PARAM_INT);
            $stmt->bindValue(':hid', Auth::hotelId(), PDO::PARAM_INT);
            $stmt->execute();

            // 4. Mettre la chambre en occupée (seulement au 1er paiement)
            if (in_array($stay['status'], ['pending', ''], true)) {
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = :room_id AND hotel_id = :hid");
                $stmt->bindValue(':room_id', $stay['room_id'], PDO::PARAM_INT);
                $stmt->bindValue(':hid', Auth::hotelId(), PDO::PARAM_INT);
                $stmt->execute();
            }

            // 5. Créer le reçu
            $receiptNumber = 'REC-' . date('Ymd') . '-' . str_pad((string) $paymentId, 4, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("
                INSERT INTO receipts (hotel_id, payment_id, number, issued_at, issued_by, total_amount, printed_format)
                VALUES (:hid, :payment_id, :num, NOW(), :user_id, :amount, '80mm')
            ");
            $stmt->bindValue(':hid', Auth::hotelId(), PDO::PARAM_INT);
            $stmt->bindValue(':payment_id', $paymentId, PDO::PARAM_INT);
            $stmt->bindValue(':num', $receiptNumber, PDO::PARAM_STR);
            $stmt->bindValue(':user_id', Auth::id(), PDO::PARAM_INT);
            $stmt->bindValue(':amount', $amount);
            $stmt->execute();
            
            $receiptId = (int) $pdo->lastInsertId();

            $pdo->commit();

            // Le client reste sur la page d'encaissement du séjour :
            // les montants (payé / reste à payer) se mettent à jour.
            // Le reçu, s'il existe, est accessible depuis cette même page.
            $msg = 'Paiement enregistré. Reste à payer : ' . number_format(max(0, $newBalance)) . ' FCFA.';
            Session::flash('success', $msg);
            $this->redirect(Env::get('APP_URL') . '/stays/' . $stayId . '/pay');

        } catch (\Exception $e) {
            $pdo->rollBack();
            Session::flash('error', $e->getMessage());
            $this->redirect(Env::get('APP_URL') . '/stays/' . $stayId . '/pay');
        }
    }

    public function printReceipt(Request $r, int $receiptId): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $pdo = Database::getInstance();
        
        $sql = "SELECT r.*, p.method, p.amount AS paid_amount, p.paid_at, 
                       s.check_in_at, s.planned_check_out, s.type, s.is_anonymous,
                       c.first_name, c.last_name,
                       rm.number AS room_number, cat.name AS category_name,
                       u.first_name AS receptionist_first, u.last_name AS receptionist_last,
                       h.name AS hotel_name, h.address AS hotel_address, h.phone AS hotel_phone
                FROM receipts r
                JOIN payments p ON p.id = r.payment_id
                JOIN stays s ON s.id = p.stay_id
                JOIN clients c ON c.id = s.client_id
                JOIN rooms rm ON rm.id = s.room_id
                JOIN room_categories cat ON cat.id = rm.category_id
                JOIN users u ON u.id = p.received_by
                JOIN hotels h ON h.id = r.hotel_id
                WHERE r.id = :receipt_id AND r.hotel_id = :hid LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':receipt_id', $receiptId, PDO::PARAM_INT);
        $stmt->bindValue(':hid', Auth::hotelId(), PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            die("Reçu introuvable.");
        }

        $clientName = $data['is_anonymous'] ? 'Passage Anonyme' : trim($data['first_name'] . ' ' . $data['last_name']);
        $checkIn = date('d/m/Y H:i', strtotime($data['check_in_at']));
        $checkOut = date('d/m/Y H:i', strtotime($data['planned_check_out']));
        $paidAt = date('d/m/Y H:i', strtotime($data['paid_at']));
        $amount = number_format((float) $data['paid_amount'], 0, ',', ' ');
        $receptionist = $data['receptionist_first'] . ' ' . $data['receptionist_last'];
        $methodLabel = match($data['method']) {
            'cash' => 'Espèces',
            'mobile_money' => 'Mobile Money',
            'card' => 'Carte Bancaire',
            default => 'Autre'
        };

        $html = "
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                * { box-sizing: border-box; }
                body { font-family: 'Courier', monospace; font-size: 8px; width: 100%; margin: 0; padding: 3px; line-height: 1.25; }
                .center { text-align: center; }
                .bold { font-weight: bold; }
                .divider { border-top: 1px dashed #000; margin: 3px 0; }
                .title { font-size: 12px; font-weight: bold; }
                table { width: 100%; border-collapse: collapse; }
                td { padding: 1px 0; vertical-align: top; font-size: 8px; }
                .col-label { width: 45%; }
                .col-value { width: 55%; text-align: right; word-wrap: break-word; }
            </style>
        </head>
        <body>
            <div class='center'>
                <div class='title'>" . htmlspecialchars($data['hotel_name']) . "</div>
                <div>" . htmlspecialchars($data['hotel_address']) . "</div>
                <div>Tél: " . htmlspecialchars($data['hotel_phone']) . "</div>
            </div>
            <div class='divider'></div>
            <table>
                <tr><td class='bold col-label'>Reçu N°:</td><td class='col-value'>" . htmlspecialchars($data['number']) . "</td></tr>
                <tr><td class='col-label'>Date:</td><td class='col-value'>" . $paidAt . "</td></tr>
                <tr><td class='col-label'>Caissier(ère):</td><td class='col-value'>" . htmlspecialchars($receptionist) . "</td></tr>
            </table>
            <div class='divider'></div>
            <table>
                <tr><td class='bold col-label'>Client:</td><td class='col-value'>" . htmlspecialchars($clientName) . "</td></tr>
                <tr><td class='col-label'>Chambre:</td><td class='col-value'>" . htmlspecialchars($data['room_number']) . " (" . htmlspecialchars($data['category_name']) . ")</td></tr>
                <tr><td class='col-label'>Type:</td><td class='col-value'>" . ($data['type'] === 'day_pass' ? 'Passage' : 'Nuitée') . "</td></tr>
                <tr><td class='col-label'>Entrée:</td><td class='col-value'>" . $checkIn . "</td></tr>
                <tr><td class='col-label'>Sortie prévue:</td><td class='col-value'>" . $checkOut . "</td></tr>
            </table>
            <div class='divider'></div>
            <table>
                <tr><td class='bold col-label' style='font-size: 11px;'>MONTANT PERÇU:</td><td class='col-value bold' style='font-size: 11px;'>" . $amount . " FCFA</td></tr>
                <tr><td class='col-label'>Mode:</td><td class='col-value'>" . $methodLabel . "</td></tr>
            </table>
            <div class='divider'></div>
            <div class='center' style='margin-top: 8px;'>Merci de votre visite !<br>A bientôt.</div>
        </body>
        </html>
        ";

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper([0, 0, 226.77, 700], 'portrait');
        $dompdf->render();
        $dompdf->stream("recu_" . $data['number'] . ".pdf", ["Attachment" => true]);
        exit;
    }
}