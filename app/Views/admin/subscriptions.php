<?php
$appUrl = \App\Core\Env::get('APP_URL');
$fmt = static fn($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
$statusLabels = ['trial' => 'Essai gratuit', 'active' => 'Actif', 'past_due' => 'Impayé (grâce)', 'suspended' => 'Suspendu', 'cancelled' => 'Annulé', 'expired' => 'Expiré', 'none' => 'Aucun abonnement', 'all' => 'Tous les statuts'];
$methodLabels = ['cash' => 'Espèces', 'transfer' => 'Virement', 'mobile_money' => 'Mobile Money', 'card' => 'Carte', 'other' => 'Autre', 'manual' => 'Manuel'];
?>
<div class="page-header">
    <div>
        <h1 style="color:#101D35;">Abonnements SaaS</h1>
        <p style="color:#64748B;">Forfaits, essais, activations et suspensions des hôtels de la plateforme.</p>
    </div>
    <a href="<?= $appUrl ?>/admin/plans" class="btn btn-secondary">Gérer les forfaits</a>
</div>

<?php if (!empty($success)): ?><script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($success) ?>, 'success'));</script><?php endif; ?>
<?php if (!empty($error)): ?><script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($error) ?>, 'error'));</script><?php endif; ?>

<?php if (!empty($stats['no_subscription'])): ?>
<div class="alert alert-danger">⚠ <?= (int) $stats['no_subscription'] ?> hôtel(s) sans abonnement : ces hôtels ne peuvent pas se connecter. Activez un abonnement ci-dessous.</div>
<?php endif; ?>

<div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 1.5rem;">
    <div class="kpi-card"><div class="kpi-content"><span class="kpi-label">Revenu mensuel récurrent (MRR)</span><strong class="kpi-value" style="color:#059669;"><?= number_format($stats['mrr'], 0, ',', ' ') ?> FCFA</strong></div></div>
    <div class="kpi-card"><div class="kpi-content"><span class="kpi-label">Abonnements actifs</span><strong class="kpi-value"><?= (int) $stats['active'] ?></strong></div></div>
    <div class="kpi-card"><div class="kpi-content"><span class="kpi-label">Essais en cours</span><strong class="kpi-value"><?= (int) $stats['trial'] ?></strong></div></div>
    <div class="kpi-card"><div class="kpi-content"><span class="kpi-label">Impayés / Suspendus</span><strong class="kpi-value" style="color:#DC2626;"><?= (int) $stats['past_due'] ?> / <?= (int) $stats['blocked'] ?></strong></div></div>
</div>
<div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 1.5rem;">
    <div class="kpi-card"><div class="kpi-content"><span class="kpi-label">Expirent sous 7 jours</span><strong class="kpi-value"><?= (int) $stats['expiring'] ?></strong></div></div>
    <div class="kpi-card"><div class="kpi-content"><span class="kpi-label">Hôtels total</span><strong class="kpi-value"><?= (int) $stats['total_hotels'] ?></strong></div></div>
</div>

<div class="table-container" style="padding:1rem;margin-bottom:1rem;">
    <form method="GET" action="<?= $appUrl ?>/admin/subscriptions" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:center;">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un hôtel…" style="padding:.6rem;border:1px solid #E2E8F0;border-radius:8px;flex:1;min-width:200px;">
        <select name="status" style="padding:.6rem;border:1px solid #E2E8F0;border-radius:8px;">
            <?php foreach ($statuses as $s): ?><option value="<?= htmlspecialchars($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= htmlspecialchars($statusLabels[$s] ?? $s) ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Filtrer</button>
        <a href="<?= $appUrl ?>/admin/subscriptions" class="btn btn-secondary">Réinitialiser</a>
    </form>
</div>

