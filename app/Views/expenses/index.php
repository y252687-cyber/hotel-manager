<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>
<div class="page-header"><div><h1>Dépenses</h1></div></div>
<?php if(!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

<div class="form-card" style="margin-bottom: 2rem;">
    <form method="POST" action="<?= $appUrl ?>/expenses">
        <?= $csrfField ?>
        <div class="form-row">
            <div class="form-group"><label>Date *</label><input type="date" name="expense_date" required value="<?= date('Y-m-d') ?>"></div>
            <div class="form-group"><label>Montant (FCFA) *</label><input type="number" name="amount" required min="0"></div>
        </div>
        <div class="form-group"><label>Catégorie *</label><input type="text" name="category" required placeholder="Ex: Électricité"></div>
        <div class="form-group"><label>Libellé *</label><input type="text" name="label" required placeholder="Ex: Facture CIE"></div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer la dépense</button></div>
    </form>
</div>

<div class="table-container">
    <table class="data-table">
        <thead><tr><th>Date</th><th>Catégorie</th><th>Libellé</th><th>Montant</th></tr></thead>
        <tbody>
            <?php if(empty($expenses)): ?><tr><td colspan="4" style="text-align:center;">Aucune dépense.</td></tr>
            <?php else: foreach($expenses as $e): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($e['expense_date'])) ?></td>
                    <td><?= htmlspecialchars($e['category']) ?></td>
                    <td><?= htmlspecialchars($e['label']) ?></td>
                    <td style="color:var(--hm-red)">-<?= number_format($e['amount'], 0, ',', ' ') ?> F</td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>