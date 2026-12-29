<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/SignalementC.php';

$controller = new SignalementC();
extract($controller->adminList($utilisateurConnecte));

$currentPage = 'signalements';
$title = 'Gestion des signalements | VilleConnect Admin';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };

$prioClass = function ($p) {
    if ($p === 'Urgente') return 'sig-prio-urgente';
    if ($p === 'Faible') return 'sig-prio-faible';
    return 'sig-prio-normale';
};

$kpiColors = [
    1 => ['bg' => '#6c7a89', 'icon' => 'fa-clock'],
    2 => ['bg' => '#F39C12', 'icon' => 'fa-tools'],
    3 => ['bg' => '#2ECC71', 'icon' => 'fa-check-circle'],
];

$buildQuery = function (array $overrides = []) use ($filters, $sort, $page) {
    $params = [];
    if (!empty($filters['q'])) $params['q'] = $filters['q'];
    if (!empty($filters['statut_id'])) $params['statut'] = (int) $filters['statut_id'];
    if (!empty($filters['categorie_id'])) $params['categorie'] = (int) $filters['categorie_id'];
    if (!empty($filters['priorite'])) $params['priorite'] = $filters['priorite'];
    if ($sort !== 'recent') $params['sort'] = $sort;
    $params['page'] = $page;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '' || $v === 0) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return http_build_query($params);
};
$currentQs = $buildQuery();
$exportBaseQs = $buildQuery(['page' => null]);

ob_start();
?>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<link href="../../assets/css/signalements.css" rel="stylesheet">

