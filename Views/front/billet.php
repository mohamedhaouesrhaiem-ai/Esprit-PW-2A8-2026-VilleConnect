<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/InscriptionC.php';

$ic = new InscriptionC();
$ec = new EvenementC();

$inscription = false;
if (isset($_GET['id'])) {
    $inscription = $ic->getInscription((int) $_GET['id']);
    if ($inscription && ($inscription['email_participant'] != strtolower($utilisateurConnecte['email']) || $inscription['statut'] != 'confirme')) {
        $inscription = false;
    }
}

$evenement = false;
if ($inscription) {
    $evenement = $ec->getEvenement($inscription['evenement_id']);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billet</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
<!-- Thème VilleConnect : vidéo 3D, boutons, FR/EN -->
<link href="../../assets/css/vc.css" rel="stylesheet">
<script src="../../assets/js/vc-lang.js"></script>
<script src="../../assets/js/vc.js"></script>
</head>
<body>
<div class="container py-5" style="max-width: 860px;">
    <?php if (!$evenement) { ?>
        <div class="alert alert-danger">Billet introuvable.</div>
    <?php } else { ?>
        <div class="vc-billet">
            <div class="corps">
                <span class="vc-logo"><i>VC</i>VilleConnect</span>
                <h2><?= htmlspecialchars($evenement['titre']) ?></h2>
                <p class="mb-4"><?= htmlspecialchars($evenement['lieu_nom']) ?>, <?= htmlspecialchars($evenement['lieu_ville']) ?></p>
                <h4 class="mb-1"><?= htmlspecialchars($inscription['nom_participant']) ?></h4>
                <p class="mb-0"><?= htmlspecialchars($inscription['email_participant']) ?></p>
            </div>
            <div class="souche">
                <h4><?= date('d/m/Y', strtotime($evenement['date_evenement'])) ?><br><?= date('H:i', strtotime($evenement['date_evenement'])) ?></h4>
                <p class="mb-0">Prix : <?= $ec->afficherPrix($evenement['prix']) ?></p>
                <strong>Référence : VC-<?= str_pad($inscription['id'], 5, '0', STR_PAD_LEFT) ?></strong>
            </div>
        </div>
        <div class="text-center mt-4 d-print-none">
            <button class="btn btn-primary" onclick="window.print()">Imprimer le billet</button>
        </div>
    <?php } ?>
</div>
</body>
</html>
