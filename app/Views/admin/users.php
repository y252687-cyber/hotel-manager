<?php 
use App\Core\Auth;
$appUrl = \App\Core\Env::get('APP_URL'); 
$isSuperAdmin = $isSuperAdmin ?? false;
?>

<div class="page-header">
    <div><h1>Gestion des Utilisateurs</h1></div>
    <button class="btn btn-primary" onclick="document.getElementById('userForm').style.display='block'">+ Nouvel Utilisateur</button>
</div>

<?php if(!empty($success)): ?>
    <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($success) ?>, 'success'));</script>
<?php endif; ?>
<?php if(!empty($error)): ?>
    <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($error) ?>, 'error'));</script>
<?php endif; ?>

<div id="userForm" style="display:none; margin-bottom: 2rem;">
    <div class="form-card" style="max-width: 100%;">
        <form method="POST" action="<?= $appUrl ?>/admin/users">
            <?= $csrfField ?>
            <h3 style="margin-bottom: 1rem; color: #101D35;">Nouvel utilisateur</h3>
            <div class="form-row">
                <div class="form-group"><label>Prénom *</label><input type="text" name="first_name" required></div>
                <div class="form-group"><label>Nom *</label><input type="text" name="last_name" required></div>
            </div>
            <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Mot de passe * (10 car. min., lettre + chiffre — l'utilisateur devra le changer)</label><input type="password" name="password" required minlength="10"></div>
            <div class="form-row">
                <?php if ($isSuperAdmin): ?>
                <div class="form-group">
                    <label>Hôtel *</label>
                    <select name="hotel_id" required>
                        <?php foreach($hotels as $h): ?><option value="<?= $h['id'] ?>"><?= htmlspecialchars($h['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <?php else: ?>
                    <input type="hidden" name="hotel_id" value="<?= Auth::hotelId() ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Rôle *</label>
                    <select name="role_id" required>
                        <?php foreach($roles as $rl): ?><option value="<?= $rl['id'] ?>"><?= htmlspecialchars($rl['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Créer l'utilisateur</button></div>
        </form>
    </div>
</div>

<div class="table-container">
    <table class="data-table">
        <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Hôtel</th><th>Actions</th></tr></thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="5" style="text-align: center; padding: 2rem;">Aucun utilisateur trouvé.</td></tr>
            <?php else: ?>
                <?php foreach($users as $u): ?>
                    <tr>
                        <td data-label="Nom"><strong><?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?></strong></td>
                        <td data-label="Email"><?= htmlspecialchars($u['email']) ?></td>
                        <td data-label="Rôle"><span class="room-status-badge badge-cleaning"><?= htmlspecialchars($u['role_name']) ?></span></td>
                        <td data-label="Hôtel"><?= htmlspecialchars($u['hotel_name'] ?? '—') ?></td>
                        <td data-label="Actions" class="actions-cell">
                            <a href="<?= $appUrl ?>/admin/users/<?= $u['id'] ?>/edit" class="btn-icon">Modifier</a>
                            <?php if ($u['id'] != Auth::id()): ?>
                                <form method="POST" action="<?= $appUrl ?>/admin/users/<?= $u['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Supprimer cet utilisateur ?');">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn-icon btn-danger">Suppr</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>