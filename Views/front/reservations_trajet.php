<?php
require_once __DIR__ . '/../includes/front_guard.php';   // connexion obligatoire, définit $uid
require_once __DIR__ . '/../../Controllers/TrajetC.php';
require_once __DIR__ . '/../../Controllers/ReservationC.php';
require_once __DIR__ . '/../includes/mobilite_helpers.php';

$controller = new TrajetC();
$resaC = new ReservationC();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
$trajet = false;
if ($id > 0) {
    $trajet = $controller->getTrajet($id);
}

$autorise = false;
if ($trajet && (int) $trajet['conducteur_id'] == $uid) {
    $autorise = true;
}

$reservations = array();
if ($autorise) {
    $reservations = $resaC->getByTrajet($id);
}

$pageTitle = 'Réservations du trajet';
$currentPage = 'trajets';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../includes/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/mobilite_bg.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">

        <?php if (!$autorise) { ?>
            <div class="alert alert-warning">Trajet introuvable ou vous n'en êtes pas le conducteur. <a href="mes_trajets.php">Mes trajets</a></div>
        <?php } else { ?>
            <h2 class="mb-1">Réservations</h2>
            <p class="text-muted">
                <?php echo htmlspecialchars($trajet['depart']); ?> → <?php echo htmlspecialchars($trajet['arrivee']); ?>
                · <?php echo htmlspecialchars(mobiliteDate($trajet['date_depart'])); ?>
                · <?php echo (int) $trajet['places_restantes']; ?>/<?php echo (int) $trajet['places']; ?> place(s) libre(s)
            </p>

            <?php if (count($reservations) == 0) { ?>
                <p>Aucune réservation pour le moment.</p>
            <?php } else { ?>
                <table class="table table-bordered">
                    <thead class="table-dark"><tr><th>Passager</th><th>Places</th><th>Réservé le</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($reservations as $r) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['passager_nom']); ?></td>
                            <td><?php echo (int) $r['nb_places']; ?></td>
                            <td><?php echo htmlspecialchars(mobiliteDate($r['date_reservation'])); ?></td>
                            <td>
                                <?php if ($r['statut'] == 'confirmee') { ?>
                                    <span class="badge bg-success">Confirmée</span>
                                <?php } else { ?>
                                    <span class="badge bg-secondary">Annulée</span>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
            <a href="mes_trajets.php" class="btn btn-outline-primary">← Mes trajets</a>
        <?php } ?>
    </div>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>