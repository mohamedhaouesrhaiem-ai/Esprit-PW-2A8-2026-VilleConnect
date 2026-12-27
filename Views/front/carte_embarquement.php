<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../controllers/EmbarquementC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$resa = (new ReservationC())->getById($id);
$autorise = $resa && $resa['passager_id'] == $uid && $resa['statut'] == 'confirmee';
$carte = $autorise ? (new EmbarquementC())->getCarte($id) : false;

// La page demande toutes les 4 secondes si le conducteur a validé la carte.
if (isset($_GET['etat'])) {
    header('Content-Type: application/json');
    echo json_encode(['valide' => $carte && $carte['valide'] == 1]);
    exit;
}
if ($carte) {
    $km = distanceTrajet($resa['depart'], $resa['arrivee']);
}

$pageTitle = 'Carte d\'embarquement';
$currentPage = 'trajets';
$extraScripts = '<script src="../../assets/lib/qrcode.js"></script><script src="../../assets/js/trajets.js"></script>';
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
        <?php if (!$carte) { ?>
            <div class="alert alert-warning">Réservation introuvable ou annulée. <a href="mes_reservations.php">Mes réservations</a></div>
        <?php } else { ?>
            <h2 class="mb-2 text-center">Carte d'embarquement</h2>
            <p class="text-center text-muted mb-4">Montrez ce QR code au conducteur au moment du départ.</p>
            <div class="vc-billet tr-carte" id="carte" data-id="<?= $id ?>" data-valide="<?= (int) $carte['valide'] ?>">
                <div class="corps">
                    <span class="vc-logo"><i>VC</i>VilleConnect</span>
                    <h2><?= htmlspecialchars($resa['depart']) ?> → <?= htmlspecialchars($resa['arrivee']) ?></h2>
                    <div class="tr-infos">
                        <p><small>Départ le</small><strong><?= mobiliteDate($resa['date_depart']) ?></strong></p>
                        <p><small>Passager</small><strong><?= htmlspecialchars($resa['passager_nom']) ?></strong></p>
                        <p><small>Conducteur</small><strong><?= htmlspecialchars($resa['conducteur_nom']) ?></strong></p>
                        <p><small>Places</small><strong><?= (int) $resa['nb_places'] ?></strong></p>
                        <p><small>À payer au conducteur</small><strong><?= number_format($resa['prix'] * $resa['nb_places'], 2, ',', ' ') ?> DT</strong></p>
                        <?php if ($km > 0) { ?><p><small>Distance estimée</small><strong><?= $km ?> km</strong></p><?php } ?>
                    </div>
                </div>
                <div class="souche">
                    <div class="tr-qr" data-qr="VC-<?= htmlspecialchars($carte['code']) ?>" role="img" aria-label="QR code"></div>
                    <strong class="tr-code" data-vc-fixe><?= htmlspecialchars($carte['code']) ?></strong>
                    <span class="tr-bord"><i class="fa fa-check-circle me-1"></i><span>À bord</span></span>
                </div>
            </div>
            <div class="text-center mt-4 tr-sans-impression">
                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="fa fa-print me-2"></i>Imprimer</button>
                <a href="mes_reservations.php" class="btn btn-outline-primary">← Mes réservations</a>
            </div>
        <?php } ?>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
</body>
</html>
