<div class="page-header"><div><h1>Recettes & Dépenses</h1><p>Bilan financier de votre hôtel.</p></div></div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-blue"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect></svg></div>
        <div class="kpi-content"><span class="kpi-label">Recettes (Jour)</span><strong class="kpi-value" style="color:var(--hm-green);">+<?= number_format($todayRevenue, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="background:#FEF2F2; color:var(--hm-red);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Dépenses (Jour)</span><strong class="kpi-value" style="color:var(--hm-red);">-<?= number_format($todayExpense, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="border-left: 4px solid var(--hm-orange);">
        <div class="kpi-icon kpi-icon-orange"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Bénéfice Net (Jour)</span><strong class="kpi-value"><?= number_format($todayProfit, 0, ',', ' ') ?> F</strong></div>
    </div>
</div>

<div class="kpi-grid" style="margin-top: 1.5rem;">
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-blue"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect></svg></div>
        <div class="kpi-content"><span class="kpi-label">Recettes (Mois)</span><strong class="kpi-value" style="color:var(--hm-green);">+<?= number_format($monthRevenue, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="background:#FEF2F2; color:var(--hm-red);"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Dépenses (Mois)</span><strong class="kpi-value" style="color:var(--hm-red);">-<?= number_format($monthExpense, 0, ',', ' ') ?> F</strong></div>
    </div>
    <div class="kpi-card" style="border-left: 4px solid var(--hm-green);">
        <div class="kpi-icon kpi-icon-green"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg></div>
        <div class="kpi-content"><span class="kpi-label">Bénéfice Net (Mois)</span><strong class="kpi-value"><?= number_format($monthProfit, 0, ',', ' ') ?> F</strong></div>
    </div>
</div>