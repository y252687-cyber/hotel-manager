<?php
/** @var string $action */
/** @var array $clients */
/** @var array|null $client */
/** @var string $search */
/** @var string $csrfField */
/** @var string|null $error */
/** @var string|null $success */
$appUrl = \App\Core\Env::get('APP_URL');
?>

<?php if ($action === 'list'): ?>
    <div class="page-header">
        <div>
            <h1>Clients</h1>
            <p>Gérez la base de données de vos clients.</p>
        </div>
        <a href="<?= $appUrl ?>/clients/create" class="btn btn-primary">+ Nouveau client</a>
    </div>

    <?php if (!empty($success)): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="search-bar" style="margin-bottom: 1.5rem; max-width: 400px;">
        <form method="GET" action="<?= $appUrl ?>/clients">
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Rechercher un client..." style="width: 100%; padding: 0.75rem 1rem; border: 1.5px solid var(--hm-border); border-radius: 10px;">
        </form>
    </div>

    <?php if (empty($clients)): ?>
        <div class="empty-state">
            <p>Aucun client trouvé.</p>
            <a href="<?= $appUrl ?>/clients/create" class="btn btn-primary">Ajouter le premier client</a>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Téléphone</th>
                        <th>E-mail</th>
                        <th>Pièce d'identité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c): ?>
                        <tr>
                            <td data-label="Client"><strong><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></strong></td>
                            <td data-label="Téléphone"><?= htmlspecialchars($c['phone']) ?></td>
                            <td data-label="Email"><?= htmlspecialchars($c['email'] ?? '—') ?></td>
                            <td data-label="Pièce d'identité">
                                <?php if (!empty($c['id_document_type'])): ?>
                                    <?= htmlspecialchars($c['id_document_type']) ?> : <?= htmlspecialchars($c['id_document_number']) ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions" class="actions-cell">
                                <a href="<?= $appUrl ?>/clients/<?= (int) $c['id'] ?>/edit" class="btn-icon">Modifier</a>
                                <form method="POST" action="<?= $appUrl ?>/clients/<?= (int) $c['id'] ?>/delete" style="display:inline" onsubmit="return confirm('Supprimer ce client ?');">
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
    $formAction = $isEdit ? $appUrl . '/clients/' . (int) $client['id'] . '/update' : $appUrl . '/clients';
    $title = $isEdit ? 'Modifier le client' : 'Nouveau client';
?>
    <div class="page-header">
        <div><h1><?= $title ?></h1></div>
        <a href="<?= $appUrl ?>/clients" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="form-card">
        <form method="POST" action="<?= $formAction ?>">
            <?= $csrfField ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="first_name" required value="<?= htmlspecialchars($client['first_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="last_name" required value="<?= htmlspecialchars($client['last_name'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Téléphone *</label>
                    <input type="text" name="phone" required value="<?= htmlspecialchars($client['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>E-mail</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($client['email'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Type de pièce</label>
                    <select name="id_document_type">
                        <option value="">— Choisir —</option>
                        <option value="CNI" <?= (isset($client['id_document_type']) && $client['id_document_type'] === 'CNI') ? 'selected' : '' ?>>Carte Nationale d'Identité</option>
                        <option value="Passeport" <?= (isset($client['id_document_type']) && $client['id_document_type'] === 'Passeport') ? 'selected' : '' ?>>Passeport</option>
                        <option value="Permis" <?= (isset($client['id_document_type']) && $client['id_document_type'] === 'Permis') ? 'selected' : '' ?>>Permis de conduire</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Numéro de pièce</label>
                    <input type="text" name="id_document_number" value="<?= htmlspecialchars($client['id_document_number'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Adresse</label>
                <input type="text" name="address" value="<?= htmlspecialchars($client['address'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="2"><?= htmlspecialchars($client['notes'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <a href="<?= $appUrl ?>/clients" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Mettre à jour' : 'Enregistrer' ?></button>
            </div>
        </form>
    </div>
<?php endif; ?>