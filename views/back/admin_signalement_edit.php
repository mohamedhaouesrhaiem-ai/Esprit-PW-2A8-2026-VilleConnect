<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/SignalementC.php';

$controller = new SignalementC();
extract($controller->adminEdit($utilisateurConnecte));

$currentPage = 'signalements';
$title = 'Modifier un signalement | VilleConnect Admin';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
ob_start();
?>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<link href="../../assets/css/signalements.css" rel="stylesheet">

<div class="sig-admin">
    <div class="sig-admin-hero d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="mb-1 text-white">Modifier le signalement #<?= (int) $signalement['id'] ?></h2>
            <div class="small" style="color: #cfe3f1;">Édition complète &amp; mise à jour du statut</div>
        </div>
        <a href="admin_signalements.php" class="btn btn-nav">
            <i class="fa fa-arrow-left me-1"></i>Retour aux signalements
        </a>
    </div>

    <?php if ($isLocked): ?>
        <div class="alert alert-warning shadow-sm">
            <i class="fa fa-lock me-1"></i>
            <strong>Signalement verrouillé :</strong> ce signalement est déjà au statut <strong>Résolu</strong> et ne peut plus être modifié.
        </div>
    <?php else: ?>
        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-danger shadow-sm"><?= $h($errors['general']) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 sig-form-card">
            <div class="card-body p-4">
                <form id="sig-admin-edit-form" method="POST" action="admin_signalement_edit.php?id=<?= (int) $signalement['id'] ?>" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $signalement['id'] ?>">
                    <input type="hidden" id="sig_lat" name="latitude" value="<?= $h($old['latitude']) ?>">
                    <input type="hidden" id="sig_lng" name="longitude" value="<?= $h($old['longitude']) ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="titre" class="form-label fw-semibold small">Titre</label>
                            <input type="text" id="titre" name="titre" maxlength="255"
                                   class="form-control <?= isset($errors['titre']) ? 'is-invalid' : '' ?>"
                                   value="<?= $h($old['titre']) ?>">
                            <?php if (isset($errors['titre'])): ?>
                                <div class="invalid-feedback"><?= $h($errors['titre']) ?></div>
                            <?php endif; ?>
                            <div id="sig-suggest-hint" class="sig-suggest-box"></div>
                        </div>

                        <div class="col-md-3">
                            <label for="categorie_id" class="form-label fw-semibold small">Catégorie</label>
                            <select id="categorie_id" name="categorie_id"
                                    class="form-select <?= isset($errors['categorie_id']) ? 'is-invalid' : '' ?>">
                                <option value="">-- Choisir --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $h($c['id']) ?>" <?= (string) $old['categorie_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                                        <?= $h($c['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['categorie_id'])): ?>
                                <div class="invalid-feedback"><?= $h($errors['categorie_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3">
                            <label for="priorite" class="form-label fw-semibold small">Priorité</label>
                            <select id="priorite" name="priorite"
                                    class="form-select <?= isset($errors['priorite']) ? 'is-invalid' : '' ?>">
                                <?php foreach ($priorities as $p): ?>
                                    <option value="<?= $h($p) ?>" <?= $old['priorite'] === $p ? 'selected' : '' ?>><?= $h($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['priorite'])): ?>
                                <div class="invalid-feedback"><?= $h($errors['priorite']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="adresse" class="form-label fw-semibold small">Adresse</label>
                            <input type="text" id="adresse" name="adresse" maxlength="255"
                                   class="form-control <?= isset($errors['adresse']) ? 'is-invalid' : '' ?>"
                                   value="<?= $h($old['adresse']) ?>">
                            <?php if (isset($errors['adresse'])): ?>
                                <div class="invalid-feedback"><?= $h($errors['adresse']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3">
                            <label for="statut_id" class="form-label fw-semibold small">Statut (progression uniquement)</label>
                            <select id="statut_id" name="statut_id"
                                    class="form-select <?= isset($errors['statut_id']) ? 'is-invalid' : '' ?>">
                                <?php foreach ($statuts as $st):
                                    $rank = $statutRanks[(int) $st['id']] ?? (int) $st['id'];
                                    $disabled = ($rank < $currentRank);
                                ?>
                                    <option value="<?= (int) $st['id'] ?>"
                                            <?= (string) $old['statut_id'] === (string) $st['id'] ? 'selected' : '' ?>
                                            <?= $disabled ? 'disabled' : '' ?>>
                                        <?= $h($st['nom']) ?><?= $disabled ? ' (bloqué)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['statut_id'])): ?>
                                <div class="invalid-feedback"><?= $h($errors['statut_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3">
                            <label for="commentaire_historique" class="form-label fw-semibold small">Note d'historique</label>
                            <input type="text" id="commentaire_historique" name="commentaire_historique" class="form-control" maxlength="255"
                                   value="<?= $h($old['commentaire_historique']) ?>" placeholder="Ex : Mise à jour admin">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold small">Description</label>
                        <textarea id="description" name="description" rows="4"
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= $h($old['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback"><?= $h($errors['description']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="reponse_admin" class="form-label fw-semibold small">Réponse de la municipalité</label>
                        <textarea id="reponse_admin" name="reponse_admin" rows="3" class="form-control"
                                  placeholder="Message officiel affiché au citoyen..."><?= $h($old['reponse_admin']) ?></textarea>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold small mb-0">Position sur la carte</label>
                                <div class="d-flex gap-1">
                                    <button type="button" id="btn-geo" class="btn btn-outline-primary btn-sm py-0 px-2">Ma position</button>
                                    <button type="button" id="btn-clear-geo" class="btn btn-outline-secondary btn-sm py-0 px-2">Effacer</button>
                                </div>
                            </div>
                            <div id="sig-map-picker" class="sig-map-picker"></div>
                            <small id="sig-coords-label" class="text-muted d-block mt-1">Cliquez sur la carte pour déplacer le marqueur.</small>
                            <?php if (isset($errors['coords'])): ?>
                                <div class="text-danger small mt-1"><?= $h($errors['coords']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="photo" class="form-label fw-semibold small">Photo (JPG ou PNG, max 2 Mo)</label>
                            <div class="sig-upload-zone">
                                <?php if (!empty($signalement['photo'])): ?>
                                    <div class="mb-2">
                                        <img src="../../uploads/signalements/<?= $h($signalement['photo']) ?>" alt="Photo actuelle" class="sig-photo-thumb" style="max-height:150px;">
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="supprimer_photo" name="supprimer_photo" value="1">
                                            <label class="form-check-label small" for="supprimer_photo">Supprimer la photo actuelle</label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" id="photo" name="photo" accept="image/jpeg,image/png"
                                       class="form-control form-control-sm <?= isset($errors['photo']) ? 'is-invalid' : '' ?>">
                                <?php if (isset($errors['photo'])): ?>
                                    <div class="invalid-feedback"><?= $h($errors['photo']) ?></div>
                                <?php endif; ?>
                                <div id="photo-client-error" class="text-danger small mt-1" style="display:none;"></div>
                                <div id="photo-preview-wrap" class="mt-2" style="display:none;">
                                    <img id="photo-preview-img" src="" alt="Aperçu" class="sig-photo-thumb" style="max-height:140px;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success px-4">Enregistrer les modifications</button>
                        <a href="admin_signalements.php" class="btn btn-outline-secondary px-4">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="../../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    SigModule.initCategorySuggester('titre', 'description', 'categorie_id', 'sig-suggest-hint');
    SigModule.initPhotoPreview('photo', 'photo-preview-wrap', 'photo-preview-img', 'photo-client-error');
    SigModule.initLeafletPicker('sig-map-picker', 'sig_lat', 'sig_lng', 'sig-coords-label', 'btn-geo', 'btn-clear-geo');
    SigModule.initSignalementFormValidation('#sig-admin-edit-form');
});
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
