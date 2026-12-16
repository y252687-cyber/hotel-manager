<div class="auth-container">
    <div class="auth-right">
        <div class="auth-card">
            <div class="auth-card-header">
                <h2>Changer le mot de passe</h2>
                <p><?= !empty($forced) ? 'Vous devez définir un nouveau mot de passe pour continuer.' : 'Mettez à jour votre mot de passe.' ?></p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= \App\Core\Env::get('APP_URL') ?>/change-password">
                <?= $csrfField ?? \App\Core\Csrf::field() ?>
                <div class="form-group">
                    <label for="current_password">Mot de passe actuel</label>
                    <input type="password" name="current_password" id="current_password" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe</label>
                    <input type="password" name="new_password" id="new_password" required minlength="10" autocomplete="new-password">
                    <small>10 caractères minimum, avec au moins une lettre et un chiffre.</small>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirmer le nouveau mot de passe</label>
                    <input type="password" name="confirm_password" id="confirm_password" required minlength="10" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary btn-login">Enregistrer</button>
            </form>

            <form method="POST" action="<?= \App\Core\Env::get('APP_URL') ?>/logout" style="margin-top:1rem;text-align:center;">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-secondary">Se déconnecter</button>
            </form>
        </div>
    </div>
</div>
