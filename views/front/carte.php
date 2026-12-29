<?php
require_once __DIR__ . '/../../controllers/LieuC.php';

$lc = new LieuC();
$lieux = $lc->getLieux();
foreach ($lieux as $i => $l) {
    $lieux[$i]['nom'] = htmlspecialchars($l['nom']);
    $lieux[$i]['adresse'] = htmlspecialchars($l['adresse']);
    $lieux[$i]['ville'] = htmlspecialchars($l['ville']);
    $lieux[$i]['nb_evenements'] = $lc->compterEvenements($l['id']);
}

$pageTitle = 'Carte des lieux';
$currentPage = 'carte';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../../includes/front/head.php'; ?>
    <link rel="stylesheet" href="../../assets/lib/leaflet/leaflet.css">
</head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>

    <div class="container py-5" style="min-height: 60vh;">
        <h2 class="text-center mb-4">Carte des lieux en Tunisie</h2>
        <div id="carte" style="height: 550px;"></div>
        <div class="row mt-4">
            <?php foreach ($lieux as $l) { ?>
                <div class="col-md-4 mb-2">
                    <strong><?= $l['nom'] ?></strong><br>
                    <?= $l['adresse'] ?>, <?= $l['ville'] ?>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
    <script src="../../assets/lib/leaflet/leaflet.js"></script>
    <script src="../../assets/js/carte.js"></script>
    <script>
        afficherLieux(<?= json_encode($lieux) ?>);
    </script>
