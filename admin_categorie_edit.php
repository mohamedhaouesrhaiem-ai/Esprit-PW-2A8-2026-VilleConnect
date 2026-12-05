<?php
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/../../Controllers/CategorieSignalementC.php';

$controller = new CategorieSignalementC();
extract($controller->adminEdit());

$currentPage = 'signalements';
$title = 'Modifier une catégorie | VilleConnect Admin';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
ob_start();
?>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="../assets/css/signalements.css" rel="stylesheet">

<div class="sig-admin">
    <h2 class="mb-4">Modifier la catégorie</h2>

    <div class="card shadow-sm" style="max-width: 520px;">
        <div class="card-body">
            <?php if ($error !== null): ?>
                <div class="alert alert-danger"><?= $h($error) ?></div>
            <?php endif; ?>
            <form id="cat-edit-form" method="POST" action="admin_categorie_edit.php?id=<?= (int) $categorieId ?>" novalidate>
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom</label>
                    <input type="text" id="nom" name="nom" class="form-control" maxlength="100" value="<?= $h($nom) ?>" required>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success">Enregistrer</button>
                    <a href="admin_categories.php" class="btn btn-outline-secondary">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    SigModule.initCategoryFormValidation('#cat-edit-form');
});
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
