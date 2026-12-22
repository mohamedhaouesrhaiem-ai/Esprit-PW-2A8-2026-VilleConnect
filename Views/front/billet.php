<?php
require_once __DIR__ . '/../includes/front_guard.php';
require_once __DIR__ . '/../../Controllers/InscriptionC.php';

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
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 600px;">
    <?php if (!$evenement) { ?>
        <div class="alert alert-danger">Billet introuvable.</div>
    <?php } else { ?>
        <div class="bg-white p-4 text-center" style="border: 3px dashed #06BBCC;">
            <h6 class="text-primary">VilleConnect</h6>
            <h2><?= htmlspecialchars($evenement['titre']) ?></h2>
            <p class="mb-1"><?= date('d/m/Y à H:i', strtotime($evenement['date_evenement'])) ?></p>
            <p><?= htmlspecialchars($evenement['lieu_nom']) ?>, <?= htmlspecialchars($evenement['lieu_ville']) ?></p>
            <hr>
            <h4><?= htmlspecialchars($inscription['nom_participant']) ?></h4>
            <p><?= htmlspecialchars($inscription['email_participant']) ?></p>
            <p>Prix : <?= $ec->afficherPrix($evenement['prix']) ?></p>
            <h3>Référence : VC-<?= str_pad($inscription['id'], 5, '0', STR_PAD_LEFT) ?></h3>
        </div>
        <div class="text-center mt-3 d-print-none">
            <button class="btn btn-primary" onclick="window.print()">Imprimer le billet</button>
        </div>
    <?php } ?>
</div>
</body>
</html>
