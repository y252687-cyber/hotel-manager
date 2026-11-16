<?php
/** @var float $todayRevenue */
/** @var int $totalRooms */
/** @var int $occupiedRooms */
/** @var int $availableRooms */
/** @var int $clientsPresent */
/** @var array $activeStays */
/** @var array $upcomingReservations */
/** @var array $recentPayments */
$appUrl = \App\Core\Env::get('APP_URL');
?>

<!-- 1. CARTES STATISTIQUES -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-blue">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Recettes du jour</span>
            <strong class="kpi-value"><?= number_format($todayRevenue, 0, ',', ' ') ?> FCFA</strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-orange">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Chambres occupées</span>
            <strong class="kpi-value"><?= $occupiedRooms ?> / <?= $totalRooms ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-green">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Clients présents</span>
            <strong class="kpi-value"><?= $clientsPresent ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon kpi-icon-purple">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Chambres libres</span>
            <strong class="kpi-value"><?= $availableRooms ?></strong>
        </div>
    </div>
</div>

<!-- 2. GRILLE D'INFORMATIONS -->
<div class="dashboard-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">

    <div class="panel">
        <div class="panel-header">
            <h3>Séjours en cours</h3>
            <a href="<?= $appUrl ?>/stays" class="btn-link">Voir tout</a>
        </div>
        <?php if (empty($activeStays)): ?>
            <p class="text-muted" style="padding: 1rem 0;">Aucun client pour le moment.</p>
        <?php else: ?>
            <div class="table-container">
                <table class="data-table">
                    <thead><tr><th>Chambre</th><th>Client</th><th>Sortie prévue</th></tr></thead>
                    <tbody>
                        <?php foreach ($activeStays as $stay): ?>
                            <tr>
                                <td data-label="Chambre"><strong><?= htmlspecialchars($stay['room_number']) ?></strong></td>
                                <td data-label="Client">
                                    <?php if ($stay['is_anonymous']): ?>
                                        <em>Anonyme</em>
                                    <?php else: ?>
                                        <?= htmlspecialchars($stay['first_name'] . ' ' . $stay['last_name']) ?>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Sortie"><?= date('d/m H:i', strtotime($stay['planned_check_out'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <div class="panel-header">
            <h3>Arrivées à venir</h3>
            <a href="<?= $appUrl ?>/reservations" class="btn-link">Voir tout</a>
        </div>
        <?php if (empty($upcomingReservations)): ?>
            <p class="text-muted" style="padding: 1rem 0;">Aucune réservation planifiée.</p>
        <?php else: ?>
            <div class="table-container">
                <table class="data-table">
                    <thead><tr><th>Chambre</th><th>Client</th><th>Arrivée</th></tr></thead>
                    <tbody>
                        <?php foreach ($upcomingReservations as $res): ?>
                            <tr>
                                <td data-label="Chambre"><strong><?= htmlspecialchars($res['room_number']) ?></strong></td>
                                <td data-label="Client"><?= htmlspecialchars($res['first_name'] . ' ' . $res['last_name']) ?></td>
                                <td data-label="Arrivée"><?= date('d/m/Y', strtotime($res['check_in_planned'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- 3. DERNIÈRES TRANSACTIONS -->
<div class="panel">
    <div class="panel-header">
        <h3>Dernières transactions</h3>
        <a href="<?= $appUrl ?>/payments" class="btn-link">Voir tout</a>
    </div>
    <?php if (empty($recentPayments)): ?>
        <p class="text-muted" style="padding: 1rem 0;">Aucun paiement enregistré.</p>
    <?php else: ?>
        <div class="table-container" style="background: transparent; border: none;">
            <?php foreach ($recentPayments as $pay): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 0; border-bottom: 1px solid var(--hm-border);">
                    <div>
                        <div style="font-weight: 700; color: var(--hm-blue-night); font-size: 1.1rem;">Chambre <?= htmlspecialchars($pay['room_number'] ?? '—') ?></div>
                        <div style="font-size: 0.8rem; color: var(--hm-text-muted);">
                            <?= date('d/m/Y · H:i', strtotime($pay['paid_at'])) ?>
                        </div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-weight: 800; color: var(--hm-green); font-size: 1.1rem;">+<?= number_format($pay['amount'], 0, ',', ' ') ?> F</div>
                        <div style="font-size: 0.75rem; color: var(--hm-text-muted); text-transform: uppercase;">
                            <?= htmlspecialchars($pay['method_label']) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>