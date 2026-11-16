<?php
/** @var array $stay */
/** @var string $csrfField */
/** @var string|null $error */
$appUrl = \App\Core\Env::get('APP_URL');
?>

<div class="page-header">
    <div>
        <h1>Encaissement</h1>
        <p>Séjour en cours — Chambre <?= htmlspecialchars($stay['room_id']) ?></p>
    </div>
    <a href="<?= $appUrl ?>/stays" class="btn btn-secondary">Retour</a>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="form-card" style="max-width: 600px;">
    <form method="POST" action="<?= $appUrl ?>/stays/<?= (int) $stay['id'] ?>/pay">
        <?= $csrfField ?>
        
        <div class="form-group">
            <label>Montant à encaisser (FCFA) *</label>
            <input type="number" name="amount" required value="<?= (float) $stay['agreed_rate'] ?>" style="font-size: 1.25rem; font-weight: bold;">
        </div>

        <div class="form-group">
            <label>Moyen de paiement *</label>
            <select name="method" required>
                <option value="mobile_money">Mobile Money (Wave, Orange Money)</option>
                <option value="cash">Espèces</option>
                <option value="card">Carte Bancaire</option>
                <option value="transfer">Virement</option>
            </select>
        </div>

        <div class="form-actions" style="justify-content: space-between;">
            <a href="<?= $appUrl ?>/stays" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-primary">
                Valider et Imprimer le reçu
            </button>
        </div>
    </form>
</div>