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
            <?php if (\App\Core\Permission::can('categories.manage')): ?>
                <a href="<?= $appUrl ?>/categories" class="btn btn-secondary" style="flex: 1;">Catégories</a>
            <?php endif; ?>
            <?php if (\App\Core\Permission::can('rooms.create')): ?>
                <a href="<?= $appUrl ?>/rooms/create" class="btn btn-primary" style="flex: 1;">+ Nouvelle chambre</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($success) ?>, 'success'));</script>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($error) ?>, 'error'));</script>
    <?php endif; ?>

    <!-- KPI CARDS -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
        <div class="panel stat-panel acc-blue">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path></svg>
            </div>
            <div>
                <div class="stat-panel-label">Total</div>
                <div class="stat-panel-value"><?= (int) ($stats['total'] ?? 0) ?></div>
            </div>
        </div>

        <div class="panel stat-panel acc-green">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
            </div>
            <div>
                <div class="stat-panel-label">Disponibles</div>
                <div class="stat-panel-value"><?= (int) ($stats['available'] ?? 0) ?></div>
            </div>
        </div>

        <div class="panel stat-panel acc-red">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            </div>
            <div>
                <div class="stat-panel-label">Occupées</div>
                <div class="stat-panel-value"><?= (int) ($stats['occupied'] ?? 0) ?></div>
            </div>
        </div>

        <div class="panel stat-panel acc-amber">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"></path><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"></path><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
            </div>
            <div>
                <div class="stat-panel-label">Nettoyage</div>
                <div class="stat-panel-value"><?= (int) ($stats['cleaning'] ?? 0) ?></div>
            </div>
        </div>

        <div class="panel stat-panel acc-slate">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
            </div>
            <div>
                <div class="stat-panel-label">Maintenance</div>
                <div class="stat-panel-value"><?= (int) ($stats['maintenance'] ?? 0) ?></div>
            </div>
        </div>
    </div>

    <div class="room-filters">
        <button class="filter-btn active" data-filter="all">Toutes</button>
        <button class="filter-btn" data-filter="available">Disponibles</button>
        <button class="filter-btn" data-filter="occupied">Occupées</button>
        <button class="filter-btn" data-filter="cleaning">Nettoyage</button>
        <button class="filter-btn" data-filter="maintenance">Maintenance</button>
    </div>

    <?php if (empty($rooms)): ?>
        <div class="empty-state">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin-bottom: 1rem;">
                <path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path>
            </svg>
            <h3>Aucune chambre enregistrée</h3>
            <p>Commencez par ajouter votre première chambre.</p>
            <?php if (\App\Core\Permission::can('rooms.create')): ?>
                <a href="<?= $appUrl ?>/rooms/create" class="btn btn-primary">+ Ajouter une chambre</a>
            <?php endif; ?>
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
                        <div class="price-line">
                            <small>Passage</small>
                            <small class="price-value"><?= number_format((float) $rm['price_per_hour'], 0, ',', ' ') ?> F/h</small>
                        </div>
                        <div class="price-line">
                            <small>Nuitée</small>
                            <small class="price-value"><?= number_format((float) $rm['price_per_night'], 0, ',', ' ') ?> F</small>
                        </div>
                    </div>
                    
                    <!-- ACTIONS -->
                    <div class="room-card-actions">
                        <!-- 1. Actions pour la Réceptionniste (Statut rapide) -->
                        <?php if (\App\Core\Permission::can('rooms.edit') && !\App\Core\Permission::can('rooms.create')): ?>
                            <?php if ($rm['status'] === 'available'): ?>
                                <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/status" style="display:inline;">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="status" value="occupied">
                                    <button type="submit" class="btn-icon" style="color: var(--hm-red);">Occuper</button>
                                </form>
                                <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/status" style="display:inline;">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="status" value="maintenance">
                                    <button type="submit" class="btn-icon" style="color: var(--hm-purple);">Maintenance</button>
                                </form>
                            <?php elseif ($rm['status'] === 'occupied'): ?>
                                <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/status" style="display:inline;">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="status" value="cleaning">
                                    <button type="submit" class="btn-icon" style="color: var(--hm-orange);">Mettre en ménage</button>
                                </form>
                            <?php elseif ($rm['status'] === 'cleaning' || $rm['status'] === 'maintenance'): ?>
                                <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/status" style="display:inline;">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="status" value="available">
                                    <button type="submit" class="btn-icon" style="color: var(--hm-green);">Rendre dispo</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>

                        <!-- 2. Actions pour le Gestionnaire (Modifier / Supprimer) -->
                        <?php if (\App\Core\Permission::can('rooms.create')): ?>
                            <a href="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/edit" class="btn-icon">Modifier</a>
                            <form method="POST" action="<?= $appUrl ?>/rooms/<?= (int) $rm['id'] ?>/delete" style="display:inline;" onsubmit="return confirm('Supprimer cette chambre ?');">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn-icon btn-danger">Suppr</button>
                            </form>
                        <?php endif; ?>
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
                        <?php if (\App\Core\Permission::can('categories.manage')): ?>
                            <a href="<?= $appUrl ?>/categories/create" target="_blank" style="font-size: 0.8rem; color: var(--hm-primary); text-decoration: none;">+ Nouvelle catégorie</a>
                        <?php endif; ?>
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