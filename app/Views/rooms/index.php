<?php
/** @var string $action */
/** @var array $rooms */
/** @var array $stats */
/** @var array $categories */
/** @var array $statuses */
/** @var array|null $room */
/** @var string $csrfField */
/** @var string|null $error */
/** @var string|null $success */
$appUrl = \App\Core\Env::get('APP_URL');

$statusLabels = [
    'available'   => 'Disponible',
    'occupied'    => 'Occupée',
    'cleaning'    => 'Nettoyage',
    'maintenance' => 'Maintenance',
];
?>

<?php if ($action === 'list'): ?>
    <div class="page-header">
        <div>
            <h1>Chambres</h1>
            <p>Vue d'ensemble et gestion des chambres.</p>
        </div>
        <div style="display: flex; gap: 0.5rem; width: 100%;">
            <a href="<?= $appUrl ?>/categories" class="btn btn-secondary" style="flex: 1;">Catégories</a>
            <a href="<?= $appUrl ?>/rooms/create" class="btn btn-primary" style="flex: 1;">+ Nouvelle chambre</a>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($success) ?>, 'success'));</script>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($error) ?>, 'error'));</script>
    <?php endif; ?>

    <!-- STATISTIQUES (Visibles sur mobile) -->
    <div class="room-stats" style="overflow-x: auto; white-space: nowrap; display: flex; gap: 0.5rem; padding-bottom: 0.5rem;">
        <div class="stat-chip" style="border-left: 3px solid var(--hm-primary);"><strong><?= (int) ($stats['total'] ?? 0) ?></strong> Total</div>
        <div class="stat-chip" style="border-left: 3px solid var(--hm-green);"><strong><?= (int) ($stats['available'] ?? 0) ?></strong> Dispo</div>
        <div class="stat-chip" style="border-left: 3px solid var(--hm-red);"><strong><?= (int) ($stats['occupied'] ?? 0) ?></strong> Occupées</div>
        <div class="stat-chip" style="border-left: 3px solid var(--hm-orange);"><strong><?= (int) ($stats['cleaning'] ?? 0) ?></strong> Nettoyage</div>
        <div class="stat-chip" style="border-left: 3px solid var(--hm-purple);"><strong><?= (int) ($stats['maintenance'] ?? 0) ?></strong> Maint.</div>
    </div>

    <!-- FILTRES (Scroll horizontal) -->
    <div class="room-filters" style="overflow-x: auto; white-space: nowrap; display: flex; gap: 0.5rem; padding-bottom: 0.5rem; margin-bottom: 1rem;">
        <button class="filter-btn active" data-filter="all" style="flex-shrink: 0;">Toutes</button>
        <button class="filter-btn" data-filter="available" style="flex-shrink: 0;">Disponibles</button>
        <button class="filter-btn" data-filter="occupied" style="flex-shrink: 0;">Occupées</button>
        <button class="filter-btn" data-filter="cleaning" style="flex-shrink: 0;">Nettoyage</button>
        <button class="filter-btn" data-filter="maintenance" style="flex-shrink: 0;">Maintenance</button>
    </div>

    <?php if (empty($rooms)): ?>
        <div class="empty-state" style="grid-column: 1 / -1; background: #fff; border: 1px dashed #E2E8F0; text-align: center; padding: 3rem 1rem;">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5" style="margin-bottom: 1rem;">
                <path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path>
            </svg>
            <h3 style="color: #102440; margin-bottom: 0.5rem;">Aucune chambre enregistrée</h3>
            <p style="color: #64748B; margin-bottom: 1.5rem;">Commencez par ajouter votre première chambre.</p>
            <a href="<?= $appUrl ?>/rooms/create" class="btn btn-primary">+ Ajouter une chambre</a>
        </div>
    <?php else: ?>
        <div class="rooms-grid" id="roomsGrid">
            <?php foreach ($rooms as $rm): ?>
                <div class="room-card room-<?= htmlspecialchars($rm['status']) ?>" data-status="<?= htmlspecialchars($rm['status']) ?>">
                    <div class="room-card-header">
                        <strong class="room-number">Ch. <?= htmlspecialchars($rm['number']) ?></strong>
                        <span class="room-status-badge badge-<?= htmlspecialchars($rm['status']) ?>">
                            <?= $statusLabels[$rm['status']] ?? $rm['status'] ?>
                        </span>
                    </div>
                    <div class="room-card-body">
                        <small><strong>Catégorie :</strong> <?= htmlspecialchars($rm['category_name']) ?></small>
                        <div style="display: flex; justify-content: space-between; margin-top: 0.5rem;">
                            <small style="color: #64748B;">Passage</small>
                            <small style="font-weight: 700; color: #102440;"><?= number_format((float) $rm['price_per_hour'], 0, ',', ' ') ?> F/h</small>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <small style="color: #64748B;">Nuitée</small>
                            <small style="font-weight: 700; color: #102440;"><?= number_format((float) $rm['price_per_night'], 0, ',', ' ') ?> F</small>
                        </div>
                    </div>
                    
                    <!-- ACTIONS COMPACTES -->
                    <div class="room-card-actions">
                        <?php if ($rm['status'] === 'available'): ?>
                            <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/status" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?>
                                <input type="hidden" name="status" value="maintenance">
                                <button type="submit" class="btn-icon" style="color: var(--hm-purple);">Maintenance</button>
                            </form>
                        <?php elseif ($rm['status'] === 'cleaning' || $rm['status'] === 'maintenance'): ?>
                            <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/status" style="display:inline;">
                                <?= \App\Core\Csrf::field() ?>
                                <input type="hidden" name="status" value="available">
                                <button type="submit" class="btn-icon" style="color: var(--hm-green);">Rendre dispo</button>
                            </form>
                        <?php endif; ?>
                        
                        <a href="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/edit" class="btn-icon">Modifier</a>
                        
                        <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Supprimer cette chambre ?');">
                            <?= \App\Core\Csrf::field() ?>
                            <button type="submit" class="btn-icon btn-danger" title="Supprimer">Suppr</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <script src="<?= $appUrl ?>/assets/js/modules/rooms.js"></script>

