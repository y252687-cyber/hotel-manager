<?php
$appUrl = \App\Core\Env::get('APP_URL');
?>

<?php if ($action === 'list'): ?>
    <div class="page-header">
        <div>
            <h1>Séjours en cours</h1>
            <p>Gérez les clients actuellement dans l'hôtel.</p>
        </div>
        <a href="<?= $appUrl ?>/stays/create" class="btn btn-primary">+ Nouveau séjour</a>
    </div>

    <?php if(!empty($success)): ?>
        <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($success) ?>, 'success'));</script>
    <?php endif; ?>
    <?php if(!empty($error)): ?>
        <script>document.addEventListener('DOMContentLoaded', () => showToast(<?= json_encode($error) ?>, 'error'));</script>
    <?php endif; ?>

    <div class="stay-stats" style="margin-bottom: 1.5rem; display: flex; gap: 1rem;">
        <div class="stat-chip" style="border-left: 3px solid var(--hm-primary); padding: 0.5rem 1rem; background: #fff; border-radius: 8px; font-size: 0.9rem;">
            Séjours actifs <strong><?= $stats['active_stays'] ?></strong>
        </div>
        <div class="stat-chip" style="border-left: 3px solid var(--hm-green); padding: 0.5rem 1rem; background: #fff; border-radius: 8px; font-size: 0.9rem;">
            Arrivées du jour <strong><?= $stats['arrivals_today'] ?></strong>
        </div>
        <div class="stat-chip" style="border-left: 3px solid var(--hm-orange); padding: 0.5rem 1rem; background: #fff; border-radius: 8px; font-size: 0.9rem;">
            Départs du jour <strong><?= $stats['departures_today'] ?></strong>
        </div>
    </div>

    <?php if (empty($stays)): ?>
        <div class="empty-state" style="padding: 4rem 2rem; background: var(--hm-white); border-radius: 14px; border: 1px dashed var(--hm-border); text-align: center;">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#CBD5E1" stroke-width="1.5" style="margin-bottom: 1rem;">
                <path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"></path>
            </svg>
            <h3 style="color: var(--hm-blue-night); margin-bottom: 0.5rem;">Aucun séjour en cours</h3>
            <p style="color: var(--hm-text-muted); margin-bottom: 1.5rem;">Les clients actuellement présents apparaîtront ici.</p>
            <a href="<?= $appUrl ?>/stays/create" class="btn btn-primary">Enregistrer un séjour</a>
        </div>
    <?php else: ?>
        <div class="rooms-grid" style="grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));">
            <?php foreach ($stays as $s): 
                $isPending = ($s['status'] === 'pending');
                $minutesLeft = (int) ($s['minutes_left'] ?? 0);
                $balance = (float) ($s['balance'] ?? 0);
                $paid = (float) ($s['paid_amount'] ?? 0);
                
                $badgeClass = 'badge-available';
                $badgeText = '';
                
                if ($isPending) {
                    $badgeClass = 'badge-cleaning';
                    $badgeText = "En attente de paiement";
                } else {
                    if ($s['type'] === 'day_pass') {
                        if ($minutesLeft <= 0) {
                            $badgeClass = 'badge-occupied'; $badgeText = "TEMPS ÉCOULÉ";
                        } elseif ($minutesLeft <= 15) {
                            $badgeClass = 'badge-cleaning'; $badgeText = "Bientôt fini";
                        } else {
                            $badgeText = $minutesLeft . " min restantes";
                        }
                    } else {
                        $badgeText = "Nuitée en cours";
                        if ($minutesLeft <= 0) {
                            $badgeClass = 'badge-occupied'; $badgeText = "DÉPASSÉ";
                        }
                    }
                }
            ?>
                <div class="room-card" style="border-left: 4px solid <?= $isPending ? 'var(--hm-orange)' : ($minutesLeft < 0 ? 'var(--hm-red)' : 'var(--hm-green)') ?>;">
                    <div class="room-card-header">
                        <strong class="room-number">Ch. <?= htmlspecialchars($s['room_number']) ?></strong>
                        <span class="room-status-badge <?= $badgeClass ?>"><?= $badgeText ?></span>
                    </div>
                    <div class="room-card-body">
                        <small style="font-weight: 600; color: var(--hm-blue-night);">
                            <?= $s['is_anonymous'] ? 'Client Anonyme' : htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?>
                        </small>
                        <small>Arrivée : <?= date('d/m H:i', strtotime($s['check_in_at'])) ?></small>
                        <small>Sortie prévue : <?= date('d/m H:i', strtotime($s['planned_check_out'])) ?></small>
                    </div>
                    
                    <!-- Affichage du solde -->
                    <div style="background: #f8fafc; padding: 0.75rem; border-radius: 8px; margin: 0 1rem 1rem;">
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.25rem;">
                            <span style="color: var(--hm-text-muted);">Total :</span>
                            <strong><?= number_format((float) $s['agreed_rate'], 0, ',', ' ') ?> F</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.25rem;">
                            <span style="color: var(--hm-text-muted);">Payé :</span>
                            <strong style="color: var(--hm-green);"><?= number_format($paid, 0, ',', ' ') ?> F</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem; border-top: 1px dashed var(--hm-border); padding-top: 0.25rem;">
                            <span style="font-weight: 600;">Reste :</span>
                            <strong style="color: <?= $balance > 0 ? 'var(--hm-red)' : 'var(--hm-green)' ?>;"><?= number_format($balance, 0, ',', ' ') ?> F</strong>
                        </div>
                    </div>
                    
                    <div class="room-card-actions" style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <?php if ($isPending): ?>
                            <a href="<?= $appUrl ?>/stays/<?= (int) $s['id'] ?>/pay" class="btn btn-primary" style="width: 100%;">Encaisser pour démarrer</a>
                            <form method="POST" action="<?= $appUrl ?>/stays/<?= (int) $s['id'] ?>/cancel" onsubmit="return confirm('Annuler ce séjour en attente ?');">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="btn btn-secondary" style="width: 100%;">Annuler le séjour</button>
                            </form>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary" onclick="openExtendModal(<?= (int) $s['id'] ?>, <?= (float) ($s['room_price_per_hour'] ?? 0) ?>, <?= (float) ($s['room_price_per_night'] ?? 0) ?>)" style="width: 100%;">Prolonger</button>
                            <div style="display: flex; gap: 0.5rem; width: 100%;">
                                <?php if ($balance > 0): ?>
                                    <a href="<?= $appUrl ?>/stays/<?= (int) $s['id'] ?>/pay" class="btn btn-primary" style="flex: 1;">Encaisser extra</a>
                                <?php endif; ?>
                                <form method="POST" action="<?= $appUrl ?>/stays/<?= (int) $s['id'] ?>/checkout" style="flex: 1;" onsubmit="return confirm('Clôturer ce séjour ?');">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn" style="width: 100%; background: var(--hm-red); color: white;">Sortie</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Modale de prolongation -->
        <div id="extendModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(16,24,40,0.5); z-index:2000; align-items:center; justify-content:center;">
            <div style="background:white; padding:1.5rem; border-radius:8px; max-width:420px; width:92%;">
                <h3 style="margin-bottom:1rem;">Prolonger le séjour</h3>
                <p class="text-muted" style="margin-bottom:1rem;">Le client est déjà dans la chambre : la prolongation est calculée au tarif de la chambre et réglée selon votre forfait.</p>
                <form method="POST" id="extendForm" action="">
                    <?= \App\Core\Csrf::field() ?>
                    <div class="form-group">
                        <label>Unité de prolongation</label>
                        <select name="unit" id="extendUnit">
                            <option value="hours">Heures supplémentaires</option>
                            <option value="days">Nuitée(s) / jour(s)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantité</label>
                        <input type="number" name="qty" id="extendQty" value="1" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Montant de la prolongation</label>
                        <div id="extendAmountDisplay" style="font-weight:700; font-size:1.1rem; color:var(--hm-blue-night);">—</div>
                    </div>
                    <?php if (!empty($canExtendBilling)): ?>
                    <div class="form-group">
                        <label>Moyen de paiement (encaissement immédiat)</label>
                        <select name="method" required>
                            <option value="cash">Espèces</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="transfer">Virement</option>
                            <option value="card">Carte bancaire</option>
                            <option value="other">Autre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Référence (optionnel)</label>
                        <input type="text" name="reference" maxlength="100" placeholder="N° de transaction, reçu…">
                    </div>
                    <?php else: ?>
                    <p class="text-muted" style="margin-bottom:1rem;">Ce montant sera ajouté au solde du séjour et réglé par le client au départ.</p>
                    <?php endif; ?>
                    <div class="form-actions" style="margin-top:1rem; padding-top:1rem;">
                        <button type="button" class="btn btn-secondary" onclick="closeExtendModal()">Annuler</button>
                        <button type="submit" class="btn btn-primary">Valider la prolongation</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            let extendPriceHour = 0;
            let extendPriceNight = 0;
            function extendCompute() {
                const unit = document.getElementById('extendUnit').value;
                const qty = parseInt(document.getElementById('extendQty').value || '1', 10) || 0;
                let amount = 0;
                if (unit === 'days') {
                    amount = qty * (extendPriceNight > 0 ? extendPriceNight : 24 * extendPriceHour);
                } else {
                    amount = qty * extendPriceHour;
                }
                const disp = document.getElementById('extendAmountDisplay');
                disp.textContent = amount > 0
                    ? amount.toLocaleString('fr-FR') + ' FCFA'
                    : 'Tarif non configuré pour cette chambre';
                disp.style.color = amount > 0 ? 'var(--hm-blue-night)' : 'var(--hm-red)';
                return amount;
            }
            function openExtendModal(id, priceHour, priceNight) {
                extendPriceHour = priceHour || 0;
                extendPriceNight = priceNight || 0;
                document.getElementById('extendForm').action = '<?= $appUrl ?>/stays/' + id + '/extend';
                document.getElementById('extendModal').style.display = 'flex';
                document.getElementById('extendQty').value = 1;
                document.getElementById('extendUnit').value = 'hours';
                extendCompute();
            }
            document.addEventListener('DOMContentLoaded', function () {
                ['extendUnit', 'extendQty'].forEach(function (id) {
                    const el = document.getElementById(id);
                    if (el) el.addEventListener('input', extendCompute);
                });
            });
            function closeExtendModal() {
                document.getElementById('extendModal').style.display = 'none';
            }
        </script>
    <?php endif; ?>

