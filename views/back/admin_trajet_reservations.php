<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$trajetC = new TrajetC();
$resaC = new ReservationC();

$trajetId = 0;
if (isset($_GET['id'])) {
    $trajetId = (int) $_GET['id'];
}
$statut = '';
if (isset($_GET['statut'])) {
    $statut = $_GET['statut'];
}

$retour = 'admin_trajet_reservations.php';
$separateur = '?';
if ($trajetId > 0) {
    $retour = $retour . '?id=' . $trajetId;
    $separateur = '&';
}

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $reservationId = 0;
    if (isset($_POST['reservation_id'])) {
        $reservationId = (int) $_POST['reservation_id'];
    }
    $action = '';
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
    }

    if (!mobiliteCsrfValide()) {
        $erreur = "Formulaire expiré. Réessayez.";

    } elseif ($reservationId > 0 && $action == 'annuler') {
        if ($resaC->annulerAdmin($reservationId)) {
            header('Location: ' . $retour . $separateur . 'msg=annulee');
            exit;
        } else {
            $erreur = "Cette réservation ne peut pas être annulée.";
        }

    } elseif ($reservationId > 0 && $action == 'restaurer') {
        $resultat = $resaC->restaurerAdmin($reservationId);
        if ($resultat[0]) {
            header('Location: ' . $retour . $separateur . 'msg=retablie');
            exit;
        } else {
            $erreur = $resultat[1];
        }

    } else {
        $erreur = "Action invalide.";
    }
}

$flash = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] == 'annulee') {
        $flash = 'Réservation annulée.';
    } elseif ($_GET['msg'] == 'retablie') {
        $flash = 'Réservation rétablie.';
    }
}

$trajet = false;
if ($trajetId > 0) {
    $trajet = $trajetC->getTrajet($trajetId);
}
$reservations = $resaC->getFiltre($trajetId, $statut);

$currentPage = 'trajet_resa';
$title = 'Réservations des trajets | VilleConnect Admin';
ob_start();
?>
<h2 class="mb-1">Réservations des trajets</h2>

<?php if ($trajet) { ?>
    <p class="text-muted">
        <?php echo htmlspecialchars($trajet['depart']); ?> → <?php echo htmlspecialchars($trajet['arrivee']); ?>
        · <?php echo htmlspecialchars(mobiliteDate($trajet['date_depart'])); ?>
        · <?php echo (int) $trajet['places_restantes']; ?>/<?php echo (int) $trajet['places']; ?> place(s) libre(s)
        · <a href="admin_trajet_reservations.php">Voir toutes les réservations</a>
    </p>
<?php } ?>

<?php if ($flash != '') { ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($flash); ?></div>
<?php } ?>
<?php if ($erreur != '') { ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erreur); ?></div>
<?php } ?>

<form method="GET" class="row g-2 mb-3">
    <?php if ($trajetId > 0) { ?>
        <input type="hidden" name="id" value="<?php echo (int) $trajetId; ?>">
    <?php } ?>
    <div class="col-md-4">
        <select name="statut" class="form-select" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <option value="confirmee" <?php if ($statut == 'confirmee') { echo 'selected'; } ?>>Confirmées</option>
            <option value="annulee" <?php if ($statut == 'annulee') { echo 'selected'; } ?>>Annulées</option>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary w-100">Filtrer</button>
    </div>
</form>

<table class="table table-bordered bg-white align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th><th>Trajet</th><th>Conducteur</th><th>Passager</th>
            <th>Places</th><th>Réservé le</th><th>Statut</th><th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($reservations) == 0) { ?>
            <tr><td colspan="8" class="text-center">Aucune réservation.</td></tr>
        <?php } ?>

        <?php foreach ($reservations as $r) { ?>
        <tr>
            <td><?php echo (int) $r['id']; ?></td>
            <td>
                <?php echo htmlspecialchars($r['depart']); ?> → <?php echo htmlspecialchars($r['arrivee']); ?>
                (<?php echo htmlspecialchars(mobiliteDate($r['date_depart'])); ?>)
            </td>
            <td><?php echo htmlspecialchars($r['conducteur_nom']); ?></td>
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
            <td>
                <form method="POST" style="display:inline;">
                    <?php echo mobiliteChampCsrf(); ?>
                    <input type="hidden" name="reservation_id" value="<?php echo (int) $r['id']; ?>">

                    <?php if ($r['statut'] == 'confirmee') { ?>
                        <input type="hidden" name="action" value="annuler">
                        <button type="submit" class="btn btn-warning btn-sm"
                                onclick="return confirm('Annuler cette réservation ?')">Annuler</button>
                    <?php } else { ?>
                        <input type="hidden" name="action" value="restaurer">
                        <button type="submit" class="btn btn-success btn-sm">Rétablir</button>
                    <?php } ?>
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