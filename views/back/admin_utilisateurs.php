<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/UtilisateurC.php';

$uc = new UtilisateurC();
$moi = (int) $utilisateurConnecte['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = $uc->getUtilisateur((int) ($_POST['id'] ?? 0));
    $action = $_POST['action'] ?? '';
    $refus = '';
    if (!adminCsrfValide()) {
        $refus = 'Action refusée : formulaire expiré. Réessayez.';
    } elseif (!$u) {
        $refus = 'Utilisateur introuvable.';
    } elseif ($action === 'statut') {
        $statut = $u['statut'] === 'actif' ? 'bloque' : 'actif';
        $refus = $uc->refusModification($u, $moi, $u['role_id'], $statut);
        if ($refus === '') {
            $uc->changerStatut($u['id'], $statut);
            $ok = $statut === 'actif' ? 'Le compte a été débloqué.' : 'Le compte a été bloqué.';
        }
    } elseif ($action === 'supprimer') {
        $refus = $uc->refusSuppression($u, $moi);
        if ($refus === '') {
            $uc->supprimer($u['id']);
            $ok = "L'utilisateur a été supprimé.";
        }
    } else {
        $refus = 'Action impossible.';
    }
    $_SESSION['flash_admin'] = $refus !== '' ? ['danger', $refus] : ['success', $ok];
    header('Location: admin_utilisateurs.php');
    exit;
}

$recherche = trim($_GET['q'] ?? '');
$roleId = (int) ($_GET['role'] ?? 0);
$statutFiltre = $_GET['statut'] ?? '';
$tri = $_GET['tri'] ?? 'date';
$utilisateurs = $uc->getUtilisateurs($recherche, $roleId, $statutFiltre, $tri);
$roles = $uc->getRoles();
$stats = $uc->getStatistiques();
$flash = $_SESSION['flash_admin'] ?? null;
unset($_SESSION['flash_admin']);
$title = 'Utilisateurs | VilleConnect Admin';
$currentPage = 'utilisateurs';
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0">Gestion des utilisateurs</h2>
    <a href="add_utilisateur.php" class="btn btn-success">+ Nouvel utilisateur</a>
</div>
<?php if ($flash) { ?><div class="alert alert-<?= $flash[0] ?>"><?= htmlspecialchars($flash[1]) ?></div><?php } ?>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $nom => $nb) { ?>
        <div class="col"><div class="card text-center p-3 h-100"><h3 class="mb-0"><?= $nb ?></h3><span><?= htmlspecialchars($nom) ?></span></div></div>
    <?php } ?>
</div>

<form method="GET" class="row g-2 mb-4">
    <div class="col-md-4"><input type="search" name="q" class="form-control" placeholder="Nom ou email" aria-label="Nom ou email" value="<?= htmlspecialchars($recherche) ?>"></div>
    <div class="col-md-2"><select name="role" class="form-select" aria-label="Rôle">
        <option value="">Tous les rôles</option>
        <?php foreach ($roles as $r) { ?><option value="<?= (int) $r['id'] ?>" <?= $roleId === (int) $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['nom']) ?></option><?php } ?>
    </select></div>
    <div class="col-md-2"><select name="statut" class="form-select" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <option value="actif" <?= $statutFiltre === 'actif' ? 'selected' : '' ?>>Actif</option>
        <option value="bloque" <?= $statutFiltre === 'bloque' ? 'selected' : '' ?>>Bloqué</option>
    </select></div>
    <div class="col-md-2"><select name="tri" class="form-select" aria-label="Trier par">
        <option value="date">Plus récents</option>
        <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom</option>
        <option value="role" <?= $tri === 'role' ? 'selected' : '' ?>>Rôle</option>
    </select></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary" type="submit">Filtrer</button><a class="btn btn-secondary" href="admin_utilisateurs.php" title="Réinitialiser">✕</a></div>
</form>

<table class="table table-bordered bg-white">
    <thead class="table-dark"><tr><th>Utilisateur</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Inscrit le</th><th>Actions</th></tr></thead>
    <tbody>
        <?php if (!$utilisateurs) { ?><tr><td colspan="6" class="text-center">Aucun utilisateur trouvé.</td></tr><?php } ?>
        <?php foreach ($utilisateurs as $u) { ?>
        <tr>
            <td><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['role']) ?></td>
            <td><span class="badge bg-<?= $u['statut'] == 'actif' ? 'success' : 'danger' ?>"><?= $u['statut'] == 'actif' ? 'Actif' : 'Bloqué' ?></span></td>
            <td><?= date('d/m/Y', strtotime($u['date_creation'])) ?></td>
            <td>
                <a href="utilisateur_details.php?id=<?= (int) $u['id'] ?>" class="btn btn-secondary btn-sm">Voir</a>
                <a href="edit_utilisateur.php?id=<?= (int) $u['id'] ?>" class="btn btn-primary btn-sm">Modifier</a>
                <?php if ((int) $u['id'] !== $moi) { ?>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="csrf" value="<?= $_SESSION['admin_csrf'] ?>">
                        <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                        <button type="submit" name="action" value="statut" class="btn btn-secondary btn-sm"><?= $u['statut'] == 'actif' ? 'Bloquer' : 'Débloquer' ?></button>
                        <button type="submit" name="action" value="supprimer" class="btn btn-danger btn-sm" data-confirm="Supprimer cet utilisateur ?">Supprimer</button>
                    </form>
                <?php } ?>
            </td>
        </tr>
        <?php } ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
