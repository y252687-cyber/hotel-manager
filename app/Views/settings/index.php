<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>
<div class="page-header"><div><h1>Paramètres de l'Hôtel</h1></div></div>
<?php if(!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="form-card">
    <form method="POST" action="<?= $appUrl ?>/settings">
        <?= $csrfField ?>
        <div class="form-group"><label>Nom *</label><input type="text" name="name" required value="<?= htmlspecialchars($hotel['name']) ?>"></div>
        <div class="form-row">
            <div class="form-group"><label>Téléphone *</label><input type="text" name="phone" required value="<?= htmlspecialchars($hotel['phone']) ?>"></div>
            <div class="form-group"><label>Email *</label><input type="email" name="email" required value="<?= htmlspecialchars($hotel['email']) ?>"></div>
        </div>
        <div class="form-group"><label>Adresse *</label><input type="text" name="address" required value="<?= htmlspecialchars($hotel['address']) ?>"></div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>
</div>