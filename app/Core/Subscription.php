<?php

namespace App\Core;

use PDO;

class Subscription
{
    private const GRACE_DAYS = 7;

    public static function current(int $hotelId): ?array
    {
        $stmt = Database::getInstance()->prepare("
            SELECT s.*, p.code AS plan_code, p.name AS plan_name, p.price_monthly, p.price_yearly,
                   p.currency, p.max_rooms, p.max_users, p.is_active AS plan_is_active, p.features AS plan_features
            FROM subscriptions s
            JOIN plans p ON p.id = s.plan_id
            WHERE s.hotel_id = :hid LIMIT 1
        ");
        $stmt->execute([':hid' => $hotelId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * L'hôtel peut-il utiliser le service maintenant ?
     * Applique les transitions paresseuses :
     * essai terminé -> expiré ; actif terminé -> impayé (grâce 7 jours) ;
     * grâce terminée -> suspendu ; annulé terminé -> expiré.
     * Fail-closed : aucune ligne d'abonnement = pas d'accès.
     */
    public static function allowsHotel(int $hotelId): bool
    {
        try {
            $sub = self::current($hotelId);
            if (!$sub) {
                return false;
            }

            $now = time();
            $periodEnd = !empty($sub['current_period_end']) ? strtotime($sub['current_period_end']) : null;
            $trialEnd = !empty($sub['trial_ends_at']) ? strtotime($sub['trial_ends_at']) : null;
            $graceEnd = !empty($sub['grace_ends_at']) ? strtotime($sub['grace_ends_at']) : null;

            switch ($sub['status']) {
                case 'trial':
                    if ($trialEnd !== null && $trialEnd > $now) {
                        return true;
                    }
                    self::transition((int) $sub['id'], 'trial', 'expired');
                    return false;

                case 'active':
                    if ($periodEnd === null || $periodEnd > $now) {
                        return true;
                    }
                    $grace = date('Y-m-d H:i:s', $now + self::GRACE_DAYS * 86400);
                    $stmt = Database::getInstance()->prepare(
                        "UPDATE subscriptions SET status = 'past_due', grace_ends_at = :g WHERE id = :id AND status = 'active'"
                    );
                    $stmt->execute([':g' => $grace, ':id' => $sub['id']]);
                    return true;

                case 'past_due':
                    if (($graceEnd !== null && $graceEnd > $now) || ($periodEnd !== null && $periodEnd > $now)) {
                        return true;
                    }
                    self::transition((int) $sub['id'], 'past_due', 'suspended');
                    return false;

                case 'cancelled':
                    $end = $periodEnd ?: $trialEnd;
                    if ($end !== null && $end > $now) {
                        return true;
                    }
                    self::transition((int) $sub['id'], 'cancelled', 'expired');
                    return false;

                default:
                    return false;
            }
        } catch (\Throwable $e) {
            error_log('[subscription] allowsHotel check failed: ' . $e->getMessage());
            return false;
        }
    }

    private static function transition(int $id, string $from, string $to): void
    {
        $stmt = Database::getInstance()->prepare("UPDATE subscriptions SET status = :to WHERE id = :id AND status = :from");
        $stmt->execute([':to' => $to, ':id' => $id, ':from' => $from]);
    }

    public static function roomUsage(int $hotelId): int
    {
        $stmt = Database::getInstance()->prepare("SELECT COUNT(*) FROM rooms WHERE hotel_id = :hid");
        $stmt->execute([':hid' => $hotelId]);
        return (int) $stmt->fetchColumn();
    }

    public static function userUsage(int $hotelId): int
    {
        $stmt = Database::getInstance()->prepare("SELECT COUNT(*) FROM users WHERE hotel_id = :hid AND role_id > 1 AND is_active = 1");
        $stmt->execute([':hid' => $hotelId]);
        return (int) $stmt->fetchColumn();
    }

    /** Message d'erreur si la limite du forfait est atteinte, sinon null. */
    public static function roomLimitError(int $hotelId): ?string
    {
        $sub = self::current($hotelId);
        if (!$sub || $sub['max_rooms'] === null) {
            return null;
        }
        if (self::roomUsage($hotelId) >= (int) $sub['max_rooms']) {
            return "Limite du forfait {$sub['plan_name']} atteinte : maximum " . (int) $sub['max_rooms'] . " chambres. Contactez votre administrateur pour évoluer.";
        }
        return null;
    }

    public static function userLimitError(int $hotelId): ?string
    {
        $sub = self::current($hotelId);
        if (!$sub || $sub['max_users'] === null) {
            return null;
        }
        if (self::userUsage($hotelId) >= (int) $sub['max_users']) {
            return "Limite du forfait {$sub['plan_name']} atteinte : maximum " . (int) $sub['max_users'] . " utilisateurs actifs. Contactez votre administrateur pour évoluer.";
        }
        return null;
    }

    /** Catalogue des fonctionnalités des forfaits (clé => libellé). */
    public const FEATURES = [
        'daily_owner_report'  => 'Rapport quotidien du propriétaire (e-mail)',
        'weekly_owner_report' => 'Rapport hebdomadaire du propriétaire (e-mail)',
        'stay_extend_billing' => 'Prolongation de séjour encaissée immédiatement (paiement + reçu)',
        'exports_csv'         => 'Export CSV des paiements',
        'advanced_reports'    => 'Rapports détaillés par moyen de paiement',
        'priority_support'    => 'Support prioritaire',
    ];

    /** Fonctionnalités activées du forfait d'un abonnement (clés valides uniquement). */
    public static function featuresOf(?array $sub): array
    {
        if (!$sub || empty($sub['plan_features'])) {
            return [];
        }
        $decoded = is_array($sub['plan_features'])
            ? $sub['plan_features']
            : json_decode((string) $sub['plan_features'], true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_intersect($decoded, array_keys(self::FEATURES)));
    }

    /** L'hôtel bénéficie-t-il de la fonctionnalité demandée ? Fail-closed. */
    public static function planFeature(int $hotelId, string $key): bool
    {
        try {
            return in_array($key, self::featuresOf(self::current($hotelId)), true);
        } catch (\Throwable $e) {
            error_log('[subscription] planFeature check failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function statusLabel(string $status): string
    {
        return [
            'trial' => 'Essai gratuit',
            'active' => 'Actif',
            'past_due' => 'Impayé (délai de grâce)',
            'suspended' => 'Suspendu',
            'cancelled' => 'Annulé',
            'expired' => 'Expiré',
        ][$status] ?? $status;
    }
}
