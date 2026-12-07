<?php
require_once __DIR__ . '/../includes/front_guard.php';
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
if ($trajet && (int) $trajet['conducteur_id'] == $uid && $trajet['statut'] == 'actif' && strtotime($trajet['date_depart']) > time()) {
    $autorise = true;
}

$errors = array();
$reservees = 0;
$ancienneDate = '';

if ($autorise) {
    $reservees = $resaC->getPlacesReservees($id);
    $ancienneDate = date('Y-m-d\TH:i', strtotime($trajet['date_depart']));
    $in = array(
        'depart'      => $trajet['depart'],
        'arrivee'     => $trajet['arrivee'],
        'date_depart' => $ancienneDate,
        'places'      => $trajet['places'],
        'prix'        => $trajet['prix']
    );

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        foreach ($in as $nom => $valeur) {
            if (isset($_POST[$nom])) {
                $in[$nom] = $_POST[$nom];
            }
        }
        $_POST['conducteur_id'] = $uid;    

        $resultat = $controller->validate($_POST, $ancienneDate,$id);
        $errors = $resultat[0];
        $d = $resultat[1];

        if ($d['places'] !== false && $d['places'] < $reservees) {
            $errors[] = "Impossible de descendre sous " . $reservees . " place(s) : elles sont déjà réservées.";
        }

        if (count($errors) == 0) {
            $nouveau = new Trajet($uid, $d['depart'], $d['arrivee'], $d['date_depart'], $d['places'], $d['prix']);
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
            <h2 class="text-center mb-4">Modifier un trajet</h2>

            <?php if (!$autorise) { ?>
                <div class="alert alert-warning">Trajet introuvable, annulé, déjà parti, ou vous n'en êtes pas le conducteur. <a href="mes_trajets.php">Mes trajets</a></div>
            <?php } else { ?>

                <?php if (count($errors) > 0) { ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $erreur) { ?>
                            <?php echo htmlspecialchars($erreur); ?><br>
                        <?php } ?>
                    </div>
                <?php } ?>

                <form method="POST" id="formTrajet"
                      data-date-initiale="<?php echo htmlspecialchars($ancienneDate); ?>"
                      data-reservees="<?php echo (int) $reservees; ?>"
                      action="modifier_trajet.php?id=<?php echo (int) $id; ?>">
                    <div class="mb-3"><label class="form-label">Départ</label><?php echo mobiliteLieuSelect($in['depart'], 'depart'); ?></div>
                    <div class="mb-3"><label class="form-label">Arrivée</label><?php echo mobiliteLieuSelect($in['arrivee'], 'arrivee'); ?></div>
                    <div class="mb-3">
                        <label class="form-label">Date et heure de départ</label>
                        <input type="datetime-local" name="date_depart" class="form-control" value="<?php echo htmlspecialchars($in['date_depart']); ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Places (<?php echo (int) $reservees; ?> réservée(s))</label>
                            <input type="number" name="places" class="form-control" min="1" max="8" value="<?php echo htmlspecialchars($in['places']); ?>" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Prix par place (DT)</label>
                            <input type="text" name="prix" class="form-control" value="<?php echo htmlspecialchars($in['prix']); ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Enregistrer</button>
                </form>
            <?php } ?>
        </div></div>
    </div>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>