<div class="table-container">
    <table class="data-table">
        <thead><tr><th>Hôtel</th><th>Forfait</th><th>Statut</th><th>Période / échéance</th><th>Dernier paiement</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="6" style="text-align:center;padding:2rem;">Aucun hôtel trouvé.</td></tr>
        <?php else: foreach ($rows as $row): ?>
            <tr>
                <td data-label="Hôtel">
                    <strong><?= htmlspecialchars($row['hotel_name']) ?></strong><br>
                    <small><?= htmlspecialchars($row['hotel_email'] ?? '') ?></small><br>
                    <span class="room-status-badge <?= $row['hotel_is_active'] ? 'badge-available' : 'badge-occupied' ?>"><?= $row['hotel_is_active'] ? 'Hôtel actif' : 'Hôtel désactivé' ?></span>
                </td>
                <td data-label="Forfait"><?= $row['plan_name'] ? htmlspecialchars($row['plan_name']) . '<br><small>' . number_format((float) $row['price_monthly'], 0, ',', ' ') . ' FCFA/mois</small>' : '—' ?></td>
                <td data-label="Statut"><span class="room-status-badge badge-cleaning"><?= htmlspecialchars($statusLabels[$row['status'] ?? 'none'] ?? $row['status']) ?></span></td>
                <td data-label="Période">
                    <?php if ($row['status'] === 'trial'): ?>Essai jusqu'au <?= $fmt($row['trial_ends_at']) ?>
                    <?php elseif ($row['current_period_end']): ?>Du <?= $fmt($row['current_period_start']) ?> au <?= $fmt($row['current_period_end']) ?>
                    <?php elseif ($row['status'] === 'active'): ?>Sans échéance (legacy)
                    <?php else: ?>—<?php endif; ?>
                    <?php if ($row['status'] === 'past_due' && $row['grace_ends_at']): ?><br><small>Grâce jusqu'au <?= $fmt($row['grace_ends_at']) ?></small><?php endif; ?>
                </td>
                <td data-label="Dernier paiement">
                    <?= $row['last_amount_paid'] !== null ? number_format((float) $row['last_amount_paid'], 0, ',', ' ') . ' FCFA<br><small>' . htmlspecialchars($methodLabels[$row['last_payment_method']] ?? ($row['last_payment_method'] ?? '')) . '</small>' : '—' ?>
                </td>
                <td data-label="Actions" class="actions-cell">
                    <details>
                        <summary class="btn btn-primary" style="cursor:pointer;display:inline-block;">Activer / Renouveler</summary>
                        <form method="POST" action="<?= $appUrl ?>/admin/subscriptions/<?= (int) $row['hotel_id'] ?>/activate" style="min-width:280px;padding-top:.5rem;">
                            <?= $csrfField ?>
                            <div class="form-group"><label>Forfait</label>
                                <select name="plan_id" required>
                                    <?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $p['id'] === (int) ($row['plan_id'] ?? 0) ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?> — <?= number_format((float) $p['price_monthly'], 0, ',', ' ') ?> FCFA/mois</option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group"><label>Durée</label>
                                <select name="months">
                                    <option value="1">1 mois</option><option value="3">3 mois</option><option value="6">6 mois</option><option value="12">12 mois (annuel)</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Moyen de paiement</label>
                                <select name="method">
                                    <option value="mobile_money">Mobile Money</option><option value="transfer">Virement</option><option value="cash">Espèces</option><option value="card">Carte</option><option value="other">Autre</option><option value="manual">Manuel / offert</option>
                                </select>
                            </div>
                            <div class="form-group"><label>Référence</label><input type="text" name="reference" maxlength="100" placeholder="Ex: TXN123456"></div>
                            <div class="form-group"><label>Montant (FCFA) — vide = tarif du forfait</label><input type="number" name="amount" min="0" step="1"></div>
                            <div class="form-group"><label>Date du paiement</label><input type="date" name="paid_at" value="<?= date('Y-m-d') ?>"></div>
                            <div class="form-group"><label>Note</label><input type="text" name="notes" maxlength="255"></div>
                            <button type="submit" class="btn btn-primary">Valider l'activation</button>
                        </form>
                    </details>
                    <?php if ($row['subscription_id'] && !in_array($row['status'], ['cancelled', 'expired'], true)): ?>
                    <form method="POST" action="<?= $appUrl ?>/admin/subscriptions/<?= (int) $row['hotel_id'] ?>/cancel" style="margin-top:.4rem;" onsubmit="return confirm('Annuler cet abonnement ? L\'accès reste ouvert jusqu\'à la fin de la période en cours.');">
                        <?= $csrfField ?>
                        <button type="submit" class="btn-icon btn-danger">Annuler</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
