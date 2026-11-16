<?php
/** @var string $action */
/** @var array $categories */
/** @var array|null $category */
/** @var string $csrfField */
/** @var string|null $error */
/** @var string|null $success */
$appUrl = \App\Core\Env::get('APP_URL');
?>

<?php if ($action === 'list'): ?>
    <!-- ========== LISTE ========== -->
    <div class="page-header">
        <div>
            <h1>Catégories de chambres</h1>
            <p>Gérez les types de chambres.</p>
        </div>
        <a href="<?= $appUrl ?>/categories/create" class="btn btn-primary">+ Nouvelle catégorie</a>
    </div>

    <?php if (!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <?php if (empty($categories)): ?>
        <div class="empty-state">
            <p>Aucune catégorie.</p>
            <a href="<?= $appUrl ?>/categories/create" class="btn btn-primary">Créer la première</a>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr><th>Nom</th><th>Description</th><th>Capacité</th><th>Tarif</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
                            <td><?= htmlspecialchars($c['description'] ?? '—') ?></td>
                            <td><?= (int) $c['capacity'] ?> pers.</td>
                            <td><?= number_format((float) $c['base_price'], 0, ',', ' ') ?> FCFA</td>
                            <td class="actions-cell">
                                <a href="<?= $appUrl ?>/categories/<?= (int) $c['id'] ?>/edit" class="btn-icon">Modifier</a>
                                <form method="POST" action="<?= $appUrl ?>/categories/<?= (int) $c['id'] ?>/delete" style="display:inline" onsubmit="return confirm('Supprimer ?');">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn-icon btn-danger">Suppr</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

<?php elseif ($action === 'create' || $action === 'edit'): 
    $isEdit = ($action === 'edit');
    $formAction = $isEdit ? $appUrl . '/categories/' . (int) $category['id'] . '/update' : $appUrl . '/categories';
    $title = $isEdit ? 'Modifier la catégorie' : 'Nouvelle catégorie';
?>
    <!-- ========== FORMULAIRE CREATE / EDIT ========== -->
    <div class="page-header">
        <div><h1><?= $title ?></h1></div>
        <a href="<?= $appUrl ?>/categories" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="form-card">
        <form method="POST" action="<?= $formAction ?>">
            <?= $csrfField ?>
            <div class="form-group">
                <label>Nom *</label>
                <input type="text" name="name" required value="<?= htmlspecialchars($category['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="3"><?= htmlspecialchars($category['description'] ?? '') ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Tarif (FCFA) *</label>
                    <input type="number" name="base_price" min="0" required value="<?= htmlspecialchars((string) ($category['base_price'] ?? '')) ?>">
                </div>
                <div class="form-group">
                    <label>Capacité *</label>
                    <input type="number" name="capacity" min="1" required value="<?= htmlspecialchars((string) ($category['capacity'] ?? 1)) ?>">
                </div>
            </div>
            <div class="form-actions">
                <a href="<?= $appUrl ?>/categories" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Mettre à jour' : 'Enregistrer' ?></button>
            </div>
        </form>
    </div>
<?php endif; ?>