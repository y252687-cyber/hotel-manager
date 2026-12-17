<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>

<div class="page-header">
    <div>
        <h1>Vue Globale</h1>
        <p>Aperçu de l'activité sur l'ensemble de la plateforme.</p>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-blue">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Total Hôtels</span>
            <strong class="kpi-value"><?= $totalHotels ?></strong>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-green">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Hôtels Actifs</span>
            <strong class="kpi-value"><?= $activeHotels ?></strong>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-orange">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Utilisateurs</span>
            <strong class="kpi-value"><?= $totalUsers ?></strong>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-slate">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Chambres Total</span>
            <strong class="kpi-value"><?= $totalRooms ?></strong>
        </div>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-content"><span class="kpi-label">Revenu mensuel récurrent</span><strong class="kpi-value text-success"><?= number_format($saasMrr ?? 0, 0, ',', ' ') ?> FCFA</strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-content"><span class="kpi-label">Essais en cours</span><strong class="kpi-value"><?= (int) ($saasTrials ?? 0) ?></strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-content"><span class="kpi-label">Impayés (grâce)</span><strong class="kpi-value text-warning"><?= (int) ($saasPastDue ?? 0) ?></strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-content"><span class="kpi-label">Expirent sous 7 jours</span><strong class="kpi-value text-danger"><?= (int) ($saasExpiring ?? 0) ?></strong></div>
    </div>
</div>
<p><a href="<?= $appUrl ?>/admin/subscriptions" class="btn-link">Gérer les abonnements</a></p>

<div class="panel" style="margin-top: 1.5rem;">
    <div class="panel-header">
        <h3>Derniers établissements ajoutés</h3>
        <a href="<?= $appUrl ?>/admin/hotels" class="btn-link">Voir tous les hôtels</a>
    </div>
    <div class="table-container">
        <table class="data-table">
            <thead><tr><th>Nom</th><th>Adresse</th><th>Date d'ajout</th><th>Statut</th></tr></thead>
            <tbody>
                <?php foreach($latestHotels as $h): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($h['name']) ?></strong></td>
                        <td><?= htmlspecialchars($h['address']) ?></td>
                        <td><?= date('d/m/Y', strtotime($h['created_at'])) ?></td>
                        <td>
                            <span class="room-status-badge <?= $h['is_active'] ? 'badge-available' : 'badge-occupied' ?>">
                                <?= $h['is_active'] ? 'Actif' : 'Inactif' ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
