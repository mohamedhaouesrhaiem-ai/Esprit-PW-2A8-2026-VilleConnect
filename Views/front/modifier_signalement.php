<?php
require_once __DIR__ . '/../../includes/front/session.php';
require_once __DIR__ . '/../../controllers/SignalementC.php';

$controller = new SignalementC();
extract($controller->frontEdit($utilisateurConnecte));

$pageTitle = 'Modifier un signalement | VilleConnect';
$currentPage = 'signalements';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <?php require_once __DIR__ . '/../../includes/front/head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link href="../../assets/css/signalements.css" rel="stylesheet">
</head>

<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>

    <section class="sig-hero" style="padding: 40px 0;">
        <div class="container">
            <div class="sig-hero-pill mb-2">
                <span class="sig-hero-dot"></span>
                <span>Modification citoyenne &bull; Statut « En attente »</span>
            </div>
            <h1 class="display-6 mb-1">Modifier mon signalement #<?= (int) $signalement['id'] ?></h1>
            <p class="sig-hero-sub mb-0">Mettez à jour les informations tant que le signalement n'est pas encore pris en charge.</p>
        </div>
    </section>

    <div class="sig-page py-5">
        <div class="container" style="max-width: 800px;">
            <div class="sig-card sig-form-card p-4 p-md-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="sig-form-icon"><i class="fa fa-edit"></i></div>
                        <div>
                            <h4 class="mb-0">Édition du signalement</h4>
                            <small class="text-muted">Champs contrôlés en temps réel</small>
                        </div>
                    </div>
                    <a href="signalements.php?mine=1" class="btn btn-outline-secondary btn-sm">
                        <i class="fa fa-arrow-left me-1"></i>Retour
                    </a>
                </div>

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?= $h($errors['general']) ?></div>
                <?php endif; ?>

                <form id="sig-edit-form" method="POST" action="modifier_signalement.php?id=<?= (int) $signalement['id'] ?>" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                    <input type="hidden" name="id" value="<?= (int) $signalement['id'] ?>">
                    <input type="hidden" id="sig_lat" name="latitude" value="<?= $h($old['latitude']) ?>">
                    <input type="hidden" id="sig_lng" name="longitude" value="<?= $h($old['longitude']) ?>">

                    <div class="mb-3">
                        <label for="titre" class="form-label fw-semibold small">Titre</label>
                        <input type="text" id="titre" name="titre" maxlength="255"
                               class="form-control <?= isset($errors['titre']) ? 'is-invalid' : '' ?>"
                               value="<?= $h($old['titre']) ?>">
                        <?php if (isset($errors['titre'])): ?>
                            <div class="invalid-feedback"><?= $h($errors['titre']) ?></div>
                        <?php endif; ?>
                        <div id="sig-suggest-hint" class="sig-suggest-box"></div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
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
                        <div class="col-md-6">
                            <label for="priorite" class="form-label fw-semibold small">Priorité</label>
                            <div id="prio-pills" class="sig-prio-pills mb-1">
                                <button type="button" class="sig-prio-pill-btn" data-val="Faible">Faible</button>
                                <button type="button" class="sig-prio-pill-btn" data-val="Normale">Normale</button>
                                <button type="button" class="sig-prio-pill-btn" data-val="Urgente">Urgente</button>
                            </div>
                            <select id="priorite" name="priorite"
                                    class="form-select d-none <?= isset($errors['priorite']) ? 'is-invalid' : '' ?>">
                                <?php foreach ($priorities as $p): ?>
                                    <option value="<?= $h($p) ?>" <?= $old['priorite'] === $p ? 'selected' : '' ?>><?= $h($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['priorite'])): ?>
                                <div class="invalid-feedback d-block"><?= $h($errors['priorite']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="adresse" class="form-label fw-semibold small">Adresse</label>
                        <input type="text" id="adresse" name="adresse" maxlength="255"
                               class="form-control <?= isset($errors['adresse']) ? 'is-invalid' : '' ?>"
                               value="<?= $h($old['adresse']) ?>">
                        <?php if (isset($errors['adresse'])): ?>
                            <div class="invalid-feedback"><?= $h($errors['adresse']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold small mb-0">Localisation sur la carte</label>
                            <div class="d-flex gap-1">
                                <button type="button" id="btn-geo" class="btn btn-outline-primary btn-sm py-0 px-2">Ma position</button>
                                <button type="button" id="btn-clear-geo" class="btn btn-outline-secondary btn-sm py-0 px-2">Effacer</button>
                            </div>
                        </div>
                        <div id="sig-map-picker" class="sig-map-picker"></div>
                        <small id="sig-coords-label" class="text-muted d-block mt-1">
                            Cliquez sur la carte pour déplacer le marqueur.
                        </small>
                        <?php if (isset($errors['coords'])): ?>
                            <div class="text-danger small mt-1"><?= $h($errors['coords']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="photo" class="form-label fw-semibold small">Photo (JPG ou PNG, max 2 Mo)</label>
                        <div class="sig-upload-zone">
                            <?php if (!empty($signalement['photo'])): ?>
                                <div class="mb-2">
                                    <img src="../../uploads/signalements/<?= $h($signalement['photo']) ?>" alt="Photo actuelle" class="sig-photo-thumb" style="max-height:160px;">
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
                                <img id="photo-preview-img" src="" alt="Nouvel aperçu" class="sig-photo-thumb" style="max-height:140px;">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="description" class="form-label fw-semibold small">Description</label>
                        <textarea id="description" name="description" rows="4"
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"><?= $h($old['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback"><?= $h($errors['description']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fa fa-save me-1"></i>Enregistrer les modifications
                        </button>
                        <a href="signalements.php?mine=1" class="btn btn-outline-secondary px-4">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php
    $extraScripts = <<<HTML
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="../../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    SigModule.initCategorySuggester('titre', 'description', 'categorie_id', 'sig-suggest-hint');
    SigModule.initPhotoPreview('photo', 'photo-preview-wrap', 'photo-preview-img', 'photo-client-error');
    SigModule.initLeafletPicker('sig-map-picker', 'sig_lat', 'sig_lng', 'sig-coords-label', 'btn-geo', 'btn-clear-geo');
    SigModule.initPriorityPills('priorite', 'prio-pills');
    SigModule.initSignalementFormValidation('#sig-edit-form');
});
</script>
HTML;
    ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
