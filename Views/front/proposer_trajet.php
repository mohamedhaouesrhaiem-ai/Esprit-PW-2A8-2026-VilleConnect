<?php
require_once __DIR__ . '/../includes/front_guard.php';
require_once __DIR__ . '/../../Controllers/TrajetC.php';
require_once __DIR__ . '/../includes/mobilite_helpers.php';

$controller = new TrajetC();

$errors = array();
$in = array('depart' => '', 'arrivee' => '', 'date_depart' => '', 'places' => 3, 'prix' => '');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    foreach ($in as $nom => $valeur) {
        if (isset($_POST[$nom])) {
            $in[$nom] = $_POST[$nom];
        }
    }

    $_POST['conducteur_id'] = $uid;

    $resultat = $controller->validate($_POST);
    $errors = $resultat[0];
    $d = $resultat[1];

    if (count($errors) == 0) {
        $trajet = new Trajet($uid, $d['depart'], $d['arrivee'], $d['date_depart'], $d['places'], $d['prix']);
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
$extraScripts = '<script src="../assets/js/validation-trajets.js"></script>';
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
        <div class="row justify-content-center"><div class="col-md-6">
            <h2 class="text-center mb-4">Proposer un trajet</h2>

            <?php if (count($errors) > 0) { ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $erreur) { ?>
                        <?php echo htmlspecialchars($erreur); ?><br>
                    <?php } ?>
                </div>
            <?php } ?>

            <form method="POST" id="formTrajet" action="proposer_trajet.php">
                <p class="text-muted">Conducteur : <strong><?php echo htmlspecialchars($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']); ?></strong></p>

                <div class="mb-3"><label class="form-label">Départ</label><?php echo mobiliteLieuSelect($in['depart'], 'depart'); ?></div>
                <div class="mb-3"><label class="form-label">Arrivée</label><?php echo mobiliteLieuSelect($in['arrivee'], 'arrivee'); ?></div>
                <div class="mb-3">
                    <label class="form-label">Date et heure de départ</label>
                    <input type="datetime-local" name="date_depart" class="form-control" value="<?php echo htmlspecialchars($in['date_depart']); ?>" required>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Places</label>
                        <input type="number" name="places" class="form-control" min="1" max="8" value="<?php echo htmlspecialchars($in['places']); ?>" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Prix par place (DT)</label>
                        <input type="text" name="prix" class="form-control" value="<?php echo htmlspecialchars($in['prix']); ?>" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100">Publier le trajet</button>
            </form>
        </div></div>
    </div>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>