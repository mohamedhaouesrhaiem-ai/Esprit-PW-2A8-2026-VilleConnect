<?php
require_once __DIR__ . '/../includes/front_guard.php';  
require_once __DIR__ . '/../../Controllers/TrajetC.php';
require_once __DIR__ . '/../includes/mobilite_helpers.php';

$controller = new TrajetC();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['annuler_id'])) {
    $id = (int) $_POST['annuler_id'];
    if ($controller->annulerTrajet($id, $uid)) {
        header('Location: mes_trajets.php?msg=annule');
    } else {
        header('Location: mes_trajets.php?msg=refuse');
    }
    exit;
}

$code = '';
if (isset($_GET['msg'])) {
    $code = $_GET['msg'];
}

$trajets=$controller->getByConducteur($uid);

$pageTitle='Mes trajets';
$currentPage='trajets';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../includes/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/mobilite_bg.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <?php require_once __DIR__ . '/../includes/mobilite_nav.php'; ?>

    <div class="container py-5" style="min-height: 60vh;">
        <h2 class="mb-4">Mes trajets (conducteur)</h2>
        <?php echo mobiliteFlash($code); ?>

        <?php if (count($trajets) == 0) { ?>
            <p>Vous n'avez publié aucun trajet. <a href="proposer_trajet.php">Proposer un trajet</a></p>
        <?php } else { ?>
        <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-dark">
                <tr><th>Trajet</th><th>Départ le</th><th>Prix</th><th>Places libres</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($trajets as $t) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($t['depart']); ?> → <?php echo htmlspecialchars($t['arrivee']); ?></td>
                    <td><?php echo htmlspecialchars(mobiliteDate($t['date_depart'])); ?></td>
                    <td><?php echo number_format((float) $t['prix'], 2, ',', ' '); ?> DT</td>
                    <td><?php echo (int) $t['places_restantes']; ?> / <?php echo (int) $t['places']; ?></td>
                    <td>
                        <?php $s = mobiliteStatut($t); ?>
                        <span class="badge <?php echo $s[1]; ?>"><?php echo $s[0]; ?></span>
                    </td>
                    <td>
                        <a href="reservations_trajet.php?id=<?php echo (int) $t['id']; ?>" class="btn btn-outline-primary btn-sm">Voir les réservations</a>
                        <?php if ($t['statut'] == 'actif' && strtotime($t['date_depart']) > time()) { ?>
                            <a href="modifier_trajet.php?id=<?php echo (int) $t['id']; ?>" class="btn btn-warning btn-sm">Modifier</a>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="annuler_id" value="<?php echo (int) $t['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Annuler ce trajet et ses réservations ?')">Annuler</button>
                            </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        </div>
        <?php } ?>
    </div>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>