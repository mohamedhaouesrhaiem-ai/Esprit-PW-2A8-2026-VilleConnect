<?php
require_once __DIR__ . '/../../includes/front/session.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../controllers/AvisTrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
// On ne montre que des personnes qui ont publié au moins un trajet.
$sesTrajets = (new TrajetC())->getByConducteur($id);
if (count($sesTrajets) > 0) {
    $avisC = new AvisTrajetC();
    $bilan = $avisC->getBilan($id);
    $avis = $avisC->getByConducteur($id);
}

$pageTitle = 'Conducteur';
$currentPage = 'trajets';
$extraScripts = '';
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
        <?php if (count($sesTrajets) == 0) { ?>
            <div class="alert alert-warning">Conducteur introuvable. <a href="trajets.php">Voir les trajets</a></div>
        <?php } else { ?>
            <h2 class="mb-1"><?= htmlspecialchars($sesTrajets[0]['conducteur_nom']) ?></h2>
            <p class="mb-4"><?= etoiles($bilan['note'], $bilan['nb_avis']) ?></p>
            <?php require __DIR__ . '/../../includes/front/bilan_conducteur.php'; ?>
            <h3 class="h4 mt-5 mb-3">Avis des passagers</h3>
            <?php if (count($avis) == 0) { ?><p>Aucun avis pour le moment.</p><?php } ?>
            <?php foreach ($avis as $a) { ?>
                <div class="p-3 mb-3 bg-light rounded">
                    <span class="tr-etoiles" style="--note:<?= (int) $a['note'] ?>" role="img" aria-label="<?= (int) $a['note'] ?> / 5"></span>
                    <strong class="ms-2"><?= htmlspecialchars($a['prenom']) ?></strong>
                    <small class="text-muted ms-2"><?= htmlspecialchars($a['depart']) ?> → <?= htmlspecialchars($a['arrivee']) ?>, <?= date('d/m/Y', strtotime($a['date_avis'])) ?></small>
                    <?php if ($a['commentaire'] != '') { ?><p class="mb-0 mt-2"><?= htmlspecialchars($a['commentaire']) ?></p><?php } ?>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
</body>
</html>
