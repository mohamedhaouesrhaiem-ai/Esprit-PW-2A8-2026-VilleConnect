<?php
require_once __DIR__ . '/../includes/front_guard.php'; 
require_once __DIR__ . '/../../Controllers/TrajetC.php';
require_once __DIR__ . '/../../Controllers/ReservationC.php';
require_once __DIR__ . '/../includes/mobilite_helpers.php';

$controller = new TrajetC();
$resaC = new ReservationC();

$id = 0;
if (isset($_POST['trajet_id'])) {
    $id = (int) $_POST['trajet_id'];
} elseif (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
$trajet = false;
if ($id > 0) {
    $trajet = $controller->getTrajet($id);
}

$dispo = false;
if ($trajet && $trajet['statut'] == 'actif' && strtotime($trajet['date_depart']) > time()) {
    $dispo = true;
}

$errors = array();
$nb = 1;
if ($dispo && $_SERVER['REQUEST_METHOD'] == 'POST') {

    $nb = filter_var(isset($_POST['nb_places']) ? $_POST['nb_places'] : null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 8)));
    if ($nb === false) {
        $errors[] = "Le nombre de places doit être compris entre 1 et 8.";
    }

    if (count($errors) == 0) {
        $resultat = $resaC->reserver(new Reservation($id, $uid, $nb));
        if ($resultat[0]) {
            header('Location: mes_reservations.php?msg=reserve');
            exit;
        } else {
            $errors[] = $resultat[1];
        }
    }
    if ($nb === false) {
        $nb = 1;
    }
}

$maxPlaces = 8;
if ($trajet) {
    $maxPlaces = max(1, min(8, (int) $trajet['places_restantes']));
}

$pageTitle = 'Réserver une place';
$currentPage = 'trajets';
$extraScripts = '<script src="../assets/js/validation-trajets.js"></script>';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../includes/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/mobilite_bg.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">
        <div class="row justify-content-center"><div class="col-md-6">
            <h2 class="text-center mb-4">Réserver une place</h2>

            <?php if (!$dispo) { ?>
                <div class="alert alert-warning">Ce trajet est introuvable ou n'est plus disponible. <a href="trajets.php">Voir les trajets</a></div>
            <?php } else { ?>
                <p class="text-center text-muted">
                    <?php echo htmlspecialchars($trajet['depart']); ?> → <?php echo htmlspecialchars($trajet['arrivee']); ?><br>
                    <?php echo htmlspecialchars(mobiliteDate($trajet['date_depart'])); ?>
                    · <?php echo number_format((float) $trajet['prix'], 2, ',', ' '); ?> DT / place
                    · <?php echo (int) $trajet['places_restantes']; ?> place(s) libre(s)
                </p>

                <?php if (count($errors) > 0) { ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $erreur) { ?>
                            <?php echo htmlspecialchars($erreur); ?><br>
                        <?php } ?>
                    </div>
                <?php } ?>

                <form method="POST" id="formReservation" action="reserver.php?id=<?php echo (int) $id; ?>">
                    <input type="hidden" name="trajet_id" value="<?php echo (int) $id; ?>">
                    <p class="text-muted">Passager : <strong><?php echo htmlspecialchars($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']); ?></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Nombre de places</label>
                        <input type="number" name="nb_places" class="form-control" min="1" max="<?php echo (int) $maxPlaces; ?>" value="<?php echo (int) $nb; ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Confirmer la réservation</button>
                </form>
            <?php } ?>
        </div></div>
    </div>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>