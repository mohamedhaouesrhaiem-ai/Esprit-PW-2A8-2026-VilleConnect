<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';  
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$controller = new TrajetC();
$resaC = new ReservationC();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
$reservation = false;
if ($id > 0) {
    $reservation = $resaC->getById($id);
}

$trajet = false;
$autorise = false;
if ($reservation && (int) $reservation['passager_id'] == $uid && $reservation['statut'] == 'confirmee') {
    $trajet = $controller->getTrajet($reservation['trajet_id']);
    if ($trajet && $trajet['statut'] == 'actif' && strtotime($trajet['date_depart']) > time()) {
        $autorise = true;
    }
}

$errors = array();
$nb = 1;
$maxPlaces = 8;

if ($autorise) {
    $nb = (int) $reservation['nb_places'];

    $maxPlaces = max(1, min(8, (int) $trajet['places_restantes'] + $nb));

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $nb = filter_var(isset($_POST['nb_places']) ? $_POST['nb_places'] : null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 8)));

        if (!mobiliteCsrfValide()) {
            $errors[] = "Formulaire expiré. Réessayez.";
            $nb = (int) $reservation['nb_places'];
        } elseif ($nb === false) {
            $errors[] = "Le nombre de places doit être compris entre 1 et 8.";
            $nb = (int) $reservation['nb_places'];
        } else {
            $resultat = $resaC->modifierPlaces($id, $uid, $nb);
            if ($resultat[0]) {
                header('Location: mes_reservations.php?msg=resa_modifiee');
                exit;
            } else {
                $errors[] = $resultat[1];
            }
        }
    }
}

$pageTitle = 'Modifier ma réservation';
$currentPage = 'trajets';
$extraScripts = '<script src="../../assets/js/validation-trajets.js"></script>';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../../includes/front/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/mobilite_bg.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">
        <div class="row justify-content-center"><div class="col-md-6">
            <h2 class="text-center mb-4">Modifier ma réservation</h2>

            <?php if (!$autorise) { ?>
                <div class="alert alert-warning">
                    Réservation introuvable, annulée, ou trajet déjà parti.
                    <a href="mes_reservations.php">Mes réservations</a>
                </div>
            <?php } else { ?>
                <p class="text-center text-muted">
                    <?php echo htmlspecialchars($trajet['depart']); ?> → <?php echo htmlspecialchars($trajet['arrivee']); ?><br>
                    <?php echo htmlspecialchars(mobiliteDate($trajet['date_depart'])); ?>
                    · <?php echo number_format((float) $trajet['prix'], 2, ',', ' '); ?> DT / place
                </p>

                <?php if (count($errors) > 0) { ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $erreur) { ?>
                            <?php echo htmlspecialchars($erreur); ?><br>
                        <?php } ?>
                    </div>
                <?php } ?>

                <form method="POST" id="formReservation" action="modifier_reservation.php?id=<?php echo (int) $id; ?>">
                    <?php echo mobiliteChampCsrf(); ?>
                    <div class="mb-3">
                        <label class="form-label" for="nb_places">Nombre de places (maximum <?php echo (int) $maxPlaces; ?>)</label>
                        <input type="number" id="nb_places" name="nb_places" class="form-control" min="1" max="<?php echo (int) $maxPlaces; ?>" value="<?php echo (int) $nb; ?>" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Enregistrer</button>
                    <a href="mes_reservations.php" class="btn btn-outline-secondary w-100 mt-2">Annuler</a>
                </form>
            <?php } ?>
        </div></div>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>