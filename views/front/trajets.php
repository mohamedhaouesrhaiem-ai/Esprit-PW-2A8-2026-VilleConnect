
<?php
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$controller = new TrajetC();

$depart = (isset($_GET['depart']) && is_string($_GET['depart'])) ? trim($_GET['depart']) : '';
$arrivee = (isset($_GET['arrivee']) && is_string($_GET['arrivee'])) ? trim($_GET['arrivee']) : '';
$date = (isset($_GET['date']) && is_string($_GET['date'])) ? trim($_GET['date']) : '';

$tri = (isset($_GET['tri']) && is_string($_GET['tri'])) ? $_GET['tri'] : 'date';

$errors = [];
if (isset($_GET['rechercher'])) {

    if ($depart == "") {
        $errors[] = "Veuillez choisir un lieu de départ.";
    }

    if ($arrivee == "") {
        $errors[] = "Veuillez choisir un lieu d'arrivée.";
    }
}
if ($date != "") {
    // Le format ET le jour doivent exister (2027-02-31 est refusé)
    $jour = DateTime::createFromFormat('Y-m-d', $date);
    if (!$jour || $jour->format('Y-m-d') != $date) {
        $errors[] = "Date invalide.";
        $date = "";
    }
}
if ($depart != "" && !in_array($depart, TrajetC::LIEUX)) {
    $errors[] = "Lieu de départ invalide.";
    $depart = "";
}
if ($arrivee != "" && !in_array($arrivee, TrajetC::LIEUX)) {
    $errors[] = "Lieu d'arrivée invalide.";
    $arrivee = "";
}
$trajets = [];
if (count($errors) == 0) {
    $trajets = $controller->rechercher($depart, $arrivee, $date, $tri);
}

$pageTitle = 'Trajets';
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
    <?php require_once __DIR__ . '/../../includes/front/mobilite_nav.php'; ?>
    <div class="container py-5">
        <?php
        foreach ($errors as $erreur) {
            echo "<div class='alert alert-danger'>";
            echo htmlspecialchars($erreur);
            echo "</div>";
        }
        ?>
    <form method="GET" id="formRecherche" class="row g-3 mb-5 p-4 bg-light rounded">
        <div class="col-md-6 col-lg">
            <label class="form-label" for="depart">Départ</label>
            <?= mobiliteLieuSelect($depart, 'depart', true) ?>
        </div>
        <div class="col-md-6 col-lg">
            <label class="form-label" for="arrivee">Arrivée</label>
                <?= mobiliteLieuSelect($arrivee, 'arrivee', true) ?>
        </div>
        <div class="col-md-6 col-lg">
            <label class="form-label" for="tri">Trier par</label>
            <select id="tri" name="tri" class="form-select">
                <?php foreach (['date' => 'Date de départ', 'prix' => 'Prix le plus bas', 'note' => 'Meilleure note', 'places' => 'Plus de places'] as $cle => $texte) { ?>
                    <option value="<?= $cle ?>" <?= $tri == $cle ? 'selected' : '' ?>><?= $texte ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-6 col-lg">
            <label class="form-label" for="date">Date</label>
            <input type="date" id="date" name="date" class="form-control" value="<?= htmlspecialchars($date) ?>">
        </div>
        <div class="col-lg-2 d-flex align-items-end">
            <button type="submit" name="rechercher" value="1"
            class="btn btn-primary w-100">Rechercher</button>
</div>

    </form>
    <?php
    if ($depart != "" && $arrivee != "" && count($errors) == 0) {
            echo mobiliteCarte($depart, $arrivee);
    }?>
    <?php
    if (count($trajets) == 0 && count($errors) == 0) {
        echo "<p class='text-center'>";
        echo "Aucun trajet disponible pour cette recherche.";
        echo "</p>";
    }
    if ($depart != "" && $arrivee != "" && $depart != $arrivee) { ?>
        <p class="text-center mb-4">
            <a class="btn btn-outline-primary" href="notifications_trajets.php?depart=<?= urlencode($depart) ?>&arrivee=<?= urlencode($arrivee) ?>">
                <i class="fa fa-bell me-2"></i>Me prévenir des prochains trajets
            </a>
        </p>
    <?php } ?>
    <div class="row g-4">
        <?php foreach ($trajets as $t): ?>
        <div class="col-lg-4 col-md-6">
        <div class="card p-3 h-100">
        <h5><?= htmlspecialchars($t['depart'])?>→
        <?= htmlspecialchars($t['arrivee']) ?>
        </h5>
        <p class="mb-1">
            <i class="fa fa-calendar text-primary me-2"></i>
            <?= htmlspecialchars(mobiliteDate($t['date_depart'])) ?>
        </p>

        <p class="mb-1">
        <i class="fa fa-user text-primary me-2"></i>
        Conducteur :
        <a href="conducteur.php?id=<?= (int) $t['conducteur_id'] ?>"><?= htmlspecialchars($t['conducteur_nom']) ?></a>
        <br><?= etoiles($t['note_moyenne'], $t['nb_avis']) ?>
        </p>
        <?php $km = distanceTrajet($t['depart'], $t['arrivee']); if ($km > 0) { ?>
        <p class="mb-1">
            <i class="fa fa-road text-primary me-2"></i>
            <?= $km ?> km, environ <?= texteDuree(dureeTrajet($km)) ?>
        </p>
        <p class="mb-1">
            <i class="fa fa-leaf text-success me-2"></i>
            <?= nombreFr(co2Economise($km)) ?> kg de CO₂ en moins par passager
        </p>
        <?php } ?>
        <p class="mb-1">
        <i class="fa fa-money-bill text-primary me-2"></i>
        <?= number_format((float)$t['prix'], 2, ',', ' ') ?> DT / place
        </p>
        <p class="mb-3">
            <span class="badge <?= $t['places_restantes'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                <?= (int)$t['places_restantes'] ?> place(s) libre(s)
            </span>

        </p>
        <?php if ($t['places_restantes'] > 0): ?>
            <a href="reserver.php?id=<?= (int)$t['id'] ?>" class="btn btn-primary mt-auto">Réserver</a>
        <?php else: ?>
            <a href="reserver.php?id=<?= (int)$t['id'] ?>" class="btn btn-outline-primary mt-auto">Rejoindre la liste d'attente</a>
        <?php endif; ?>

            </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>

</body>
</html>
