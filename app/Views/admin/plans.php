<?php $appUrl = \App\Core\Env::get('APP_URL'); ?>
<div class="page-header">
    <div>
        <h1>Forfaits SaaS</h1>
        <p>Tarifs et limites appliquées aux hôtels. Laissez une limite vide = illimitée.</p>
    </div>
    <a href="<?= $appUrl ?>/admin/subscriptions" class="btn btn-secondary">Abonnements</a>
</div>

<?php if (!empty($success)): ?><script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($success) ?>, 'success'));</script><?php endif; ?>
<?php if (!empty($error)): ?><script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($error) ?>, 'error'));</script><?php endif; ?>

<div class="table-container">
    <table class="data-table">
        <thead><tr><th>Code</th><th>Nom</th><th>Description</th><th>Prix / mois</th><th>Prix / an</th><th>Max chambres</th><th>Max utilisateurs</th><th>Fonctionnalités</th><th>Ordre</th><th>Actif</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($plans as $p): ?>
            <form method="POST" action="<?= $appUrl ?>/admin/plans/<?= (int) $p['id'] ?>/update">
            <tr>
                <?= $csrfField ?>
                <td data-label="Code"><code><?= htmlspecialchars($p['code']) ?></code></td>
                <td data-label="Nom"><input type="text" name="name" required maxlength="100" value="<?= htmlspecialchars($p['name']) ?>" style="width:130px;"></td>
                <td data-label="Description"><input type="text" name="description" maxlength="255" value="<?= htmlspecialchars($p['description'] ?? '') ?>" style="width:180px;"></td>
                <td data-label="Prix / mois"><input type="number" name="price_monthly" min="0" step="1" required value="<?= htmlspecialchars((string) (float) $p['price_monthly']) ?>" style="width:110px;"></td>
                <td data-label="Prix / an"><input type="number" name="price_yearly" min="0" step="1" value="<?= $p['price_yearly'] !== null ? htmlspecialchars((string) (float) $p['price_yearly']) : '' ?>" placeholder="—" style="width:110px;"></td>
                <td data-label="Max chambres"><input type="number" name="max_rooms" min="1" value="<?= $p['max_rooms'] !== null ? (int) $p['max_rooms'] : '' ?>" placeholder="Illimité" style="width:100px;"></td>
                <td data-label="Max utilisateurs"><input type="number" name="max_users" min="1" value="<?= $p['max_users'] !== null ? (int) $p['max_users'] : '' ?>" placeholder="Illimité" style="width:110px;"></td>
                <td data-label="Fonctionnalités">
                    <?php $feats = json_decode((string) ($p['features'] ?? '[]'), true) ?: []; ?>
                    <?php foreach (\App\Core\Subscription::FEATURES as $fkey => $flabel): ?>
                        <label style="display:flex; gap:.35rem; align-items:center; font-size:.8rem; margin:.15rem 0; white-space:nowrap;"><input type="checkbox" name="features[]" value="<?= $fkey ?>" <?= in_array($fkey, $feats, true) ? 'checked' : '' ?>> <?= htmlspecialchars($flabel) ?></label>
                    <?php endforeach; ?>
                </td>
                <td data-label="Ordre"><input type="number" name="sort_order" value="<?= (int) $p['sort_order'] ?>" style="width:70px;"></td>
                <td data-label="Actif"><input type="checkbox" name="is_active" value="1" <?= (int) $p['is_active'] === 1 ? 'checked' : '' ?>></td>
                <td data-label="Action"><button type="submit" class="btn btn-primary">Enregistrer</button></td>
            </tr>
            </form>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="text-muted" style="font-size:.85rem; margin-top:.6rem;">Les changements de tarif s'appliquent aux prochaines activations/renouvellements. Les abonnements en cours conservent leurs dates.</p>
