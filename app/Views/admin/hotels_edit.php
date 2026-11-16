<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>
<div class="page-header">
    <div><h1 style="color: #101D35;">Modifier l'hôtel</h1></div>
    <a href="<?= $appUrl ?>/admin/hotels" class="btn btn-secondary">Retour</a>
</div>

<div class="form-card" style="max-width: 700px;">
    <form method="POST" action="<?= $appUrl ?>/admin/hotels/<?= $hotel['id'] ?>/update">
        <?= $csrfField ?>
        <div class="form-row">
            <div class="form-group">
                <label>Nom de l'hôtel *</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($hotel['name']) ?>">
            </div>
            <div class="form-group">
                <label>Téléphone *</label>
                <input type="text" name="phone" required value="<?= htmlspecialchars($hotel['phone']) ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($hotel['email']) ?>">
            </div>
            <div class="form-group">
                <label>Adresse *</label>
                <input type="text" name="address" required value="<?= htmlspecialchars($hotel['address']) ?>">
            </div>
        </div>
        <div class="form-actions">
            <a href="<?= $appUrl ?>/admin/hotels" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-primary" style="background: #2563EB;">Enregistrer les modifications</button>
        </div>
    </form>
</div>