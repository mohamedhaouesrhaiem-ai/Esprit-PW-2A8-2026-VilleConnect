
<?php

require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$controller = new TrajetC();

$errors = array();

$depart = "";
$arrivee = "";
$date_depart = "";
$places = 3;
$prix = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $depart = mobiliteChamp('depart');
    $arrivee = mobiliteChamp('arrivee');
    $date_depart = mobiliteChamp('date_depart');
    $places = mobiliteChamp('places');
    $prix = mobiliteChamp('prix');

    $_POST['conducteur_id'] = $uid;
    $resultat = $controller->validate($_POST);
    $errors = $resultat[0];
    $d = $resultat[1];
    if (!mobiliteCsrfValide()) {
        $errors[] = "Formulaire expiré. Réessayez.";
    }
    if (count($errors) == 0) {
        $trajet = new Trajet(
            $uid,
            $d['depart'],
            $d['arrivee'],
            $d['date_depart'],
            $d['places'],
            $d['prix']
        );

        if ($controller->addTrajet($trajet)) {

            header('Location: mes_trajets.php?msg=cree');
            exit;
        } else {
            $errors[] = "Erreur lors de l'enregistrement.";
        }
    }
}
$pageTitle = 'Proposer un trajet';
$currentPage = 'trajets';
$extraScripts = '<script src="../../assets/js/validation-trajets.js"></script><script src="../../assets/js/trajets.js"></script>';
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
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <h2 class="mb-4">Proposer un trajet</h2>

                <?php if (count($errors) > 0) { ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $erreur) { ?>
                            <?php echo htmlspecialchars($erreur); ?><br>
                        <?php } ?>
                    </div>
                <?php } ?>

                <form method="POST" id="formTrajet" action="proposer_trajet.php" class="p-4 bg-light rounded">
                    <?php echo mobiliteChampCsrf(); ?>
                    <p>Conducteur : <strong><?php echo htmlspecialchars($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']); ?></strong></p>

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
                        <input type="datetime-local" id="date_depart" name="date_depart" class="form-control" value="<?php echo htmlspecialchars($date_depart); ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label" for="places">Places</label>
                            <input type="number" id="places" name="places" class="form-control" min="1" max="8" value="<?php echo htmlspecialchars($places); ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label" for="prix">Prix par place (DT)</label>
                            <input type="text" id="prix" name="prix" class="form-control" inputmode="decimal" value="<?php echo htmlspecialchars($prix); ?>" required>
                        </div>
                    </div>
                    <!-- Rempli par assets/js/trajets.js avec la réponse de estimation.php -->
                    <div id="estimation" class="tr-estimation mb-3" hidden>
                        <p><small>Distance estimée</small><strong data-e="km"></strong></p>
                        <p><small>Durée estimée</small><strong data-e="duree"></strong></p>
                        <p><small>CO₂ économisé par passager</small><strong data-e="co2"></strong></p>
                        <p><small>Prix conseillé par place</small><strong data-e="prix"></strong></p>
                        <button type="button" class="btn btn-outline-primary btn-sm">Utiliser ce prix</button>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Publier le trajet</button>
                </form>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
</body>
</html>