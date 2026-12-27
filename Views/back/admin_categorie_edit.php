<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/CategorieSignalementC.php';

$controller = new CategorieSignalementC();
extract($controller->adminEdit());

$currentPage = 'signalements';
$title = 'Modifier une catégorie | VilleConnect Admin';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
ob_start();
?>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<link href="../../assets/css/signalements.css" rel="stylesheet">

<div class="sig-admin">
    <div class="sig-admin-hero d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="mb-1 text-white">Modifier la catégorie #<?= (int) $categorieId ?></h2>
            <div class="small" style="color: #cfe3f1;">Mise à jour du libellé de catégorie</div>
        </div>
        <a href="admin_categories.php" class="btn btn-nav">
            <i class="fa fa-arrow-left me-1"></i>Retour aux catégories
        </a>
    </div>

    <div class="card shadow-sm border-0 sig-form-card" style="max-width: 540px;">
        <div class="card-body p-4">
            <?php if ($error !== null): ?>
                <div class="alert alert-danger"><?= $h($error) ?></div>
            <?php endif; ?>
            <form id="cat-edit-form" method="POST" action="admin_categorie_edit.php?id=<?= (int) $categorieId ?>" novalidate>
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                <div class="mb-4">
                    <label for="nom" class="form-label fw-semibold small">Nom de la catégorie</label>
                    <input type="text" id="nom" name="nom" class="form-control" maxlength="100" value="<?= $h($nom) ?>" required>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success px-4">Enregistrer</button>
                    <a href="admin_categories.php" class="btn btn-outline-secondary px-4">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    SigModule.initCategoryFormValidation('#cat-edit-form');
});
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