<?php elseif ($action === 'create'): ?>
    <div class="page-header">
        <div><h1>Nouveau Séjour</h1></div>
        <a href="<?= $appUrl ?>/stays" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="form-card" style="max-width: 800px;">
        <form method="POST" action="<?= $appUrl ?>/stays" id="stayForm">
            <?= $csrfField ?>
            <div class="form-group">
                <label>Type de séjour</label>
                <select name="type" id="stayType" required>
                    <option value="day_pass">Passage (Heures)</option>
                    <option value="night">Nuitée / Journée</option>
                </select>
            </div>
            <div class="form-group" id="anonymousGroup">
                <label><input type="checkbox" name="is_anonymous" value="1" checked> Passage Anonyme</label>
            </div>
            <div class="form-group" id="clientGroup" style="display: none;">
                <label style="display: flex; justify-content: space-between; align-items: center;">
                    Client existant *
                    <button type="button" class="btn btn-secondary" onclick="openClientModal()" style="font-size: 0.75rem; padding: 0.2rem 0.5rem; margin-left: 10px;">
                        + Nouveau client
                    </button>
                </label>
                <select name="client_id" id="clientSelect">
                    <option value="">— Choisir un client —</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int) $c['id'] ?>">
                            <?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?>
                            <?= !empty($c['phone']) ? ' — ' . htmlspecialchars($c['phone']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Chambre disponible</label>
                <select name="room_id" id="roomSelect" required>
                    <option value="">— Choisir une chambre —</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" data-hour="<?= $r['base_rate'] ?? $r['price_per_hour'] ?? 0 ?>" data-night="<?= $r['base_rate'] ?? $r['price_per_night'] ?? 0 ?>">
                            <?= htmlspecialchars($r['number']) ?> - <?= htmlspecialchars($r['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row" id="durationGroup">
                <div class="form-group">
                    <label>Durée (Heures)</label>
                    <input type="number" name="duration_hours" id="durationHours" value="2" min="1">
                </div>
            </div>
            <div class="form-group">
                <label>Montant à encaisser (FCFA)</label>
                <input type="number" name="agreed_rate" id="agreedRate" required placeholder="Prix total">
            </div>
            <div class="form-actions">
                <a href="<?= $appUrl ?>/stays" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer le séjour</button>
            </div>
        </form>
    </div>

    <!-- Modale de création rapide de client -->
    <div id="clientModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center;">
        <div style="background:white; padding:2rem; border-radius:14px; max-width:500px; width:90%;">
            <h3 style="margin-bottom:1rem;">Nouveau Client</h3>
            <form id="quickClientForm">
                <?= $csrfField ?>
                <div class="form-group">
                    <label>Prénom *</label>
                    <input type="text" name="first_name" id="qc_first_name" required>
                </div>
                <div class="form-group">
                    <label>Nom *</label>
                    <input type="text" name="last_name" id="qc_last_name" required>
                </div>
                <div class="form-group">
                    <label>Téléphone *</label>
                    <input type="text" name="phone" id="qc_phone" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="qc_email">
                </div>
                <div class="form-actions" style="margin-top:1.5rem; padding-top:1rem;">
                    <button type="button" class="btn btn-secondary" onclick="closeClientModal()">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="qc_submit">Créer le client</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const typeSelect = document.getElementById('stayType');
            const anonCheckbox = document.querySelector('input[name="is_anonymous"]');
            const clientSelect = document.getElementById('clientSelect');
            const roomSelect = document.getElementById('roomSelect');
            const durationHours = document.getElementById('durationHours');
            const agreedRate = document.getElementById('agreedRate');
            const durationGroup = document.getElementById('durationGroup');
            const clientGroup = document.getElementById('clientGroup');

            typeSelect.addEventListener('change', function() {
                durationGroup.style.display = this.value === 'night' ? 'none' : 'block';
                updatePrice();
            });
            anonCheckbox.addEventListener('change', function() {
                clientGroup.style.display = this.checked ? 'none' : 'block';
                if (this.checked) clientSelect.value = '';
            });

            function updatePrice() {
                const opt = roomSelect.options[roomSelect.selectedIndex];
                if (!opt.value) return;
                const priceHour = parseFloat(opt.dataset.hour || 0);
                const priceNight = parseFloat(opt.dataset.night || 0);
                const hours = parseInt(durationHours.value || 1);
                agreedRate.value = typeSelect.value === 'day_pass' ? (priceHour * hours) : priceNight;
            }
            roomSelect.addEventListener('change', updatePrice);
            durationHours.addEventListener('input', updatePrice);

            // --- Gestion de la modale Client ---
            window.openClientModal = function() {
                document.getElementById('clientModal').style.display = 'flex';
                document.getElementById('quickClientForm').reset();
            };
            window.closeClientModal = function() {
                document.getElementById('clientModal').style.display = 'none';
            };

            document.getElementById('quickClientForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const btn = document.getElementById('qc_submit');
                btn.disabled = true;
                btn.textContent = 'Création...';

                const formData = new FormData(this);

                fetch('<?= $appUrl ?>/clients', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(async (res) => {
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.error || 'Erreur lors de la création');
                    
                    const select = document.getElementById('clientSelect');
                    const opt = document.createElement('option');
                    opt.value = data.id;
                    opt.text = data.name + (data.phone ? ' — ' + data.phone : '');
                    select.add(opt);
                    select.value = data.id;

                    closeClientModal();
                    if (typeof showToast === 'function') {
                        showToast('Client créé avec succès !', 'success');
                    } else {
                        alert('Client créé avec succès !');
                    }
                })
                .catch(err => {
                    if (typeof showToast === 'function') {
                        showToast(err.message, 'error');
                    } else {
                        alert(err.message);
                    }
                })
                .finally(() => {
                    btn.disabled = false;
                    btn.textContent = 'Créer le client';
                });
            });
        });
    </script>
<?php endif; ?>