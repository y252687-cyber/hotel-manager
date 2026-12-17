<?php
use App\Core\Session;
$appUrl = \App\Core\Env::get('APP_URL');
$newCredentials = Session::get('new_hotel_credentials');
if ($newCredentials) { Session::remove('new_hotel_credentials'); }
?>

<div class="page-header">
    <div>
        <h1>Gestion des Hôtels</h1>
        <p>Supervisez et administrez les établissements de votre plateforme.</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('hotelForm').style.display='block'">+ Ajouter un hôtel</button>
</div>

<?php if(!empty($success)): ?>
    <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($success) ?>, 'success'));</script>
<?php endif; ?>
<?php if(!empty($error)): ?>
    <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($error) ?>, 'error'));</script>
<?php endif; ?>

<!-- AFFICHAGE DES IDENTIFIANTS GÉNÉRÉS -->
<?php if ($newCredentials): ?>
    <div class="alert alert-info">
        <h3 style="margin-bottom: 0.4rem; font-size: 1.05rem;">Identifiants générés pour « <?= htmlspecialchars($newCredentials['hotel_name']) ?> »</h3>
        <p style="font-size: 0.9rem; margin-bottom: 1rem;">Transmettez ces identifiants au gestionnaire. Il devra changer son mot de passe à la première connexion.</p>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
            <div style="background: #fff; padding: 0.75rem 1rem; border-radius: 6px; border: 1px solid #c2d2e6; flex: 1; min-width: 200px;">
                <span class="kpi-label">Email</span>
                <div style="font-weight: 600; font-family: monospace;"><?= htmlspecialchars($newCredentials['email']) ?></div>
            </div>
            <div style="background: #fff; padding: 0.75rem 1rem; border-radius: 6px; border: 1px solid #c2d2e6; flex: 1; min-width: 200px;">
                <span class="kpi-label">Mot de passe temporaire</span>
                <div style="font-weight: 600; font-family: monospace;"><?= htmlspecialchars($newCredentials['password']) ?></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div id="hotelForm" style="display:none; margin-bottom: 2rem;">
    <div class="form-card" style="max-width: 100%;">
        <form method="POST" action="<?= $appUrl ?>/admin/hotels">
            <?= $csrfField ?>
            <h3 style="margin-bottom: 1rem;">Nouvel établissement</h3>
            <div class="form-row">
                <div class="form-group"><label>Nom de l'hôtel *</label><input type="text" name="name" required></div>
                <div class="form-group"><label>Téléphone *</label><input type="text" name="phone" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Email de contact *</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Adresse *</label><input type="text" name="address" required></div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('hotelForm').style.display='none'">Annuler</button>
                <button type="submit" class="btn btn-primary">Créer l'hôtel et générer les accès</button>
            </div>
        </form>
    </div>
</div>

<div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr);">
    <div class="kpi-card">
        <div class="kpi-content"><span class="kpi-label">Total Hôtels</span><strong class="kpi-value"><?= $stats['total'] ?></strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-content"><span class="kpi-label">Actifs</span><strong class="kpi-value text-success"><?= $stats['active'] ?></strong></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-content"><span class="kpi-label">Inactifs</span><strong class="kpi-value text-danger"><?= $stats['inactive'] ?></strong></div>
    </div>
</div>

<div class="table-container" style="padding: 1rem; margin-bottom: 1rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
    <form method="GET" action="<?= $appUrl ?>/admin/hotels" style="display: flex; gap: 1rem; flex: 1; flex-wrap: wrap;">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un hôtel..." style="padding: 0.55rem 0.7rem; border: 1px solid var(--hm-border); border-radius: 5px; flex: 1; min-width: 200px; font-family: inherit;">
        <select name="status" style="padding: 0.55rem 0.7rem; border: 1px solid var(--hm-border); border-radius: 5px; font-family: inherit;">
            <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Actifs</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactifs</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filtrer</button>
        <a href="<?= $appUrl ?>/admin/hotels" class="btn btn-secondary">Réinitialiser</a>
    </form>
</div>

<div class="table-container">
    <table class="data-table">
        <thead>
            <tr>
                <th>Établissement</th>
                <th>Localisation</th>
                <th>Coordonnées</th>
                <th>Utilisateurs</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($hotels)): ?>
                <tr><td colspan="6" style="text-align: center; padding: 2rem;">Aucun hôtel trouvé.</td></tr>
            <?php else: ?>
                <?php foreach($hotels as $h): ?>
                    <tr>
                        <td data-label="Établissement"><strong><?= htmlspecialchars($h['name']) ?></strong></td>
                        <td data-label="Localisation"><?= htmlspecialchars($h['address']) ?></td>
                        <td data-label="Coordonnées">
                            <div class="text-muted" style="font-size: 0.85rem;"><?= htmlspecialchars($h['phone']) ?></div>
                            <div class="text-muted" style="font-size: 0.85rem;"><?= htmlspecialchars($h['email']) ?></div>
                        </td>
                        <td data-label="Utilisateurs"><span class="room-status-badge badge-neutral"><?= $h['user_count'] ?> comptes</span></td>
                        <td data-label="Statut">
                            <span class="room-status-badge <?= $h['is_active'] ? 'badge-available' : 'badge-occupied' ?>">
                                <?= $h['is_active'] ? 'Actif' : 'Inactif' ?>
                            </span>
                        </td>
                        <td data-label="Actions" class="actions-cell" style="gap: 0.3rem;">
                            <a href="<?= $appUrl ?>/admin/hotels/<?= $h['id'] ?>/edit" class="btn-icon">Modifier</a>
                            
                            <form method="POST" action="<?= $appUrl ?>/admin/hotels/<?= $h['id'] ?>/toggle" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn-icon <?= $h['is_active'] ? 'btn-danger' : 'btn-success' ?>">
                                    <?= $h['is_active'] ? 'Désactiver' : 'Activer' ?>
                                </button>
                            </form>

                            <form method="POST" action="<?= $appUrl ?>/admin/hotels/<?= $h['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Supprimer cet hôtel ? Cette action est irréversible.');">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn-icon btn-danger">Suppr</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>