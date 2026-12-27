
<?php

require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../controllers/AvisTrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$resaC = new ReservationC();

$code = "";

// Annuler une reservation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['annuler_id'])) {

        $id = (int) $_POST['annuler_id'];

        if (!mobiliteCsrfValide()) {
            header('Location: mes_reservations.php?msg=expire');
            exit;
        }

        $resa = $resaC->getById($id);

        if ($resa && $resa['passager_id'] == $uid) {

            $tempsRestant = strtotime($resa['date_depart']) - time();

            if ($tempsRestant < 7200) {

                header('Location: mes_reservations.php?msg=resa_tardive');
                exit;

            } else {

                if ($resaC->annuler($id, $uid)) {
                    header('Location: mes_reservations.php?msg=resa_annulee');
                    exit;
                } else {
                    header('Location: mes_reservations.php?msg=refuse');
                    exit;
                }
            }

        } else {

            header('Location: mes_reservations.php?msg=refuse');
            exit;
        }
    }
}

if (isset($_GET['msg'])) {
    $code = $_GET['msg'];
}

$reservations = $resaC->getByPassager($uid);
$attentes = (new AttenteTrajetC())->getByPassager($uid);
$avisC = new AvisTrajetC();
$notes = $avisC->getNotesDonnees($uid);

$pageTitle = 'Mes réservations';
$currentPage = 'trajets';

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <?php require_once __DIR__ . '/../../includes/front/head.php'; ?>
</head>

<body>

    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/mobilite_bg.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/mobilite_nav.php'; ?>

    <div class="container py-5" style="min-height: 60vh;">
        <h2 class="mb-4">Mes réservations (passager)</h2>
        <?php echo mobiliteFlash($code); ?>

        <?php if (count($attentes) > 0) { ?>
            <h3 class="h5 mb-3">Mes listes d'attente</h3>
            <?php foreach ($attentes as $a) { ?>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 mb-3 bg-light rounded">
                    <span><strong><?php echo htmlspecialchars($a['depart']); ?> → <?php echo htmlspecialchars($a['arrivee']); ?></strong>,
                        <?php echo mobiliteDate($a['date_depart']); ?></span>
                    <span class="badge bg-warning text-dark">Position <?php echo (int) $a['position']; ?></span>
                    <form method="POST" action="liste_attente.php">
                        <?php echo mobiliteChampCsrf(); ?>
                        <input type="hidden" name="trajet_id" value="<?php echo (int) $a['trajet_id']; ?>">
                        <button type="submit" name="quitter" value="1" class="btn btn-outline-primary btn-sm">Quitter la liste</button>
                    </form>
                </div>
            <?php } ?>
        <?php } ?>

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
                                    <?php echo htmlspecialchars($r['depart']); ?>
                                    →
                                    <?php echo htmlspecialchars($r['arrivee']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars(mobiliteDate($r['date_depart'])); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($r['conducteur_nom']); ?>
                                </td>

                                <td>
                                    <?php echo (int) $r['nb_places']; ?>
                                </td>

                                <td>
                                    <?php
                                    echo number_format(
                                        (float) $r['prix'] * (int) $r['nb_places'],
                                        2,
                                        ',',
                                        ' '
                                    );
                                    ?> DT
                                </td>

                                <td>

                                    <?php if ($r['statut'] == 'confirmee') { ?>

                                        <span class="badge bg-success">
                                            Confirmée
                                        </span>

                                    <?php } else { ?>
                                        <span class="badge bg-secondary">
                                            Annulée
                                        </span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if ($r['statut'] == 'confirmee') { ?>
                                        <?php if (isset($notes[$r['id']])) { ?>
                                            <span class="tr-etoiles" style="--note:<?php echo (int) $notes[$r['id']]; ?>" role="img" aria-label="<?php echo (int) $notes[$r['id']]; ?> / 5"></span>
                                        <?php } elseif (strtotime($r['date_depart']) <= time() && $avisC->refus($r['id'], $uid) == '') { ?>
                                            <a href="donner_avis.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-success btn-sm">Donner un avis</a>
                                        <?php } ?>
                                        <?php if (strtotime($r['date_depart']) > time() - 43200) { ?>
                                            <a href="carte_embarquement.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-primary btn-sm"><i class="fa fa-qrcode me-1"></i>Carte</a>
                                        <?php } ?>
                                        <?php if (strtotime($r['date_depart']) > time()) { ?>
                                            <a href="modifier_reservation.php?id=<?php echo (int) $r['id']; ?>"
                                               class="btn btn-warning btn-sm">
                                                Modifier
                                            </a>
                                        <?php } ?>
                                        <?php
                                        $tempsRestant = strtotime($r['date_depart']) - time();
                                        ?>
                                        <?php if ($tempsRestant >= 7200) { ?>
                                            <form method="POST" style="display:inline;">
                                                <?php echo mobiliteChampCsrf(); ?>
                                                <input type="hidden"
                                                       name="annuler_id"
                                                       value="<?php echo (int) $r['id']; ?>">
                                                <button type="submit"
                                                        class="btn btn-danger btn-sm"
                                                        onclick="return confirm('Annuler cette réservation ?')">
                                                    Annuler
                                                </button>
                                            </form>
                                        <?php } elseif ($tempsRestant > 0) { ?>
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
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>

</body>
</html>
