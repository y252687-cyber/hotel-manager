<?php
/** @var array $stay */
/** @var string $csrfField */
/** @var string|null $error */
/** @var array|null $receipt */
$appUrl = \App\Core\Env::get('APP_URL');

$total = (float) $stay['agreed_rate'];
$paid = (float) ($stay['paid_amount'] ?? 0);
$balance = (float) ($stay['balance'] ?? 0);

// Sécurité : si le solde en base est faux (ex: 0 alors que non payé), on le recalcule
if ($balance <= 0 && $paid < $total) {
    $balance = $total - $paid;
}
?>
<div class="page-header">
    <div>
        <h1>Encaissement</h1>
        <p>Séjour en cours — Chambre <?= htmlspecialchars($stay['room_id']) ?></p>
    </div>
    <a href="<?= $appUrl ?>/stays" class="btn btn-secondary">Retour</a>
</div>

<?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<!-- Résumé du solde -->
<div class="panel" style="max-width: 600px; margin-bottom: 1.5rem; padding: 1.5rem; background: #f8fafc; border-left: 4px solid var(--hm-primary);">
    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
        <span style="color: var(--hm-text-muted);">Total dû :</span>
        <strong><?= number_format($total, 0, ',', ' ') ?> FCFA</strong>
    </div>
    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
        <span style="color: var(--hm-text-muted);">Déjà payé :</span>
        <strong style="color: var(--hm-green);"><?= number_format($paid, 0, ',', ' ') ?> FCFA</strong>
    </div>
    <div style="display: flex; justify-content: space-between; border-top: 1px dashed var(--hm-border); padding-top: 0.5rem; margin-top: 0.5rem;">
        <span style="font-weight: 600;">Reste à payer :</span>
        <strong style="color: <?= $balance > 0 ? 'var(--hm-red)' : 'var(--hm-green)' ?>; font-size: 1.1rem;">
            <?= number_format($balance, 0, ',', ' ') ?> FCFA
        </strong>
    </div>
    <div class="text-muted" style="font-size: 0.8rem; margin-top: 0.6rem;">
        Séjour : du <?= date('d/m/Y H:i', strtotime($stay['check_in_at'])) ?> au <?= date('d/m/Y H:i', strtotime($stay['planned_check_out'])) ?>
    </div>
</div>

<?php if (!empty($receipt)): ?>
    <div class="panel" style="max-width: 600px; margin-bottom: 1.5rem; padding: 1rem 1.25rem;">
        <strong>Reçu enregistré</strong>
        <div class="text-muted" style="margin: 0.25rem 0 0.5rem;">N° <?= htmlspecialchars($receipt['number']) ?></div>
        <a href="<?= $appUrl ?>/receipts/<?= (int) $receipt['id'] ?>/print" class="btn btn-secondary">Imprimer le reçu</a>
    </div>
<?php endif; ?>

<?php if ($balance > 0): ?>
<div class="form-card" style="max-width: 600px;">
    <form method="POST" action="<?= $appUrl ?>/stays/<?= (int) $stay['id'] ?>/pay">
        <?= $csrfField ?>

        <div class="form-group">
            <label>Montant à encaisser maintenant (FCFA) *</label>
            <input type="number" name="amount" required value="<?= $balance ?>" max="<?= max($balance, 1) ?>" min="1" style="font-size: 1.25rem; font-weight: bold;">
            <small style="color: var(--hm-text-muted);">Vous pouvez saisir un montant partiel (ex: 10000 sur 25000).</small>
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

        <div class="form-group">
            <label>Référence de transaction (Mobile Money / virement, optionnel)</label>
            <input type="text" name="reference" maxlength="100" placeholder="Ex: TXN123456789">
        </div>

        <div class="form-actions" style="justify-content: space-between; margin-top: 2rem;">
            <a href="<?= $appUrl ?>/stays" class="btn btn-secondary">Annuler</a>
            <button type="submit" class="btn btn-primary" style="display: flex; align-items: center; gap: 6px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                Encaisser
            </button>
        </div>
    </form>
</div>
<?php else: ?>
<div class="alert alert-success">Ce séjour est entièrement réglé — aucun montant dû.</div>
<?php endif; ?>
