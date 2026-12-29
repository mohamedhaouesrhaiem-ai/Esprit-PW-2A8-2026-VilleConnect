<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/CategorieSignalementC.php';

$controller = new CategorieSignalementC();
extract($controller->adminList());

$currentPage = 'signalements';
$title = 'Catégories de signalement | VilleConnect Admin';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
ob_start();
?>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<link href="../../assets/css/signalements.css" rel="stylesheet">

<div class="sig-admin">
    <div class="sig-admin-hero d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="mb-1 text-white">Catégories de signalement</h2>
            <div class="small" style="color: #cfe3f1;">Ajout, modification et suppression protégée</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="admin_signalements.php" class="btn btn-nav">
                <i class="fa fa-list me-1"></i>Signalements
            </a>
            <a href="admin_stats.php" class="btn btn-nav">
                <i class="fa fa-chart-pie me-1"></i>Statistiques &amp; Carte
            </a>
            <a href="admin_categories.php" class="btn btn-nav active">
                <i class="fa fa-tags me-1"></i>Catégories
            </a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $h($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= $h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sig-form-card">
                <div class="card-body p-4">
                    <h5 class="mb-3"><i class="fa fa-plus-circle text-success me-2"></i>Nouvelle catégorie</h5>
                    <form id="cat-create-form" method="POST" action="admin_categories.php" novalidate>
                        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                        <div class="mb-3">
                            <label for="nom" class="form-label fw-semibold small">Nom de la catégorie</label>
                            <input type="text" id="nom" name="nom" class="form-control" maxlength="100" placeholder="Ex : Transport public" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Ajouter la catégorie</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="sig-table-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr><th>ID</th><th>Nom</th><th>Signalements liés</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Aucune catégorie.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($categories as $c): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#<?= (int) $c['id'] ?></td>
                                    <td class="fw-semibold"><?= $h($c['nom']) ?></td>
                                    <td><span class="badge bg-light text-dark border rounded-pill px-3"><?= (int) $c['total'] ?></span></td>
                                    <td class="d-flex gap-2">
                                        <a href="admin_categorie_edit.php?id=<?= (int) $c['id'] ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fa fa-pen me-1"></i>Modifier
                                        </a>
                                        <form method="POST" action="admin_categories.php" class="m-0" onsubmit="return confirm('Supprimer cette catégorie ?');">
                                            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                            <input type="hidden" name="delete_id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="fa fa-trash me-1"></i>Supprimer
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="../../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    SigModule.initCategoryFormValidation('#cat-create-form');
});
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
