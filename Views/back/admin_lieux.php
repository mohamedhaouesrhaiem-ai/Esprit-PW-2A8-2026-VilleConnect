<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/LieuC.php';

$lc = new LieuC();
$message = '';

if (isset($_POST['supprimer'])) {
    $id = (int) $_POST['id'];
    if ($lc->compterEvenements($id) > 0) {
        $message = "Ce lieu ne peut pas être supprimé : il contient des événements.";
    } else {
        $lc->deleteLieu($id);
        header('Location: admin_lieux.php');
        exit;
    }
}

$lieux = $lc->getLieux();
$currentPage = 'lieux';
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Gestion des Lieux</h2>
    <a href="add_lieu.php" class="btn btn-success">+ Nouveau Lieu</a>
</div>

<?php if ($message != '') { ?>
    <div class="alert alert-danger"><?= $message ?></div>
<?php } ?>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>ID</th><th>Nom</th><th>Adresse</th><th>Ville</th><th>Capacité</th><th>Événements</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php foreach ($lieux as $l) { ?>
        <tr>
            <td><?= $l['id'] ?></td>
            <td><?= htmlspecialchars($l['nom']) ?></td>
            <td><?= htmlspecialchars($l['adresse']) ?></td>
            <td><?= htmlspecialchars($l['ville']) ?></td>
            <td><?= $l['capacite'] ?></td>
            <td><?= $lc->compterEvenements($l['id']) ?></td>
            <td>
                <a href="edit_lieu.php?id=<?= $l['id'] ?>" class="btn btn-primary btn-sm">Modifier</a>
                <form method="POST" style="display:inline;"><?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                    <button type="submit" name="supprimer" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ce lieu ?')">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php } ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
