
<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$controller = new TrajetC();
$resaC = new ReservationC();

// Recuperer l'identifiant du trajet
$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}

// Recuperer le trajet
$trajet = false;
if ($id > 0) {
    $trajet = $controller->getTrajet($id);
}

// Verifier si le conducteur peut modifier le trajet
$autorise = false;
if ($trajet && (int) $trajet['conducteur_id'] == $uid &&
    $trajet['statut'] == 'actif' && strtotime($trajet['date_depart']) > time()) {
    $autorise = true;
}

// Initialiser les variables
$errors = [];
$reservees = 0;
$ancienneDate = '';

$depart = '';
$arrivee = '';
$date_depart = '';
$places = 3;
$prix = '';

if ($autorise) {
    $reservees = $resaC->getPlacesReservees($id);
    $ancienneDate = date('Y-m-d\TH:i', strtotime($trajet['date_depart']));

    $depart = $trajet['depart'];
    $arrivee = $trajet['arrivee'];
    $date_depart = $ancienneDate;
    $places = $trajet['places'];
    $prix = $trajet['prix'];

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {

        $depart = mobiliteChamp('depart');
        $arrivee = mobiliteChamp('arrivee');
        $date_depart = mobiliteChamp('date_depart');
        $places = mobiliteChamp('places');
        $prix = mobiliteChamp('prix');

        $_POST['conducteur_id'] = $uid;

        $resultat = $controller->validate($_POST, $ancienneDate, $id);
        $errors = $resultat[0];
        $d = $resultat[1];

        if ($d['places'] !== false && $d['places'] < $reservees) {
            $errors[] = "Impossible de descendre sous " . $reservees . " place(s) : elles sont déjà réservées.";
        }

        if (!mobiliteCsrfValide()) {
            $errors[] = "Formulaire expiré. Réessayez.";
        }

        if (count($errors) == 0 && $reservees > 0) {
            $propose = new Trajet($uid, $d['depart'], $d['arrivee'], $d['date_depart'], $d['places'], $d['prix']);
            if ($controller->changeAccord($trajet, $propose)) {
                $errors[] = "Des passagers ont déjà réservé : vous pouvez changer seulement le nombre de places.";
            }
        }

        if (count($errors) == 0) {
            $nouveau = new Trajet(
                $uid,
                $d['depart'],
                $d['arrivee'],
                $d['date_depart'],
                $d['places'],
                $d['prix']
            );

            if ($controller->updateTrajet($id, $uid, $nouveau)) {
                header('Location: mes_trajets.php?msg=modifie');
            } else {
                header('Location: mes_trajets.php?msg=refuse');
            }
            exit;
        }
    }
}

$pageTitle = 'Modifier un trajet';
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

                <h2 class="text-center mb-4">Modifier un trajet</h2>

                <?php if (!$autorise) { ?>
                    <div class="alert alert-warning">
                        Trajet introuvable, annulé, déjà parti, ou vous n'en êtes pas le conducteur.
                        <a href="mes_trajets.php">Mes trajets</a>
                    </div>
                <?php } else { ?>

                    <?php if (count($errors) > 0) { ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $erreur) { ?>
                                <?php echo htmlspecialchars($erreur); ?><br>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <?php if ($reservees > 0) { ?>
                        <div class="alert alert-info">Des passagers ont déjà réservé : vous pouvez changer seulement le nombre de places.</div>
                    <?php } ?>

                    <form method="POST" id="formTrajet"
                          data-date-initiale="<?php echo htmlspecialchars($ancienneDate); ?>"
                          data-reservees="<?php echo (int) $reservees; ?>"
                          action="modifier_trajet.php?id=<?php echo (int) $id; ?>">
                        <?php echo mobiliteChampCsrf(); ?>

                        <div class="mb-3">
                            <label class="form-label" for="depart">Départ</label>
                            <?php echo mobiliteLieuSelect($depart, 'depart'); ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="arrivee">Arrivée</label>
                            <?php echo mobiliteLieuSelect($arrivee, 'arrivee'); ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="date_depart">Date et heure de départ</label>
                            <input type="datetime-local" id="date_depart" name="date_depart"
                                   class="form-control"
                                   value="<?php echo htmlspecialchars($date_depart); ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label" for="places">
                                    Places (<?php echo (int) $reservees; ?> réservée(s))
                                </label>
                                <input type="number" id="places" name="places" class="form-control"
                                       min="1" max="8"
                                       value="<?php echo htmlspecialchars($places); ?>" required>
                            </div>

                            <div class="col-6 mb-3">
                                <label class="form-label" for="prix">Prix par place (DT)</label>
                                <input type="text" id="prix" name="prix" class="form-control"
                                       value="<?php echo htmlspecialchars($prix); ?>" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning w-100">
                            Enregistrer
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
