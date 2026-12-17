<?php
/** @var float $todayRevenue */
/** @var int $totalRooms */
/** @var int $occupiedRooms */
/** @var int $availableRooms */
/** @var int $clientsPresent */
/** @var array $activeStays */
/** @var array $upcomingReservations */
/** @var array $recentPayments */
/** @var array $recentReceipts */
$appUrl = \App\Core\Env::get('APP_URL');

$activeStays = $activeStays ?? [];
$upcomingReservations = $upcomingReservations ?? [];
$recentPayments = $recentPayments ?? [];
$recentReceipts = $recentReceipts ?? [];

$activeStaysCount = $activeStaysCount ?? count($activeStays);
$arrivalsToday = $arrivalsToday ?? $stats['arrivals_today'] ?? 0;
$departuresToday = $departuresToday ?? $stats['departures_today'] ?? 0;
?>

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
        <div class="kpi-icon kpi-icon-slate">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path></svg>
        </div>
        <div class="kpi-content">
            <span class="kpi-label">Chambres libres</span>
            <strong class="kpi-value"><?= $availableRooms ?></strong>
        </div>
    </div>
</div>

<div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr);">
    <div class="panel stat-panel acc-blue">
        <div class="stat-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
        </div>
        <div>
            <div class="stat-panel-label">Séjours actifs</div>
            <div class="stat-panel-value"><?= $activeStaysCount ?></div>
        </div>
    </div>

    <div class="panel stat-panel acc-green">
        <div class="stat-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
        </div>
        <div>
            <div class="stat-panel-label">Arrivées du jour</div>
            <div class="stat-panel-value"><?= $arrivalsToday ?></div>
        </div>
    </div>

    <div class="panel stat-panel acc-amber">
        <div class="stat-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
        </div>
        <div>
            <div class="stat-panel-label">Départs du jour</div>
            <div class="stat-panel-value"><?= $departuresToday ?></div>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="panel">
        <div class="panel-header">
            <h3>Séjours en cours</h3>
            <a href="<?= $appUrl ?>/stays" class="btn-link">Voir tout</a>
        </div>
        <?php if (empty($activeStays)): ?>
            <p class="text-muted">Aucun client pour le moment.</p>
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
            <p class="text-muted">Aucune réservation planifiée.</p>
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

<div class="panel">
    <div class="panel-header">
        <h3>Dernières transactions</h3>
        <a href="<?= $appUrl ?>/payments" class="btn-link">Voir tout</a>
    </div>
    <?php if (empty($recentPayments)): ?>
        <p class="text-muted">Aucun paiement enregistré.</p>
    <?php else: ?>
        <?php foreach ($recentPayments as $pay): ?>
            <div class="transaction-row">
                <div>
                    <div class="tx-title">Chambre <?= htmlspecialchars($pay['room_number'] ?? '—') ?></div>
                    <div class="tx-meta"><?= date('d/m/Y · H:i', strtotime($pay['paid_at'])) ?></div>
                </div>
                <div class="tx-side">
                    <div class="tx-amount">+<?= number_format($pay['amount'], 0, ',', ' ') ?> F</div>
                    <div class="tx-method"><?= htmlspecialchars($pay['method_label']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="panel" style="margin-top: 1.25rem;">
    <div class="panel-header">
        <h3>Derniers reçus archivés</h3>
        <a href="<?= $appUrl ?>/payments" class="btn-link">Voir tout</a>
    </div>
    <?php if (empty($recentReceipts)): ?>
        <p class="text-muted">Aucun reçu pour le moment.</p>
    <?php else: ?>
        <?php foreach ($recentReceipts as $receipt): ?>
            <div class="transaction-row">
                <div>
                    <div class="tx-title"><?= htmlspecialchars($receipt['number']) ?></div>
                    <div class="tx-meta">
                        Émis par <?= htmlspecialchars($receipt['first_name'] . ' ' . $receipt['last_name']) ?> le <?= date('d/m/Y à H:i', strtotime($receipt['issued_at'])) ?>
                    </div>
                </div>
                <div class="tx-side">
                    <div class="tx-amount-dark"><?= number_format($receipt['total_amount'], 0, ',', ' ') ?> F</div>
                    <a href="<?= $appUrl ?>/receipts/<?= $receipt['id'] ?>/print" target="_blank" class="btn-link">Réimprimer</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