<?php elseif ($action === 'create' || $action === 'edit'): 
    $isEdit = ($action === 'edit');
    $formAction = $isEdit ? $appUrl . '/rooms/' . (int) $room['id'] . '/update' : $appUrl . '/rooms';
    $title = $isEdit ? 'Modifier la chambre' : 'Nouvelle chambre';
?>
    <div class="page-header">
        <div><h1><?= $title ?></h1></div>
        <a href="<?= $appUrl ?>/rooms" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="form-card" style="max-width: 700px;">
        <form method="POST" action="<?= $formAction ?>">
            <?= $csrfField ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Numéro de chambre *</label>
                    <input type="text" name="number" required value="<?= htmlspecialchars($room['number'] ?? '') ?>" placeholder="Ex: 101">
                </div>
                <div class="form-group">
                    <label>Étage</label>
                    <input type="number" name="floor" value="<?= htmlspecialchars((string) ($room['floor'] ?? '')) ?>" placeholder="Ex: 1">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label style="display: flex; justify-content: space-between; align-items: center;">
                        Catégorie *
                        <a href="<?= $appUrl ?>/categories/create" target="_blank" style="font-size: 0.8rem; color: var(--hm-primary); text-decoration: none;">+ Nouvelle catégorie</a>
                    </label>
                    <select name="category_id" required>
                        <option value="">— Choisir une catégorie —</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (isset($room['category_id']) && (int) $room['category_id'] === (int) $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Statut *</label>
                    <select name="status" required>
                        <?php foreach ($statuses as $st): ?>
                            <option value="<?= $st ?>" <?= (isset($room['status']) && $room['status'] === $st) ? 'selected' : '' ?>>
                                <?= $statusLabels[$st] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Prix Passage / Heure (FCFA)</label>
                    <input type="number" name="price_per_hour" min="0" value="<?= htmlspecialchars((string) ($room['price_per_hour'] ?? 0)) ?>">
                </div>
                <div class="form-group">
                    <label>Prix Nuitée / Journée (FCFA) *</label>
                    <input type="number" name="price_per_night" min="0" required value="<?= htmlspecialchars((string) ($room['price_per_night'] ?? 0)) ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="2"><?= htmlspecialchars($room['notes'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <a href="<?= $appUrl ?>/rooms" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Mettre à jour' : 'Enregistrer' ?></button>
            </div>
        </form>
    </div>
<?php endif; ?>