<div class="sig-admin">
    <!-- En-tête Back Office -->
    <div class="sig-admin-hero d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="mb-1 text-white">Gestion des signalements</h2>
            <div class="small" style="color: #cfe3f1;">Suivi opérationnel, réponses municipales et modération</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="admin_signalements.php" class="btn btn-nav active">
                <i class="fa fa-list me-1"></i>Signalements
            </a>
            <a href="admin_stats.php" class="btn btn-nav">
                <i class="fa fa-chart-pie me-1"></i>Statistiques &amp; Carte
            </a>
            <a href="admin_categories.php" class="btn btn-nav">
                <i class="fa fa-tags me-1"></i>Catégories
            </a>
            <a href="admin_signalements_export.php?format=csv<?= $exportBaseQs !== '' ? '&' . $h($exportBaseQs) : '' ?>" class="btn btn-success btn-sm">
                <i class="fa fa-file-csv me-1"></i>CSV
            </a>
            <a href="admin_signalements_export.php?format=pdf<?= $exportBaseQs !== '' ? '&' . $h($exportBaseQs) : '' ?>" target="_blank" class="btn btn-light btn-sm">
                <i class="fa fa-file-pdf text-danger me-1"></i>PDF
            </a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $h($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= $h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <!-- Compteurs par statut -->
    <div class="row g-3 mb-4">
        <?php foreach ($compteurs as $c):
            $cid = (int) $c['id'];
            $kStyle = $kpiColors[$cid] ?? ['bg' => '#0B3C5D', 'icon' => 'fa-chart-bar'];
        ?>
            <div class="col-sm-6 col-lg-4">
                <a class="text-decoration-none text-dark" href="admin_signalements.php?statut=<?= $cid ?>">
                    <div class="card stat-card shadow-sm">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted small fw-semibold"><?= $h($c['nom']) ?></div>
                                <div class="fs-2 stat-number"><?= (int) $c['total'] ?></div>
                            </div>
                            <div class="sig-kpi-icon" style="background: <?= $h($kStyle['bg']) ?>;">
                                <i class="fa <?= $h($kStyle['icon']) ?>"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Carte rapide collapsible -->
    <div class="mb-3">
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#adminMapCollapse">
            <i class="fa fa-map-marked-alt me-1"></i>Afficher / masquer la carte des signalements (<?= count($mapPoints) ?> géolocalisés)
        </button>
    </div>
    <div class="collapse mb-4" id="adminMapCollapse">
        <div class="card shadow-sm p-3">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                <strong>Localisation des signalements par statut</strong>
                <div class="d-flex gap-1">
                    <span class="sig-badge sig-st-1">En attente</span>
                    <span class="sig-badge sig-st-2">En cours</span>
                    <span class="sig-badge sig-st-3">Résolu</span>
                </div>
            </div>
            <div id="sig-admin-map" class="sig-map-viewer"></div>
        </div>
    </div>

    <!-- Filtres et tri -->
    <form method="GET" action="admin_signalements.php" class="card shadow-sm border-0 p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Recherche</label>
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Titre, description, adresse..." value="<?= $h($filters['q']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Statut</label>
                <select name="statut" class="form-select form-select-sm">
                    <option value="0">Tous</option>
                    <?php foreach ($statuts as $st): ?>
                        <option value="<?= $h($st['id']) ?>" <?= (int) $filters['statut_id'] === (int) $st['id'] ? 'selected' : '' ?>><?= $h($st['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Catégorie</label>
                <select name="categorie" class="form-select form-select-sm">
                    <option value="0">Toutes</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $h($c['id']) ?>" <?= (int) $filters['categorie_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= $h($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Priorité</label>
                <select name="priorite" class="form-select form-select-sm">
                    <option value="">Toutes</option>
                    <?php foreach ($priorities as $p): ?>
                        <option value="<?= $h($p) ?>" <?= $filters['priorite'] === $p ? 'selected' : '' ?>><?= $h($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Trier par</label>
                <select name="sort" class="form-select form-select-sm">
                    <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récents</option>
                    <option value="priorite" <?= $sort === 'priorite' ? 'selected' : '' ?>>Priorité (Urgente d'abord)</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Plus de soutiens (Moi aussi)</option>
                    <option value="categorie" <?= $sort === 'categorie' ? 'selected' : '' ?>>Catégorie (A-Z)</option>
                </select>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                <small class="text-muted"><strong><?= (int) $totalItems ?></strong> signalement(s) trouvé(s)</small>
                <div class="d-flex gap-2">
                    <a href="admin_signalements.php" class="btn btn-outline-secondary btn-sm">Réinitialiser</a>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Filtrer</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Tableau moderne des signalements -->
    <div class="sig-table-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Photo</th>
                        <th>Signalement</th>
                        <th>Auteur</th>
                        <th>Catégorie &amp; Priorité</th>
                        <th class="text-center">Soutiens</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($signalements)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-5">Aucun signalement trouvé.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($signalements as $s):
                        $histList = $s['historique'] ?? [];
                        $isLocked = ((int) $s['statut_id'] === (int) $resoluId);
                        $curRank = $statutRanks[(int) $s['statut_id']] ?? (int) $s['statut_id'];
                    ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= (int) $s['id'] ?></td>
                            <td class="text-center">
                                <?php if (!empty($s['photo'])): ?>
                                    <img src="../../uploads/signalements/<?= $h($s['photo']) ?>"
                                         alt="Photo"
                                         class="sig-thumb-sm"
                                         data-bs-toggle="modal"
                                         data-bs-target="#adminPhotoModal"
                                         onclick="document.getElementById('adminPhotoModalImg').src=this.src;">
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= $h($s['titre']) ?></strong><br>
                                <small class="text-muted"><?= $h($s['description']) ?></small>
                                <?php if (!empty($s['adresse'])): ?>
                                    <br><small class="text-muted"><i class="fa fa-map-marker-alt text-danger me-1"></i><?= $h($s['adresse']) ?></small>
                                <?php endif; ?>
                                <?php if (!empty($s['reponse_admin'])): ?>
                                    <div class="mt-2 p-2 bg-light rounded small border-start border-3 border-success">
                                        <strong><i class="fa fa-landmark text-success me-1"></i>Réponse :</strong> <?= $h($s['reponse_admin']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= $h($s['auteur'] ?? 'Anonyme') ?></td>
                            <td>
                                <span class="sig-badge sig-cat mb-1"><?= $h($s['categorie_nom']) ?></span><br>
                                <span class="sig-badge <?= $prioClass($s['priorite'] ?? 'Normale') ?>"><?= $h($s['priorite'] ?? 'Normale') ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border rounded-pill px-2 py-1">
                                    <i class="fa fa-thumbs-up text-primary me-1"></i><?= (int) ($s['nb_soutiens'] ?? 0) ?>
                                </span>
                            </td>
                            <td class="small text-muted"><?= $h(date('d/m/Y H:i', strtotime($s['date_signalement']))) ?></td>
                            <td>
                                <span class="sig-badge sig-st-<?= (int) $s['statut_id'] ?>"><?= $h($s['statut_nom']) ?></span>
                                <div class="small text-muted mt-1"><?= count($histList) ?> étape(s)</div>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1">
                                    <?php if ($isLocked): ?>
                                        <span class="badge bg-secondary py-2 rounded-pill"><i class="fa fa-lock me-1"></i>Résolu (verrouillé)</span>
                                    <?php else: ?>
                                        <a href="admin_signalement_edit.php?id=<?= (int) $s['id'] ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fa fa-pen me-1"></i>Modifier
                                        </a>
                                        <button type="button"
                                                class="btn btn-primary btn-sm btn-edit-sig"
                                                data-bs-toggle="modal"
                                                data-bs-target="#traiterModal"
                                                data-id="<?= (int) $s['id'] ?>"
                                                data-titre="<?= $h($s['titre']) ?>"
                                                data-statut="<?= (int) $s['statut_id'] ?>"
                                                data-rank="<?= (int) $curRank ?>"
                                                data-reponse="<?= $h($s['reponse_admin'] ?? '') ?>"
                                                data-historique="<?= $h(json_encode($histList)) ?>">
                                            <i class="fa fa-edit me-1"></i>Traiter / Répondre
                                        </button>
                                    <?php endif; ?>
                                    <form method="POST" action="admin_signalements.php" class="m-0" onsubmit="return confirm('Supprimer ce signalement ?');">
                                        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                        <input type="hidden" name="return_query" value="<?= $h($currentQs) ?>">
                                        <input type="hidden" name="delete_id" value="<?= (int) $s['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm w-100">
                                            <i class="fa fa-trash me-1"></i>Supprimer
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Pagination admin" class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="admin_signalements.php?<?= $h($buildQuery(['page' => max(1, $page - 1)])) ?>">Précédent</a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="admin_signalements.php?<?= $h($buildQuery(['page' => $i])) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="admin_signalements.php?<?= $h($buildQuery(['page' => min($totalPages, $page + 1)])) ?>">Suivant</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<!-- Modal : Traiter / changer le statut + répondre au citoyen + voir l'historique -->
<div class="modal fade" id="traiterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-3">
            <form method="POST" action="admin_signalements.php">
                <div class="modal-header">
                    <h5 class="modal-title" id="traiterModalTitle">Traiter le signalement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="return_query" value="<?= $h($currentQs) ?>">
                    <input type="hidden" name="update_id" id="modalUpdateId" value="">

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label for="modalNewStatut" class="form-label fw-bold">Nouveau statut</label>
                            <select name="new_statut" id="modalNewStatut" class="form-select">
                                <?php foreach ($statuts as $st): ?>
                                    <option value="<?= (int) $st['id'] ?>" data-rank="<?= (int) ($statutRanks[(int) $st['id']] ?? $st['id']) ?>"><?= $h($st['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Le statut avance uniquement (En attente &rarr; En cours &rarr; Résolu).</small>
                        </div>
                        <div class="col-md-7">
                            <label for="modalCommentaire" class="form-label fw-bold">Note dans l'historique (optionnel)</label>
                            <input type="text" name="commentaire_historique" id="modalCommentaire" class="form-control" maxlength="255" placeholder="Ex : Équipe technique envoyée sur place">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="modalReponseAdmin" class="form-label fw-bold">Réponse de la municipalité (visible par le citoyen)</label>
                        <textarea name="reponse_admin" id="modalReponseAdmin" rows="3" class="form-control" placeholder="Message officiel affiché sous le signalement..."></textarea>
                    </div>

                    <div class="border-top pt-3">
                        <h6 class="fw-bold mb-2"><i class="fa fa-history me-1"></i>Historique des statuts</h6>
                        <ul id="modalHistoriqueList" class="list-unstyled small bg-light rounded p-2 mb-0"></ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Enregistrer et notifier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal photo -->
<div class="modal fade" id="adminPhotoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-3 overflow-hidden">
            <div class="modal-body p-2 text-center bg-dark">
                <img id="adminPhotoModalImg" src="" alt="Photo agrandie" class="img-fluid rounded">
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="../../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var adminMap = null;
    var mapPoints = <?= json_encode($mapPoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    var mapCollapse = document.getElementById('adminMapCollapse');
    if (mapCollapse) {
        mapCollapse.addEventListener('shown.bs.collapse', function () {
            if (!adminMap) {
                adminMap = SigModule.initLeafletViewer('sig-admin-map', mapPoints);
            } else {
                adminMap.invalidateSize();
            }
        });
    }

    document.querySelectorAll('.btn-edit-sig').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('modalUpdateId').value = btn.getAttribute('data-id');
            document.getElementById('traiterModalTitle').textContent = 'Traiter : ' + btn.getAttribute('data-titre');
            var statutSelect = document.getElementById('modalNewStatut');
            statutSelect.value = btn.getAttribute('data-statut');
            var curRank = parseInt(btn.getAttribute('data-rank') || '1', 10);
            Array.from(statutSelect.options).forEach(function (opt) {
                var r = parseInt(opt.getAttribute('data-rank') || '1', 10);
                opt.disabled = (r < curRank);
            });
            document.getElementById('modalReponseAdmin').value = btn.getAttribute('data-reponse') || '';
            document.getElementById('modalCommentaire').value = '';

            var listEl = document.getElementById('modalHistoriqueList');
            listEl.innerHTML = '';
            var items = [];
            try { items = JSON.parse(btn.getAttribute('data-historique') || '[]'); } catch (e) {}
            if (!items.length) {
                var emptyLi = document.createElement('li');
                emptyLi.className = 'text-muted';
                emptyLi.textContent = 'Aucun historique enregistré.';
                listEl.appendChild(emptyLi);
                return;
            }
            items.forEach(function (h) {
                var li = document.createElement('li');
                li.className = 'mb-1';
                var txt = (h.date_changement || '') + ' : ';
                if (h.ancien_statut_nom) txt += h.ancien_statut_nom + ' -> ';
                txt += h.nouveau_statut_nom || '';
                if (h.commentaire) txt += ' (' + h.commentaire + ')';
                if (h.modifie_par_nom) txt += ' - ' + h.modifie_par_nom;
                li.textContent = txt;
                listEl.appendChild(li);
            });
        });
    });
});
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
