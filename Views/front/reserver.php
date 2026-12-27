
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
if (isset($_POST['trajet_id'])) {
    $id = (int) $_POST['trajet_id'];
}

$trajet = false;
if ($id > 0) {
    $trajet = $controller->getTrajet($id);
}

$dispo = false;
if ($trajet && $trajet['statut'] == 'actif' &&
    strtotime($trajet['date_depart']) > time() &&
    (int) $trajet['places_restantes'] > 0) {
    $dispo = true;
}

$errors = array();
$nb = 1;
$maxPlaces = 8;

if ($trajet) {
    $maxPlaces = (int) $trajet['places_restantes'];
    if ($maxPlaces > 8) {
        $maxPlaces = 8;
    }
}

if ($dispo && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $nb = 0;

    if (isset($_POST['nb_places'])) {
        $nb = (int) mobiliteChamp('nb_places');
    }

    if (!mobiliteCsrfValide()) {
        $errors[] = "Formulaire expiré. Réessayez.";
    }

    if ($nb < 1 || $nb > $maxPlaces) {
        $errors[] = "Le nombre de places doit être compris entre 1 et " . $maxPlaces . ".";
    }

    if (count($errors) == 0) {
        $reservation = new Reservation($id, $uid, $nb);
        $resultat = $resaC->reserver($reservation);

        if ($resultat[0]) {
            header('Location: mes_reservations.php?msg=reserve');
            exit;
        } else {
            $errors[] = $resultat[1];
        }
    }

    if ($nb < 1 || $nb > $maxPlaces) {
        $nb = 1;
    }
}

// Trajet complet : on propose la liste d'attente
$complet = $trajet && !$dispo && $trajet['statut'] == 'actif' && strtotime($trajet['date_depart']) > time();
$dejaEnAttente = false;
$erreurAttente = $_SESSION['attente_erreur'] ?? '';
unset($_SESSION['attente_erreur']);
if ($complet) {
    foreach ((new AttenteTrajetC())->getByPassager($uid) as $a) {
        if ($a['trajet_id'] == $id) { $dejaEnAttente = $a['position']; }
    }
}

$pageTitle = 'Réserver une place';
$currentPage = 'trajets';
$extraScripts = '<script src="../../assets/js/validation-trajets.js"></script>';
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

    <div class="container py-5" style="min-height: 60vh;">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <h2 class="text-center mb-4">Réserver une place</h2>

                <?php if ($complet) { ?>
                    <p class="text-center text-muted">
                        <?php echo htmlspecialchars($trajet['depart']); ?> → <?php echo htmlspecialchars($trajet['arrivee']); ?><br>
                        <?php echo htmlspecialchars(mobiliteDate($trajet['date_depart'])); ?>
                    </p>
                    <?php if ($erreurAttente != '') { ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($erreurAttente); ?></div>
                    <?php } ?>
                    <?php if ($dejaEnAttente) { ?>
                        <div class="alert alert-success"><span>Vous êtes dans la liste d'attente.</span> <span>Position <?php echo (int) $dejaEnAttente; ?></span></div>
                    <?php } else { ?>
                        <form method="POST" id="formReservation" action="liste_attente.php" class="p-4 bg-light rounded">
                            <?php echo mobiliteChampCsrf(); ?>
                            <input type="hidden" name="trajet_id" value="<?php echo $id; ?>">
                            <p>Ce trajet est complet. Si une place se libère plus de 2 heures avant le départ, elle sera réservée pour vous et vous recevrez une notification.</p>
                            <div class="mb-3">
                                <label class="form-label" for="nb_places">Nombre de places</label>
                                <input type="number" id="nb_places" name="nb_places" class="form-control" min="1" max="<?php echo (int) $trajet['places']; ?>" value="1" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Rejoindre la liste d'attente</button>
                        </form>
                    <?php } ?>
                <?php } elseif (!$dispo) { ?>
                    <div class="alert alert-warning">
                        Ce trajet est introuvable ou n'est plus disponible.
                        <a href="trajets.php">Voir les trajets</a>
                    </div>
                <?php } else { ?>

                    <p class="text-center text-muted">
                        <?php echo htmlspecialchars($trajet['depart']); ?> →
                        <?php echo htmlspecialchars($trajet['arrivee']); ?><br>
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

                    <form method="POST" id="formReservation" action="reserver.php?id=<?php echo $id; ?>">
                        <?php echo mobiliteChampCsrf(); ?>
                        <input type="hidden" name="trajet_id" value="<?php echo $id; ?>">

                        <p class="text-muted">
                            Passager :
                            <strong>
                                <?php echo htmlspecialchars((string)($utilisateurConnecte['prenom'] ?? '') . ' ' . (string)($utilisateurConnecte['nom'] ?? '')); ?>
                            </strong>
                        </p>

                        <div class="mb-3">
                            <label class="form-label" for="nb_places">Nombre de places</label>
                            <input type="number" id="nb_places" name="nb_places"
                                   class="form-control" min="1"
                                   max="<?php echo $maxPlaces; ?>"
                                   value="<?php echo $nb; ?>" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            Confirmer la réservation
                        </button>
                    </form>

                <?php } ?>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
</body>
</html>
