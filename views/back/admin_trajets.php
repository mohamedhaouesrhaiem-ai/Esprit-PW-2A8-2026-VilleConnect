<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$controller = new TrajetC();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $msg = 'erreur';

    if (!mobiliteCsrfValide()) {
        header('Location: admin_trajets.php?msg=expire');
        exit;
    }

    if (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        if ($controller->deleteTrajet($id)) {
            $msg = 'supprime';
        }
    }

    if (isset($_POST['annuler_id'])) {
        $id = (int) $_POST['annuler_id'];
        if ($controller->annulerTrajet($id)) {
            $msg = 'annule';
        }
    }

    header('Location: admin_trajets.php?msg=' . $msg);
    exit;
}

$code = '';
if (isset($_GET['msg'])) {
    $code = $_GET['msg'];
}

$typeMessage = '';
$texteMessage = '';
if ($code == 'cree') {
    $typeMessage = 'success';
    $texteMessage = 'Trajet ajouté.';
} elseif ($code == 'modifie') {
    $typeMessage = 'success';
    $texteMessage = 'Trajet modifié.';
} elseif ($code == 'annule') {
    $typeMessage = 'success';
    $texteMessage = 'Trajet annulé (ses réservations confirmées sont annulées).';
} elseif ($code == 'supprime') {
    $typeMessage = 'success';
    $texteMessage = 'Trajet supprimé (avec ses réservations).';
} elseif ($code == 'introuvable') {
    $typeMessage = 'warning';
    $texteMessage = 'Trajet introuvable.';
} elseif ($code == 'expire') {
    $typeMessage = 'danger';
    $texteMessage = 'Formulaire expiré. Réessayez.';
} elseif ($code == 'erreur') {
    $typeMessage = 'danger';
    $texteMessage = 'Action impossible.';
}

$recherche = '';
if (isset($_GET['q']) && is_string($_GET['q'])) {
    $recherche = trim($_GET['q']);
}
$statut = '';
if (isset($_GET['statut'])) {
    $statut = $_GET['statut'];
}

$trajets = $controller->rechercherAdmin($recherche, $statut);
$stats = $controller->getStats();

$currentPage = 'trajets';
$title = 'Trajets | VilleConnect Admin';
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Gestion des Trajets</h2>
    <div>
        <a href="admin_trajets_stats.php" class="btn btn-primary"><i class="fa fa-chart-bar me-1"></i>Statistiques</a>
        <a href="add_trajet.php" class="btn btn-success">+ Nouveau Trajet</a>
    </div>
</div>

<?php if ($texteMessage != '') { ?>
    <div class="alert alert-<?php echo $typeMessage; ?>"><?php echo htmlspecialchars($texteMessage); ?></div>
<?php } ?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="p-3 bg-white rounded shadow-sm text-center">
            <h3><?php echo (int) $stats['total']; ?></h3>Trajets
        </div>
    </div>
    <div class="col-md-3">
        <div class="p-3 bg-white rounded shadow-sm text-center">
            <h3><?php echo (int) $stats['actifs']; ?></h3>Actifs
        </div>
    </div>
    <div class="col-md-3">
        <div class="p-3 bg-white rounded shadow-sm text-center">
            <h3><?php echo (int) $stats['places_reservees']; ?></h3>Places réservées
        </div>
    </div>
    <div class="col-md-3">
        <div class="p-3 bg-white rounded shadow-sm text-center">
            <h6 class="mb-1">
                <?php if ($stats['populaire']) { ?>
                    <?php echo htmlspecialchars($stats['populaire']['depart']); ?> → <?php echo htmlspecialchars($stats['populaire']['arrivee']); ?>
                <?php } else { ?>
                    -
                <?php } ?>
            </h6>
            Trajet le plus réservé
        </div>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="text" name="q" aria-label="Rechercher un trajet" class="form-control" placeholder="Rechercher (départ, arrivée, conducteur)"
               value="<?php echo htmlspecialchars($recherche); ?>">
    </div>
    <div class="col-md-4">
        <select name="statut" class="form-select" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="actif" <?php if ($statut == 'actif') { echo 'selected'; } ?>>Actifs</option>
            <option value="annule" <?php if ($statut == 'annule') { echo 'selected'; } ?>>Annulés</option>
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-primary w-100">Filtrer</button>
    </div>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th><th>Trajet</th><th>Départ le</th><th>Conducteur</th>
            <th>Places libres</th><th>Prix</th><th>Statut</th><th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($trajets) == 0) { ?>
            <tr><td colspan="8" class="text-center">Aucun trajet.</td></tr>
        <?php } ?>

        <?php foreach ($trajets as $t) { ?>
        <tr>
            <td><?php echo (int) $t['id']; ?></td>
            <td><?php echo htmlspecialchars($t['depart']); ?> → <?php echo htmlspecialchars($t['arrivee']); ?></td>
            <td><?php echo htmlspecialchars(mobiliteDate($t['date_depart'])); ?></td>
            <td><?php echo htmlspecialchars($t['conducteur_nom']); ?></td>
            <td><?php echo (int) $t['places_restantes']; ?> / <?php echo (int) $t['places']; ?></td>
            <td><?php echo number_format((float) $t['prix'], 2, ',', ' '); ?> DT</td>
            <td>
                <?php $s = mobiliteStatut($t); ?>
                <span class="badge <?php echo $s[1]; ?>"><?php echo $s[0]; ?></span>
            </td>
            <td>
                <a href="admin_trajet_reservations.php?id=<?php echo (int) $t['id']; ?>" class="btn btn-info btn-sm">Réservations</a>

                <?php if ($t['statut'] == 'actif') { ?>
                    <a href="edit_trajet.php?id=<?php echo (int) $t['id']; ?>" class="btn btn-primary btn-sm">Modifier</a>

                    <form method="POST" style="display:inline;">
                    <?php echo mobiliteChampCsrf(); ?>
                        <input type="hidden" name="annuler_id" value="<?php echo (int) $t['id']; ?>">
                        <button type="submit" class="btn btn-warning btn-sm"
                                onclick="return confirm('Annuler ce trajet et ses réservations ?')">Annuler</button>
                    </form>
                <?php } ?>

                <form method="POST" style="display:inline;">
                    <?php echo mobiliteChampCsrf(); ?>
                    <input type="hidden" name="delete_id" value="<?php echo (int) $t['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm"
                            onclick="return confirm('Supprimer définitivement ce trajet et ses réservations ?')">Supprimer</button>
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