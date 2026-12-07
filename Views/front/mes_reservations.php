<?php
require_once __DIR__ . '/../includes/front_guard.php';
require_once __DIR__ . '/../../Controllers/ReservationC.php';
require_once __DIR__ . '/../includes/mobilite_helpers.php';

$resaC = new ReservationC();

// Annuler une réservation
if (isset($_POST['annuler_id'])) {

    $id = (int) $_POST['annuler_id'];
    $resa = $resaC->getById($id);

    if ($resa && $resa['passager_id'] == $uid) {

        if (strtotime($resa['date_depart']) - time() < 7200) {
            header('Location: mes_reservations.php?msg=resa_tardive');

        } elseif ($resaC->annuler($id, $uid)) {
            header('Location: mes_reservations.php?msg=resa_annulee');

        } else {
            header('Location: mes_reservations.php?msg=refuse');
        }

    } else {
        header('Location: mes_reservations.php?msg=refuse');
    }

    exit;
}

// Récupérer les réservations
$code = $_GET['msg'] ?? '';
$reservations = $resaC->getByPassager($uid);

$pageTitle = 'Mes réservations';
$currentPage = 'trajets';
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
</head>

<body>

    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/mobilite_bg.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <?php require_once __DIR__ . '/../includes/mobilite_nav.php'; ?>

    <div class="container py-5" style="min-height: 60vh;">

        <h2 class="mb-4">Mes réservations (passager)</h2>

        <?php echo mobiliteFlash($code); ?>

        <?php if (empty($reservations)) { ?>

            <p>
                Aucune réservation.
                <a href="trajets.php">Rechercher un trajet</a>
            </p>

        <?php } else { ?>

            <div class="table-responsive">

                <table class="table table-bordered align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>Trajet</th>
                            <th>Départ le</th>
                            <th>Conducteur</th>
                            <th>Places</th>
                            <th>Total</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($reservations as $r) { ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($r['depart']) ?>
                                    →
                                    <?= htmlspecialchars($r['arrivee']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(mobiliteDate($r['date_depart'])) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r['conducteur_nom']) ?>
                                </td>

                                <td>
                                    <?= (int) $r['nb_places'] ?>
                                </td>

                                <td>
                                    <?= number_format((float) $r['prix'] * (int) $r['nb_places'], 2, ',', ' ') ?> DT
                                </td>

                                <td>
                                    <?php if ($r['statut'] == 'confirmee') { ?>
                                        <span class="badge bg-success">Confirmée</span>
                                    <?php } else { ?>
                                        <span class="badge bg-secondary">Annulée</span>
                                    <?php } ?>
                                </td>

                                <td>

                                    <?php if ($r['statut'] == 'confirmee') { ?>

                                        <?php if (strtotime($r['date_depart']) > time()) { ?>

                                            <a href="modifier_reservation.php?id=<?= (int) $r['id'] ?>"
                                                class="btn btn-warning btn-sm">
                                                Modifier
                                            </a>

                                        <?php } ?>

                                        <?php if (strtotime($r['date_depart']) - time() >= 7200) { ?>

                                            <form method="POST" style="display:inline;">

                                                <input type="hidden" name="annuler_id"
                                                    value="<?= (int) $r['id'] ?>">

                                                <button type="submit"
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Annuler cette réservation ?')">
                                                    Annuler
                                                </button>

                                            </form>

                                        <?php } else { ?>

                                            <small class="text-muted">
                                                Annulation impossible (moins de 2 h)
                                            </small>

                                        <?php } ?>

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

</body>
</html>