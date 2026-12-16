<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>
<div class="page-header">
    <div><h1>Réservations</h1><p>Gérez les arrivées à venir.</p></div>
    <button class="btn btn-primary" onclick="document.getElementById('resForm').style.display='block'">+ Nouvelle Réservation</button>
</div>
<?php if(!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div id="resForm" style="display:none; margin-bottom: 2rem;">
    <div class="form-card">
        <form method="POST" action="<?= $appUrl ?>/reservations">
            <?= $csrfField ?>
            <div class="form-row">
                <div class="form-group"><label>Client *</label>
                    <select name="client_id" required><option value="">— Choisir —</option><?php foreach($clients as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['first_name'].' '.$c['last_name']) ?></option><?php endforeach; ?></select>
                </div>
                <div class="form-group"><label>Chambre *</label>
                    <select name="room_id" required><option value="">— Choisir —</option><?php foreach($rooms as $rm): ?><option value="<?= $rm['id'] ?>"><?= htmlspecialchars($rm['number']) ?></option><?php endforeach; ?></select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Arrivée *</label><input type="date" name="check_in" required></div>
                <div class="form-group"><label>Départ *</label><input type="date" name="check_out" required></div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Réserver</button></div>
        </form>
    </div>
</div>

<div class="table-container">
    <table class="data-table">
        <thead><tr><th>Client</th><th>Chambre</th><th>Arrivée</th><th>Départ</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
            <?php if(empty($reservations)): ?><tr><td colspan="6" style="text-align:center;">Aucune réservation.</td></tr>
            <?php else: foreach($reservations as $r): ?>
                <tr>
                    <td data-label="Client"><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></td>
                    <td data-label="Chambre"><strong><?= htmlspecialchars($r['room_number']) ?></strong></td>
                    <td data-label="Arrivée"><?= date('d/m/Y', strtotime($r['check_in_planned'])) ?></td>
                    <td data-label="Départ"><?= date('d/m/Y', strtotime($r['check_out_planned'])) ?></td>
                    <td data-label="Statut"><span class="room-status-badge badge-available"><?= htmlspecialchars($r['status']) ?></span></td>
                    <td data-label="Actions" class="actions-cell">
                        <?php if ($r['status'] === 'confirmed'): ?>
                            <form method="POST" action="<?= $appUrl ?>/reservations/<?= $r['id'] ?>/checkin" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn-icon" style="background:#E0F5EE; color:var(--hm-green);">Check-in</button>
                            </form>
                            <form method="POST" action="<?= $appUrl ?>/reservations/<?= (int) $r['id'] ?>/cancel" style="display:inline;" onsubmit="return confirm('Annuler cette réservation ?');">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn-icon btn-danger">Annuler</button>
                            </form>
                        <?php else: ?>
                            <span style="color:var(--hm-text-muted); font-size:0.8rem;">Terminé</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>