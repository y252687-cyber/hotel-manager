<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\Csrf;
use App\Core\Auth;
use App\Core\Env;
use App\Core\Subscription;
use App\Core\View;
use PDO;

class SubscriptionController extends Controller
{
    private function checkSuper(): void
    {
        if (!Auth::check() || Auth::roleId() !== 1) {
            $this->redirect(Env::get('APP_URL') . '/login');
        }
    }

    public function index(Request $r): void
    {
        $this->checkSuper();
        $pdo = Database::getInstance();

        $search = trim((string) $r->get('search', ''));
        $status = (string) $r->get('status', 'all');

        $sql = "SELECT h.id AS hotel_id, h.name AS hotel_name, h.slug, h.email AS hotel_email, h.is_active AS hotel_is_active,
                       s.id AS subscription_id, s.status, s.billing_interval, s.current_period_start, s.current_period_end,
                       s.trial_ends_at, s.grace_ends_at, s.last_amount_paid, s.last_payment_method,
                       p.id AS plan_id, p.code AS plan_code, p.name AS plan_name, p.price_monthly, p.price_yearly
                FROM hotels h
                LEFT JOIN subscriptions s ON s.hotel_id = h.id
                LEFT JOIN plans p ON p.id = s.plan_id
                WHERE 1=1";
        $params = [];
        if ($search !== '') {
            $sql .= " AND (h.name LIKE :search OR h.email LIKE :search OR h.slug LIKE :search)";
            $params[':search'] = '%' . addcslashes($search, '\\%_') . '%';
        }
        if ($status === 'none') {
            $sql .= " AND s.id IS NULL";
        } elseif (in_array($status, ['trial','active','past_due','suspended','cancelled','expired'], true)) {
            $sql .= " AND s.status = :status";
            $params[':status'] = $status;
        }
        $sql .= " ORDER BY h.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $mrr = (float) $pdo->query("
            SELECT COALESCE(SUM(CASE WHEN s.billing_interval = 'yearly' THEN p.price_yearly / 12 ELSE p.price_monthly END), 0)
            FROM subscriptions s JOIN plans p ON p.id = s.plan_id
            WHERE s.status = 'active' AND (s.current_period_end IS NULL OR s.current_period_end > NOW())
        ")->fetchColumn();

        $stats = [
            'mrr' => $mrr,
            'active' => (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'active'")->fetchColumn(),
            'trial' => (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'trial' AND (trial_ends_at IS NULL OR trial_ends_at > NOW())")->fetchColumn(),
            'past_due' => (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status = 'past_due'")->fetchColumn(),
            'blocked' => (int) $pdo->query("SELECT COUNT(*) FROM subscriptions WHERE status IN ('suspended','expired')")->fetchColumn(),
            'expiring' => (int) $pdo->query("
                SELECT COUNT(*) FROM subscriptions
                WHERE (status = 'trial' AND trial_ends_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY))
                   OR (status = 'active' AND current_period_end BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY))
            ")->fetchColumn(),
            'total_hotels' => (int) $pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn(),
            'no_subscription' => (int) $pdo->query("SELECT COUNT(*) FROM hotels h LEFT JOIN subscriptions s ON s.hotel_id = h.id WHERE s.id IS NULL")->fetchColumn(),
        ];

        $plans = $pdo->query("SELECT * FROM plans WHERE is_active = 1 ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);

        View::renderWithLayout('admin/subscriptions', 'admin', [
            'rows' => $rows,
            'plans' => $plans,
            'stats' => $stats,
            'search' => $search,
            'status' => $status,
            'statuses' => ['all','trial','active','past_due','suspended','cancelled','expired','none'],
            'csrfField' => Csrf::field(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function activate(Request $r, int $hotelId): void
    {
        $this->checkSuper();
        Csrf::check();

        $planId = (int) $r->post('plan_id');
        $months = (int) $r->post('months', 1);
        $method = (string) $r->post('method', 'manual');
        $reference = trim((string) $r->post('reference', ''));
        $notes = trim((string) $r->post('notes', ''));
        $paidAtRaw = trim((string) $r->post('paid_at', ''));

        if (!in_array($months, [1, 3, 6, 12], true)) {
            Session::flash('error', 'Durée d\'abonnement invalide.');
            $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
        }
        if (!in_array($method, ['cash','transfer','mobile_money','card','other','manual'], true)) {
            Session::flash('error', 'Moyen de paiement invalide.');
            $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
        }
        if (strlen($reference) > 100 || strlen($notes) > 255) {
            Session::flash('error', 'Référence ou note trop longue.');
            $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
        }

        $paidAt = \DateTimeImmutable::createFromFormat('Y-m-d', $paidAtRaw);
        if (!$paidAt) {
            $paidAt = new \DateTimeImmutable('today');
        }
        if ($paidAt > new \DateTimeImmutable('tomorrow')) {
            Session::flash('error', 'Date de paiement future invalide.');
            $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
        }

        $amountRaw = trim((string) $r->post('amount', ''));
        $amount = $amountRaw === '' ? null : (float) $amountRaw;
        if ($amount !== null && $amount < 0) {
            Session::flash('error', 'Montant invalide.');
            $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
        }

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id FROM hotels WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $hotelId]);
            if ($stmt->fetchColumn() === false) {
                throw new \RuntimeException('Hôtel introuvable.');
            }

            $stmt = $pdo->prepare("SELECT * FROM plans WHERE id = :id AND is_active = 1 LIMIT 1");
            $stmt->execute([':id' => $planId]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$plan) {
                throw new \RuntimeException('Forfait introuvable ou inactif.');
            }

            $interval = $months === 12 ? 'yearly' : 'monthly';
            if ($amount === null) {
                $amount = $interval === 'yearly'
                    ? (float) ($plan['price_yearly'] ?? ((float) $plan['price_monthly'] * 12))
                    : (float) $plan['price_monthly'] * $months;
            }

            $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE hotel_id = :hid FOR UPDATE");
            $stmt->execute([':hid' => $hotelId]);
            $sub = $stmt->fetch(PDO::FETCH_ASSOC);

            $validFrom = clone $paidAt;
            if ($sub) {
                foreach (['current_period_end', 'trial_ends_at'] as $col) {
                    if (!empty($sub[$col])) {
                        $end = new \DateTimeImmutable($sub[$col]);
                        if ($end > $validFrom && in_array($sub['status'], ['active','trial','past_due','cancelled'], true)) {
                            $validFrom = $end;
                        }
                    }
                }
            }
            $validTo = $validFrom->modify("+{$months} months");

            if (!$sub) {
                $stmt = $pdo->prepare("
                    INSERT INTO subscriptions (hotel_id, plan_id, status, billing_interval, started_at, current_period_start, current_period_end, created_by)
                    VALUES (:h, :p, 'active', :bi, :from, :from, :to, :creator)
                ");
                $stmt->execute([
                    ':h' => $hotelId, ':p' => $planId, ':bi' => $interval,
                    ':from' => $validFrom->format('Y-m-d H:i:s'),
                    ':to' => $validTo->format('Y-m-d H:i:s'),
                    ':creator' => Auth::id(),
                ]);
                $subscriptionId = (int) $pdo->lastInsertId();
            } else {
                $subscriptionId = (int) $sub['id'];
            }

            $stmt = $pdo->prepare("
                INSERT INTO subscription_payments
                    (hotel_id, subscription_id, plan_id, billing_interval, months, amount, method, reference, paid_at, valid_from, valid_to, validated_by, notes)
                VALUES (:h, :s, :p, :bi, :m, :amt, :method, :ref, :paid, :from, :to, :by, :notes)
            ");
            $stmt->execute([
                ':h' => $hotelId, ':s' => $subscriptionId, ':p' => $planId, ':bi' => $interval,
                ':m' => $months, ':amt' => $amount, ':method' => $method,
                ':ref' => $reference !== '' ? $reference : null,
                ':paid' => $paidAt->format('Y-m-d H:i:s'),
                ':from' => $validFrom->format('Y-m-d H:i:s'),
                ':to' => $validTo->format('Y-m-d H:i:s'),
                ':by' => Auth::id(),
                ':notes' => $notes !== '' ? $notes : null,
            ]);

            $stmt = $pdo->prepare("
                UPDATE subscriptions
                SET plan_id = :p, status = 'active', billing_interval = :bi,
                    current_period_start = :from, current_period_end = :to,
                    grace_ends_at = NULL, cancelled_at = NULL,
                    last_payment_method = :method, last_payment_reference = :ref,
                    last_amount_paid = :amt, notes = :notes
                WHERE id = :id
            ");
            $stmt->execute([
                ':p' => $planId, ':bi' => $interval,
                ':from' => $validFrom->format('Y-m-d H:i:s'),
                ':to' => $validTo->format('Y-m-d H:i:s'),
                ':method' => $method,
                ':ref' => $reference !== '' ? $reference : null,
                ':amt' => $amount,
                ':notes' => $notes !== '' ? $notes : ($sub['notes'] ?? null),
                ':id' => $subscriptionId,
            ]);

            $pdo->prepare("UPDATE hotels SET is_active = 1 WHERE id = :id")->execute([':id' => $hotelId]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'Erreur lors de l\'activation de l\'abonnement.';
            if (!$e instanceof \RuntimeException) {
                error_log('[subscription] activate failed: ' . $e->getMessage());
            }
            Session::flash('error', $msg);
            $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
        }

        Session::flash('success', 'Abonnement activé jusqu\'au ' . $validTo->format('d/m/Y') . '.');
        $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
    }

    public function cancel(Request $r, int $hotelId): void
    {
        $this->checkSuper();
        Csrf::check();

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT id, status FROM subscriptions WHERE hotel_id = :hid FOR UPDATE");
            $stmt->execute([':hid' => $hotelId]);
            $sub = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$sub || in_array($sub['status'], ['cancelled', 'expired'], true)) {
                throw new \RuntimeException('Abonnement introuvable ou déjà annulé/expiré.');
            }
            $stmt = $pdo->prepare("UPDATE subscriptions SET status = 'cancelled', cancelled_at = NOW() WHERE id = :id");
            $stmt->execute([':id' => $sub['id']]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $msg = $e instanceof \RuntimeException ? $e->getMessage() : 'Erreur lors de l\'annulation.';
            if (!$e instanceof \RuntimeException) {
                error_log('[subscription] cancel failed: ' . $e->getMessage());
            }
            Session::flash('error', $msg);
            $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
        }

        Session::flash('success', 'Abonnement annulé : l\'accès reste ouvert jusqu\'à la fin de la période en cours.');
        $this->redirect(Env::get('APP_URL') . '/admin/subscriptions');
    }

    public function plans(Request $r): void
    {
        $this->checkSuper();
        $pdo = Database::getInstance();
        $plans = $pdo->query("SELECT * FROM plans ORDER BY sort_order, id")->fetchAll(PDO::FETCH_ASSOC);
        View::renderWithLayout('admin/plans', 'admin', [
            'plans' => $plans,
            'csrfField' => Csrf::field(),
            'success' => Session::flash('success'),
            'error' => Session::flash('error'),
        ]);
    }

    public function updatePlan(Request $r, int $id): void
    {
        $this->checkSuper();
        Csrf::check();

        $name = trim((string) $r->post('name', ''));
        $description = trim((string) $r->post('description', ''));
        $priceMonthly = (float) $r->post('price_monthly', 0);
        $priceYearlyRaw = trim((string) $r->post('price_yearly', ''));
        $priceYearly = $priceYearlyRaw === '' ? null : (float) $priceYearlyRaw;
        $maxRoomsRaw = trim((string) $r->post('max_rooms', ''));
        $maxUsersRaw = trim((string) $r->post('max_users', ''));
        $maxRooms = $maxRoomsRaw === '' ? null : (int) $maxRoomsRaw;
        $maxUsers = $maxUsersRaw === '' ? null : (int) $maxUsersRaw;
        $isActive = ((int) $r->post('is_active', 0)) === 1 ? 1 : 0;
        $sortOrder = (int) $r->post('sort_order', 0);

        $featuresRaw = $r->post('features', []);
        $features = is_array($featuresRaw)
            ? array_values(array_intersect($featuresRaw, array_keys(Subscription::FEATURES)))
            : [];

        if ($name === '' || strlen($name) > 100 || strlen($description) > 255
            || $priceMonthly < 0 || ($priceYearly !== null && $priceYearly < 0)
            || ($maxRooms !== null && ($maxRooms < 1 || $maxRooms > 100000))
            || ($maxUsers !== null && ($maxUsers < 1 || $maxUsers > 100000))) {
            Session::flash('error', 'Forfait invalide : vérifiez le nom, les prix et les limites.');
            $this->redirect(Env::get('APP_URL') . '/admin/plans');
        }

        $stmt = Database::getInstance()->prepare("
            UPDATE plans SET name = :n, description = :d, price_monthly = :pm, price_yearly = :py,
                   max_rooms = :mr, max_users = :mu, is_active = :ia, sort_order = :so, features = :feat
            WHERE id = :id
        ");
        $stmt->execute([
            ':n' => $name,
            ':d' => $description !== '' ? $description : null,
            ':pm' => $priceMonthly,
            ':py' => $priceYearly,
            ':mr' => $maxRooms,
            ':mu' => $maxUsers,
            ':ia' => $isActive,
            ':so' => $sortOrder,
            ':feat' => json_encode($features),
            ':id' => $id,
        ]);

        Session::flash('success', 'Forfait mis à jour.');
        $this->redirect(Env::get('APP_URL') . '/admin/plans');
    }
}
