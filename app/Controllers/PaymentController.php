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

if (file_exists(BASE_PATH . '/app/Libraries/dompdf/autoload.inc.php')) {
    require_once BASE_PATH . '/app/Libraries/dompdf/autoload.inc.php';
}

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

        \App\Core\View::renderWithLayout('payments/pay', 'app', [
            'stay' => $stay,
            'csrfField' => Csrf::field(),
            'error' => Session::flash('error'),
        ]);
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

        $method = $r->post('method', 'cash');
        $amount = (float) $r->post('amount', $stay['agreed_rate']);

        $pdo = Database::getInstance();
        
        $stmt = $pdo->prepare("
            INSERT INTO payments (hotel_id, stay_id, amount, method, paid_at, received_by)
            VALUES (:hid, :stay, :amount, :method, NOW(), :user)
        ");
        $stmt->execute([
            ':hid'    => Auth::hotelId(),
            ':stay'   => $stayId,
            ':amount' => $amount,
            ':method' => $method,
            ':user'   => Auth::id(),
        ]);
        
        $paymentId = (int) $pdo->lastInsertId();

        $receiptNumber = 'REC-' . date('Ymd') . '-' . str_pad((string) $paymentId, 4, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("
            INSERT INTO receipts (hotel_id, payment_id, number, issued_at, issued_by, total_amount, printed_format)
            VALUES (:hid, :pay, :num, NOW(), :user, :amount, '80mm')
        ");
        $stmt->execute([
            ':hid'    => Auth::hotelId(),
            ':pay'    => $paymentId,
            ':num'    => $receiptNumber,
            ':user'   => Auth::id(),
            ':amount' => $amount,
        ]);
        $receiptId = (int) $pdo->lastInsertId();

        $this->redirect(Env::get('APP_URL') . '/receipts/' . $receiptId . '/print');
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
                WHERE r.id = :id AND r.hotel_id = :hid LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $receiptId, ':hid' => Auth::hotelId()]);
        $data = $stmt->fetch(\PDO::FETCH_ASSOC);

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

        // HTML optimisé pour Dompdf (police fixe, largeur en %, pas de coupure)
        $html = "
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                * { box-sizing: border-box; }
                body { 
                    font-family: 'Courier', monospace; 
                    font-size: 9px; 
                    width: 100%;
                    margin: 0; 
                    padding: 5px;
                }
                .center { text-align: center; }
                .right { text-align: right; }
                .bold { font-weight: bold; }
                .divider { border-top: 1px dashed #000; margin: 4px 0; }
                .title { font-size: 13px; font-weight: bold; }
                
                table { width: 100%; border-collapse: collapse; }
                td { padding: 1px 0; vertical-align: top; }
                
                /* Colonnes fixes pour éviter les coupures */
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
                <tr><td class='bold col-label' style='font-size: 11px;'>TOTAL:</td><td class='col-value bold' style='font-size: 11px;'>" . $amount . " FCFA</td></tr>
                <tr><td class='col-label'>Mode:</td><td class='col-value'>" . $methodLabel . "</td></tr>
            </table>
            
            <div class='divider'></div>
            
            <div class='center' style='margin-top: 8px;'>
                Merci de votre visite !<br>
                A bientôt.
            </div>
        </body>
        </html>
        ";

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        
        // Format 80mm (environ 226.77 points)
        $dompdf->setPaper([0, 0, 226.77, 700], 'portrait');
        $dompdf->render();
        
        $dompdf->stream("recu_" . $data['number'] . ".pdf", ["Attachment" => false]);
        exit;
    }
}