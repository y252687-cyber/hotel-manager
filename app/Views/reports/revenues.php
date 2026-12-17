<div class="page-header">
    <div><h1>Recettes &amp; Dépenses</h1><p>Bilan financier de votre hôtel.</p></div>
    <?php if (!empty($canExport)): ?>
    <div><a href="<?= \App\Core\Env::get('APP_URL') ?>/reports/export" class="btn btn-primary">Exporter les paiements (CSV)</a></div>
    <?php endif; ?>
</div>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-blue"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect></svg></div>
        <div class="kpi-content"><span class="kpi-label">Recettes (Jour)</span><strong class="kpi-value text-success">+<?= number_format($todayRevenue, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-red"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Dépenses (Jour)</span><strong class="kpi-value text-danger">-<?= number_format($todayExpense, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="border-left: 4px solid var(--hm-orange);">
        <div class="kpi-icon kpi-icon-orange"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Bénéfice Net (Jour)</span><strong class="kpi-value"><?= number_format($todayProfit, 0, ',', ' ') ?> F</strong></div>
    </div>
</div>

<div class="kpi-grid" style="margin-top: 1.5rem;">
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-blue"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect></svg></div>
        <div class="kpi-content"><span class="kpi-label">Recettes (Mois)</span><strong class="kpi-value text-success">+<?= number_format($monthRevenue, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-red"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Dépenses (Mois)</span><strong class="kpi-value text-danger">-<?= number_format($monthExpense, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="border-left: 4px solid var(--hm-green);">
        <div class="kpi-icon kpi-icon-green"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Bénéfice Net (Mois)</span><strong class="kpi-value"><?= number_format($monthProfit, 0, ',', ' ') ?> F</strong></div>
    </div>
</div>

<?php if (!empty($canAdvanced)): ?>
<div class="panel">
    <div class="panel-header"><h3>Recettes du mois par moyen de paiement</h3></div>
    <?php if (empty($byMethod)): ?>
        <p class="text-muted">Aucun encaissement ce mois-ci.</p>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead><tr><th>Moyen de paiement</th><th>Nombre</th><th>Total</th></tr></thead>
                <tbody>
                <?php $labels = ['cash' => 'Espèces', 'mobile_money' => 'Mobile Money', 'transfer' => 'Virement', 'card' => 'Carte bancaire', 'other' => 'Autre', 'manual' => 'Manuel']; ?>
                <?php foreach ($byMethod as $m): ?>
                    <tr>
                        <td data-label="Moyen"><?= htmlspecialchars($labels[$m['method']] ?? $m['method']) ?></td>
                        <td data-label="Nombre"><?= (int) $m['n'] ?></td>
                        <td data-label="Total"><?= number_format((float) $m['total'], 0, ',', ' ') ?> FCFA</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php else: ?>
<p class="text-muted">Le détail des recettes par moyen de paiement est disponible avec le forfait Business. Contactez l'administrateur de la plateforme pour évoluer.</p>
<?php endif; ?>