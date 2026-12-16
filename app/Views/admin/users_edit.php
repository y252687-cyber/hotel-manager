<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>
<div class="page-header">
    <div><h1>Modifier l'utilisateur</h1></div>
    <a href="<?= $appUrl ?>/admin/users" class="btn btn-secondary">Retour</a>
</div>

<div class="form-card" style="max-width: 700px;">
    <form method="POST" action="<?= $appUrl ?>/admin/users/<?= $user['id'] ?>/update">
        <?= $csrfField ?>
        
        <div class="form-row">
            <div class="form-group">
                <label>Prénom *</label>
                <input type="text" name="first_name" required value="<?= htmlspecialchars($user['first_name']) ?>">
            </div>
            <div class="form-group">
                <label>Nom *</label>
                <input type="text" name="last_name" required value="<?= htmlspecialchars($user['last_name']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" required value="<?= htmlspecialchars($user['email']) ?>">
        </div>

        <div class="form-group">
            <label>Nouveau mot de passe (laisser vide pour ne pas changer) — 10 caractères min., lettre + chiffre</label>
            <input type="password" name="password" minlength="10" placeholder="••••••••">
        </div>

        <div class="form-group">
            <label>Statut du compte</label>
            <select name="is_active">
                <option value="1" <?= (int) $user['is_active'] === 1 ? 'selected' : '' ?>>Actif</option>
                <option value="0" <?= (int) $user['is_active'] === 0 ? 'selected' : '' ?>>Désactivé</option>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Hôtel *</label>
                <select name="hotel_id" required>
                    <?php foreach($hotels as $h): ?>
                        <option value="<?= $h['id'] ?>" <?= $user['hotel_id'] == $h['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($h['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Rôle *</label>
                <select name="role_id" required>
                    <?php foreach($roles as $rl): ?>
                        <option value="<?= $rl['id'] ?>" <?= $user['role_id'] == $rl['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($rl['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <a href="<?= $appUrl ?>/admin/users" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </div>
    </form>
</div>