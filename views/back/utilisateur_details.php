<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/UtilisateurC.php';

$uc = new UtilisateurC();
$u = $uc->getUtilisateur((int) ($_GET['id'] ?? 0));
if (!$u) { header('Location: admin_utilisateurs.php'); exit; }
$activite = $uc->getActivite($u['id'], $u['email']);
$photo = !empty($u['photo']) && is_file(__DIR__ . '/../../uploads/profils/' . $u['photo'])
    ? '../../uploads/profils/' . rawurlencode($u['photo']) : '../../assets/img/user/profile.jpg';
$title = 'Détails | VilleConnect Admin';
$currentPage = 'utilisateurs';
ob_start();
?>
<p><a href="admin_utilisateurs.php">&larr; Retour aux utilisateurs</a></p>
<div class="card p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-4">
        <div class="vc-avatar"><img src="<?= htmlspecialchars($photo) ?>" alt=""></div>
        <div class="flex-grow-1">
            <h2 class="mb-1"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></h2>
            <p class="mb-2"><?= htmlspecialchars($u['email']) ?></p>
            <span class="badge"><?= htmlspecialchars($u['role']) ?></span>
            <span class="badge bg-<?= $u['statut'] == 'actif' ? 'success' : 'danger' ?>"><?= $u['statut'] == 'actif' ? 'Actif' : 'Bloqué' ?></span>
        </div>
        <a href="edit_utilisateur.php?id=<?= (int) $u['id'] ?>" class="btn btn-primary">Modifier</a>
    </div>
</div>
<div class="row g-3 mb-4">
    <?php foreach ($activite as $nom => $nb) { ?>
        <div class="col-6 col-lg-2"><div class="card text-center p-3 h-100"><h3 class="mb-0"><?= $nb ?></h3><span><?= $nom ?></span></div></div>
    <?php } ?>
</div>
<table class="table table-bordered bg-white" style="max-width: 720px;">
    <tr><th>Téléphone</th><td><?= htmlspecialchars($u['telephone'] ?: '-') ?></td></tr>
    <tr><th>Adresse</th><td><?= htmlspecialchars($u['adresse'] ?: '-') ?></td></tr>
    <tr><th>Biographie</th><td><?= nl2br(htmlspecialchars($u['bio'] ?: '-')) ?></td></tr>
    <tr><th>Inscrit le</th><td><?= date('d/m/Y', strtotime($u['date_creation'])) ?></td></tr>
</table>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
