<?php

namespace App\Core;

use PDO;

/**
 * Rapport destiné au propriétaire/gérant de l'hôtel (administrateur, rôle 2).
 * Périodes : 'daily' (une journée) ou 'weekly' (7 jours se terminant à la date).
 * L'envoi est journalisé dans daily_reports ; la fonctionnalité requise
 * dépend du forfait (daily_owner_report / weekly_owner_report).
 */
class OwnerReport
{
    private const METHOD_LABELS = [
        'cash' => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'transfer' => 'Virement',
        'card' => 'Carte bancaire',
        'other' => 'Autre',
        'manual' => 'Manuel',
    ];

    public static function featureKey(string $period): string
    {
        return $period === 'weekly' ? 'weekly_owner_report' : 'daily_owner_report';
    }

    /** Statistiques de la période [start..end] (dates Y-m-d incluses). */
    public static function stats(int $hotelId, string $start, string $end): array
    {
        $pdo = Database::getInstance();

        $ranges = [
            'revenue' => ["SELECT COALESCE(SUM(amount),0) FROM payments WHERE hotel_id = :hid AND DATE(paid_at) BETWEEN :s AND :e", []],
            'payments_count' => ["SELECT COUNT(*) FROM payments WHERE hotel_id = :hid AND DATE(paid_at) BETWEEN :s AND :e", []],
            'expenses' => ["SELECT COALESCE(SUM(amount),0) FROM expenses WHERE hotel_id = :hid AND expense_date BETWEEN :s AND :e", []],
            'arrivals' => ["SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND DATE(check_in_at) BETWEEN :s AND :e", []],
            'departures' => ["SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND DATE(check_out_at) BETWEEN :s AND :e", []],
            'new_reservations' => ["SELECT COUNT(*) FROM reservations WHERE hotel_id = :hid AND DATE(created_at) BETWEEN :s AND :e", []],
        ];

        $out = [];
        foreach ($ranges as $key => [$sql, $_]) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':hid' => $hotelId, ':s' => $start, ':e' => $end]);
            $out[$key] = $stmt->fetchColumn();
        }
        $out['revenue'] = (float) $out['revenue'];
        $out['expenses'] = (float) $out['expenses'];
        $out['profit'] = $out['revenue'] - $out['expenses'];
        $out['payments_count'] = (int) $out['payments_count'];
        $out['arrivals'] = (int) $out['arrivals'];
        $out['departures'] = (int) $out['departures'];
        $out['new_reservations'] = (int) $out['new_reservations'];

        $stmt = $pdo->prepare("
            SELECT method, COUNT(*) AS n, COALESCE(SUM(amount),0) AS total
            FROM payments
            WHERE hotel_id = :hid AND DATE(paid_at) BETWEEN :s AND :e
            GROUP BY method ORDER BY total DESC
        ");
        $stmt->execute([':hid' => $hotelId, ':s' => $start, ':e' => $end]);
        $out['by_method'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stays WHERE hotel_id = :hid AND status IN ('active','pending','')");
        $stmt->execute([':hid' => $hotelId]);
        $out['active_stays'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COALESCE(SUM(balance),0) FROM stays WHERE hotel_id = :hid AND status IN ('active','pending','')");
        $stmt->execute([':hid' => $hotelId]);
        $out['pending_balance'] = (float) $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE hotel_id = :hid");
        $stmt->execute([':hid' => $hotelId]);
        $out['rooms_total'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE hotel_id = :hid AND status = 'occupied'");
        $stmt->execute([':hid' => $hotelId]);
        $out['rooms_occupied'] = (int) $stmt->fetchColumn();
        $out['occupancy_rate'] = $out['rooms_total'] > 0
            ? round($out['rooms_occupied'] * 100 / $out['rooms_total'], 1)
            : 0.0;

        return $out;
    }

    /** E-mail du propriétaire : premier administrateur actif, sinon e-mail de l'hôtel. */
    public static function recipient(int $hotelId): ?string
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT email FROM users WHERE hotel_id = :hid AND role_id = 2 AND is_active = 1 ORDER BY id LIMIT 1");
        $stmt->execute([':hid' => $hotelId]);
        $email = $stmt->fetchColumn();
        if ($email) {
            return (string) $email;
        }
        $stmt = $pdo->prepare("SELECT email FROM hotels WHERE id = :hid LIMIT 1");
        $stmt->execute([':hid' => $hotelId]);
        $email = $stmt->fetchColumn();
        return $email ? (string) $email : null;
    }

    public static function buildBody(string $hotelName, string $period, string $start, string $end, array $s): string
    {
        $fmt = static fn($n) => number_format((float) $n, 0, ',', ' ') . ' FCFA';
        $title = $period === 'weekly' ? 'Rapport hebdomadaire' : 'Rapport quotidien';
        $lines = [];
        $lines[] = $title . ' — ' . $hotelName;
        $lines[] = $start === $end ? ('Date : ' . date('d/m/Y', strtotime($start)))
                                   : ('Période : du ' . date('d/m/Y', strtotime($start)) . ' au ' . date('d/m/Y', strtotime($end)));
        $lines[] = '';
        $lines[] = 'Recettes : ' . $fmt($s['revenue']) . ' (' . $s['payments_count'] . ' paiement(s))';
        foreach ($s['by_method'] as $m) {
            $lines[] = '  - ' . (self::METHOD_LABELS[$m['method']] ?? $m['method']) . ' : ' . $fmt($m['total']) . ' (' . $m['n'] . ')';
        }
        $lines[] = 'Dépenses : ' . $fmt($s['expenses']);
        $lines[] = 'Bénéfice net : ' . $fmt($s['profit']);
        $lines[] = '';
        $lines[] = 'Arrivées : ' . $s['arrivals'] . ' | Départs : ' . $s['departures']
            . ' | Nouvelles réservations : ' . $s['new_reservations'];
        $lines[] = 'Séjours en cours : ' . $s['active_stays'];
        $lines[] = 'Chambres occupées : ' . $s['rooms_occupied'] . '/' . $s['rooms_total']
            . ' (' . $s['occupancy_rate'] . ' %)';
        $lines[] = 'Solde restant à encaisser : ' . $fmt($s['pending_balance']);
        $lines[] = '';
        $lines[] = '— Généré automatiquement par Hotel Manager';
        return implode("\n", $lines);
    }

    /**
     * Envoie le rapport (ou le simule en dry-run) et journalise l'envoi.
     * $date : jour de référence Y-m-d (fin de période).
     * Retour : ['sent'=>bool, 'recipient'=>?string, 'reason'=>string, 'stats'=>array]
     */
    public static function send(int $hotelId, string $period, string $date, bool $dryRun = false): array
    {
        $period = $period === 'weekly' ? 'weekly' : 'daily';
        $end = $date;
        $start = $period === 'weekly' ? date('Y-m-d', strtotime($date . ' -6 days')) : $date;

        $result = ['sent' => false, 'recipient' => null, 'reason' => '', 'stats' => []];

        if (!Subscription::planFeature($hotelId, self::featureKey($period))) {
            $result['reason'] = 'feature_disabled';
            return $result;
        }

        $recipient = self::recipient($hotelId);
        $result['recipient'] = $recipient;
        if (!$recipient) {
            $result['reason'] = 'no_recipient';
            return $result;
        }

        $stmt = Database::getInstance()->prepare("SELECT name FROM hotels WHERE id = :hid LIMIT 1");
        $stmt->execute([':hid' => $hotelId]);
        $hotelName = (string) ($stmt->fetchColumn() ?: ('Hôtel #' . $hotelId));

        $stats = self::stats($hotelId, $start, $end);
        $result['stats'] = $stats;
        $body = self::buildBody($hotelName, $period, $start, $end, $stats);
        $result['body'] = $body;

        if ($dryRun) {
            $result['reason'] = 'dry_run';
            return $result;
        }

        $title = $period === 'weekly' ? 'Rapport hebdomadaire' : 'Rapport quotidien';
        $subject = $title . ' — ' . $hotelName . ' — ' . date('d/m/Y', strtotime($end));
        $from = (string) (Env::get('MAIL_FROM') ?: 'Hotel Manager <no-reply@hotel-manager.app>');
        $headers = 'From: ' . $from . "\r\n"
            . 'Reply-To: ' . $from . "\r\n"
            . 'Content-Type: text/plain; charset=UTF-8' . "\r\n"
            . 'X-Mailer: Hotel Manager';

        $sent = @mail($recipient, $subject, $body, $headers);
        $result['sent'] = (bool) $sent;
        $result['reason'] = $sent ? 'sent' : 'mail_failed';

        try {
            $stmt = Database::getInstance()->prepare("
                INSERT INTO daily_reports (hotel_id, period, report_date, recipient, sent)
                VALUES (:hid, :period, :date, :recipient, :sent)
            ");
            $stmt->execute([
                ':hid' => $hotelId, ':period' => $period, ':date' => $end,
                ':recipient' => $recipient, ':sent' => $sent ? 1 : 0,
            ]);
        } catch (\Throwable $e) {
            error_log('[owner-report] log failed: ' . $e->getMessage());
        }

        return $result;
    }
}
