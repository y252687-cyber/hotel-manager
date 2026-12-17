<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\OwnerReport;
use App\Core\Request;
use App\Core\Session;
use App\Core\Auth;
use App\Core\Subscription;
use App\Core\Env;
use App\Core\View;

class BillingController extends Controller
{
    public function index(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');

        $hotelId = Auth::hotelId();
        if ($hotelId === null) {
            $this->redirect(Env::get('APP_URL') . '/admin/dashboard');
        }

        $subscription = Subscription::current((int) $hotelId);

        $payments = [];
        if ($subscription) {
            $stmt = Database::getInstance()->prepare("
                SELECT sp.*, p.name AS plan_name, u.first_name AS validator_first, u.last_name AS validator_last
                FROM subscription_payments sp
                JOIN plans p ON p.id = sp.plan_id
                LEFT JOIN users u ON u.id = sp.validated_by
                WHERE sp.hotel_id = :hid
                ORDER BY sp.paid_at DESC, sp.id DESC
                LIMIT 100
            ");
            $stmt->execute([':hid' => $hotelId]);
            $payments = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        View::renderWithLayout('billing/index', 'app', [
            'subscription' => $subscription,
            'payments' => $payments,
            'roomUsage' => Subscription::roomUsage((int) $hotelId),
            'userUsage' => Subscription::userUsage((int) $hotelId),
            'statusLabel' => $subscription ? Subscription::statusLabel($subscription['status']) : 'Aucun abonnement',
            'features' => Subscription::featuresOf($subscription),
            'featureCatalog' => Subscription::FEATURES,
            'canDailyReport' => $subscription ? Subscription::planFeature((int) $hotelId, 'daily_owner_report') : false,
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /** Envoi immédiat du rapport quotidien au propriétaire (forfait requis). */
    public function sendReport(Request $r): void
    {
        if (!Auth::check()) $this->redirect(Env::get('APP_URL') . '/login');
        Csrf::check();

        $hotelId = Auth::hotelId();
        if ($hotelId === null) {
            $this->redirect(Env::get('APP_URL') . '/admin/dashboard');
        }

        if (!Subscription::planFeature((int) $hotelId, 'daily_owner_report')) {
            Session::flash('error', 'Le rapport quotidien du propriétaire n\'est pas inclus dans votre forfait actuel. Contactez l\'administrateur pour évoluer.');
            $this->redirect(Env::get('APP_URL') . '/billing');
        }

        $res = OwnerReport::send((int) $hotelId, 'daily', date('Y-m-d'));
        if (!empty($res['sent'])) {
            Session::flash('success', 'Rapport quotidien envoyé à ' . $res['recipient'] . '.');
        } else {
            Session::flash('error', 'Rapport généré, mais l\'envoi e-mail a échoué' . (!empty($res['recipient']) ? ' vers ' . $res['recipient'] : '') . '. Vérifiez la configuration mail du serveur.');
        }
        $this->redirect(Env::get('APP_URL') . '/billing');
    }
}
