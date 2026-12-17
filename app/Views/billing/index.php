<?php
$appUrl = \App\Core\Env::get('APP_URL');
$fmt = static fn($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
$methodLabels = ['cash' => 'Espèces', 'transfer' => 'Virement', 'mobile_money' => 'Mobile Money', 'card' => 'Carte', 'other' => 'Autre', 'manual' => 'Manuel'];
?>
<div class="page-header">
    <div>
        <h1>Abonnement de l'établissement</h1>
        <p>Votre forfait, vos échéances et vos paiements d'abonnement.</p>
    </div>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php if (!$subscription): ?>
    <div class="alert alert-danger">Aucun abonnement actif pour votre établissement. Contactez immédiatement l'administrateur de la plateforme.</div>
<?php else: ?>
    <div class="kpi-grid">
        <div class="kpi-card"><div class="kpi-content">
            <span class="kpi-label">Forfait</span>
            <strong class="kpi-value"><?= htmlspecialchars($subscription['plan_name']) ?></strong>
            <small><?= number_format((float) $subscription['price_monthly'], 0, ',', ' ') ?> FCFA/mois<?= $subscription['price_yearly'] ? ' · ' . number_format((float) $subscription['price_yearly'], 0, ',', ' ') . ' FCFA/an' : '' ?></small>
        </div></div>
        <div class="kpi-card"><div class="kpi-content">
            <span class="kpi-label">Statut</span>
            <strong class="kpi-value"><?= htmlspecialchars($statusLabel) ?></strong>
            <small>Facturation <?= $subscription['billing_interval'] === 'yearly' ? 'annuelle' : 'mensuelle' ?></small>
        </div></div>
        <div class="kpi-card"><div class="kpi-content">
            <span class="kpi-label">Échéance</span>
            <strong class="kpi-value"><?= $subscription['status'] === 'trial' ? $fmt($subscription['trial_ends_at']) : $fmt($subscription['current_period_end']) ?></strong>
            <small>
                <?php if ($subscription['status'] === 'trial'): ?>Fin de l'essai gratuit
                <?php elseif ($subscription['status'] === 'past_due' && $subscription['grace_ends_at']): ?>Délai de grâce jusqu'au <?= $fmt($subscription['grace_ends_at']) ?>
                <?php elseif ($subscription['current_period_end']): ?>Renouvellement avant échéance
                <?php else: ?>Sans échéance<?php endif; ?>
            </small>
        </div></div>
    </div>

    <div class="kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));">
        <div class="kpi-card"><div class="kpi-content">
            <span class="kpi-label">Chambres</span>
            <strong class="kpi-value"><?= (int) $roomUsage ?> <?= $subscription['max_rooms'] !== null ? '/ ' . (int) $subscription['max_rooms'] : '(illimité)' ?></strong>
        </div></div>
        <div class="kpi-card"><div class="kpi-content">
            <span class="kpi-label">Utilisateurs actifs</span>
            <strong class="kpi-value"><?= (int) $userUsage ?> <?= $subscription['max_users'] !== null ? '/ ' . (int) $subscription['max_users'] : '(illimité)' ?></strong>
        </div></div>
    </div>

    <div class="panel" style="margin-top:1.25rem;">
        <div class="panel-header">
            <h3>Fonctionnalités de votre forfait</h3>
            <?php if (!empty($canDailyReport)): ?>
            <form method="POST" action="<?= $appUrl ?>/billing/report">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-primary">Envoyer le rapport du jour au propriétaire</button>
            </form>
            <?php endif; ?>
        </div>
        <?php if (empty($features)): ?>
            <p class="text-muted">Votre forfait actuel ne comprend aucune fonctionnalité avancée. Pour évoluer (rapport quotidien du propriétaire, prolongation encaissée immédiatement, exports CSV…), contactez l'administrateur de la plateforme.</p>
        <?php else: ?>
            <ul style="margin-left:1.2rem; line-height:1.7;">
                <?php foreach ($features as $f): ?><li><?= htmlspecialchars($featureCatalog[$f] ?? $f) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="alert alert-info">
        Pour renouveler ou changer de forfait, contactez l'administrateur de la plateforme et communiquez votre référence de paiement (Mobile Money, virement…). Votre accès sera prolongé dès validation.
    </div>

    <div class="panel" style="margin-top:1.5rem;">
        <h3 style="margin-bottom:1rem;">Historique des paiements d'abonnement</h3>
        <div class="table-container">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Forfait</th><th>Durée</th><th>Montant</th><th>Moyen</th><th>Référence</th><th>Valide jusqu'au</th><th>Validé par</th></tr></thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="8" style="text-align:center;padding:2rem;">Aucun paiement d'abonnement enregistré.</td></tr>
                <?php else: foreach ($payments as $pay): ?>
                    <tr>
                        <td data-label="Date"><?= $fmt($pay['paid_at']) ?></td>
                        <td data-label="Forfait"><?= htmlspecialchars($pay['plan_name']) ?></td>
                        <td data-label="Durée"><?= (int) $pay['months'] ?> mois</td>
                        <td data-label="Montant"><?= number_format((float) $pay['amount'], 0, ',', ' ') ?> FCFA</td>
                        <td data-label="Moyen"><?= htmlspecialchars($methodLabels[$pay['method']] ?? $pay['method']) ?></td>
                        <td data-label="Référence"><?= htmlspecialchars($pay['reference'] ?? '—') ?></td>
                        <td data-label="Valide jusqu'au"><?= $fmt($pay['valid_to']) ?></td>
                        <td data-label="Validé par"><?= htmlspecialchars(trim(($pay['validator_first'] ?? '') . ' ' . ($pay['validator_last'] ?? '')) ?: '—') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
