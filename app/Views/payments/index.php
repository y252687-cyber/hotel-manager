<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>

<div class="page-header">
    <div>
        <h1>Historique des transactions</h1>
        <p>Consultez et retrouvez l'ensemble des paiements enregistrés.</p>
    </div>
</div>

<!-- FILTRES -->
<div class="form-card" style="max-width: 100%; margin-bottom: 1.5rem; padding: 1rem;">
    <form method="GET" action="<?= $appUrl ?>/payments" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
        <div class="form-group" style="margin: 0; flex: 1; min-width: 150px;">
            <label style="font-size: 0.8rem;">Du</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" style="padding: 0.5rem;">
        </div>
        <div class="form-group" style="margin: 0; flex: 1; min-width: 150px;">
            <label style="font-size: 0.8rem;">Au</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" style="padding: 0.5rem;">
        </div>
        <div class="form-group" style="margin: 0; flex: 1; min-width: 150px;">
            <label style="font-size: 0.8rem;">Moyen de paiement</label>
            <select name="method" style="padding: 0.5rem;">
                <option value="all" <?= $method === 'all' ? 'selected' : '' ?>>Tous</option>
                <?php foreach($methodsLabels as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $method === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary" style="height: 38px;">Filtrer</button>
        <a href="<?= $appUrl ?>/payments" class="btn btn-secondary" style="height: 38px;">Réinitialiser</a>
    </form>
</div>

<!-- STATISTIQUES -->
<div class="kpi-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 1.5rem;">
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color: #64748B;">Total Encaissé</span><strong class="kpi-value" style="color: #059669;"><?= number_format($totalAmount, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color: #64748B;">Transactions</span><strong class="kpi-value" style="color: #101D35;"><?= $count ?></strong></div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color: #64748B;">Total Espèces</span><strong class="kpi-value" style="color: #101D35;"><?= number_format($totalCash, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color: #64748B;">Total Virements</span><strong class="kpi-value" style="color: #101D35;"><?= number_format($totalTransfer, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color: #64748B;">Total Mobile Money</span><strong class="kpi-value" style="color: #101D35;"><?= number_format($totalMobile ?? 0, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color: #64748B;">Total Cartes</span><strong class="kpi-value" style="color: #101D35;"><?= number_format($totalCard ?? 0, 0, ',', ' ') ?> F</strong></div>
    </div>
</div>

<!-- TABLEAU DES TRANSACTIONS -->
<div class="table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Chambre</th>
                <th>Moyen</th>
                <th>Montant</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($payments)): ?>
                <tr><td colspan="4" style="text-align:center; padding: 2rem;">Aucune transaction trouvée pour cette période.</td></tr>
            <?php else: ?>
                <?php foreach($payments as $p): ?>
                    <tr>
                        <td data-label="Date"><?= date('d/m/Y H:i', strtotime($p['paid_at'])) ?></td>
                        <td data-label="Chambre"><strong><?= htmlspecialchars($p['room_number'] ?? '—') ?></strong></td>
                        <td data-label="Moyen"><?= htmlspecialchars($p['method_label']) ?></td>
                        <td data-label="Montant"><strong style="color: var(--hm-green);">+<?= number_format($p['amount'], 0, ',', ' ') ?> F</strong></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>