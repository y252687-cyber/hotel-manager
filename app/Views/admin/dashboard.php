<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>

<div class="page-header" style="margin-bottom: 2rem;">
    <div>
        <h1 style="color: #101D35; font-size: 1.75rem;">Vue Globale</h1>
        <p style="color: #64748B; font-size: 1rem;">Aperçu de l'activité sur l'ensemble de la plateforme.</p>
    </div>
</div>

<div class="kpi-grid">
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-icon" style="background: #EFF6FF; color: #2563EB;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label" style="color: #64748B;">Total Hôtels</span>
            <strong class="kpi-value" style="color: #101D35;"><?= $totalHotels ?></strong>
        </div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-icon" style="background: #ECFDF5; color: #059669;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label" style="color: #64748B;">Hôtels Actifs</span>
            <strong class="kpi-value" style="color: #101D35;"><?= $activeHotels ?></strong>
        </div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-icon" style="background: #FEF3C7; color: #F59E0B;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label" style="color: #64748B;">Utilisateurs</span>
            <strong class="kpi-value" style="color: #101D35;"><?= $totalUsers ?></strong>
        </div>
    </div>
    <div class="kpi-card" style="background: #fff; border: 1px solid #E2E8F0;">
        <div class="kpi-icon" style="background: #F3E8FF; color: #8B5CF6;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label" style="color: #64748B;">Chambres Total</span>
            <strong class="kpi-value" style="color: #101D35;"><?= $totalRooms ?></strong>
        </div>
    </div>
</div>

<div class="kpi-grid" style="margin-top: 1.5rem;">
    <div class="kpi-card" style="background:#fff;border:1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color:#64748B;">Revenu mensuel récurrent</span><strong class="kpi-value" style="color:#059669;"><?= number_format($saasMrr ?? 0, 0, ',', ' ') ?> FCFA</strong></div>
    </div>
    <div class="kpi-card" style="background:#fff;border:1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color:#64748B;">Essais en cours</span><strong class="kpi-value" style="color:#101D35;"><?= (int) ($saasTrials ?? 0) ?></strong></div>
    </div>
    <div class="kpi-card" style="background:#fff;border:1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color:#64748B;">Impayés (grâce)</span><strong class="kpi-value" style="color:#D97706;"><?= (int) ($saasPastDue ?? 0) ?></strong></div>
    </div>
    <div class="kpi-card" style="background:#fff;border:1px solid #E2E8F0;">
        <div class="kpi-content"><span class="kpi-label" style="color:#64748B;">Expirent sous 7 jours</span><strong class="kpi-value" style="color:#DC2626;"><?= (int) ($saasExpiring ?? 0) ?></strong></div>
    </div>
</div>
<p style="margin-top:.75rem;"><a href="<?= $appUrl ?>/admin/subscriptions" class="btn-link">Gérer les abonnements →</a></p>

<div class="panel" style="margin-top: 2rem;">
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