
<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../controllers/EmbarquementC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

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
if ($trajet && $trajet['conducteur_id'] == $uid) {
    $autorise = true;
}

$reservations = [];
if ($autorise) {
    $embarquementC = new EmbarquementC();
    // Code scanné ou tapé par le conducteur
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $resultat = mobiliteCsrfValide() ? $embarquementC->valider(mobiliteChamp('code'), $id, $uid) : [false, "Formulaire expiré. Réessayez."];
    }
    $reservations = $resaC->getByTrajet($id);
    $abord = $embarquementC->getByTrajet($id);
    $attentes = (new AttenteTrajetC())->getByTrajet($id);
    $attendus = 0;
    $presents = 0;
    foreach ($reservations as $r) {
        if ($r['statut'] == 'confirmee') {
            $attendus += $r['nb_places'];
            if (!empty($abord[$r['id']])) { $presents += $r['nb_places']; }
        }
    }
    $ecart = strtotime($trajet['date_depart']) - time();
    $ouvert = $trajet['statut'] == 'actif' && $ecart <= 7200 && $ecart >= -43200;
}

$pageTitle = 'Réservations du trajet';
$currentPage = 'trajets';
$extraScripts = '<script src="../../assets/lib/jsQR.js"></script><script src="../../assets/js/trajets.js"></script>';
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
        <?php if (!$autorise) { ?>
            <div class="alert alert-warning">
                Trajet introuvable ou vous n'en êtes pas le conducteur.
                <a href="mes_trajets.php">Mes trajets</a>
            </div>
        <?php } else { ?>
            <h2 class="mb-1">Réservations</h2>
            <p class="text-muted">
                <?php echo htmlspecialchars($trajet['depart']); ?> →
                <?php echo htmlspecialchars($trajet['arrivee']); ?>
                · <?php echo htmlspecialchars(mobiliteDate($trajet['date_depart'])); ?>
                · <?php echo (int) $trajet['places_restantes']; ?>/<?php echo (int) $trajet['places']; ?> place(s) libre(s)
            </p>

            <?php if (isset($resultat)) { ?>
                <div class="alert alert-<?php echo $resultat[0] ? 'success' : 'danger'; ?>"><?php echo htmlspecialchars($resultat[1]); ?></div>
            <?php } ?>
            <?php if ($ouvert && $attendus > 0) { ?>
                <div class="p-4 mb-4 bg-light rounded tr-embarquement">
                    <div>
                        <h3 class="h5">Embarquement</h3>
                        <p class="mb-2"><strong><?php echo $presents; ?> / <?php echo $attendus; ?></strong> <span>à bord</span></p>
                        <div class="tr-jauge"><i style="width:<?php echo round($presents / $attendus * 100); ?>%"></i></div>
                        <form method="POST" id="formCode" class="d-flex gap-2 mt-3">
                            <?php echo mobiliteChampCsrf(); ?>
                            <input type="text" name="code" class="form-control tr-saisie" maxlength="6" placeholder="Code" aria-label="Code du passager" autocomplete="off" required>
                            <button type="submit" class="btn btn-primary">Valider</button>
                        </form>
                    </div>
                    <div class="tr-scan">
                        <video id="camera" muted playsinline hidden></video>
                        <button type="button" id="scanner" class="btn btn-success"><i class="fa fa-qrcode me-2"></i>Scanner le QR code</button>
                        <label class="btn btn-outline-primary">Choisir une photo du QR code<input type="file" id="photoQr" accept="image/*" hidden></label>
                        <p id="messageScan" class="mb-0" role="status"></p>
                    </div>
                </div>
            <?php } elseif ($trajet['statut'] == 'actif' && $ecart > 7200) { ?>
                <p class="text-muted">L'embarquement (scan des QR codes) ouvre 2 heures avant le départ.</p>
            <?php } ?>

            <?php if (count($reservations) == 0) { ?>
                <p>Aucune réservation pour le moment.</p>
            <?php } else { ?>
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>Passager</th>
                            <th>Places</th>
                            <th>Réservé le</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $r) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($r['passager_nom']); ?></td>
                                <td><?php echo (int) $r['nb_places']; ?></td>
                                <td><?php echo htmlspecialchars(mobiliteDate($r['date_reservation'])); ?></td>
                                <td>
                                    <?php if ($r['statut'] == 'confirmee' && !empty($abord[$r['id']])) { ?>
                                        <span class="badge bg-primary">À bord</span>
                                    <?php } elseif ($r['statut'] == 'confirmee') { ?>
                                        <span class="badge bg-success">Confirmée</span>
                                    <?php } else { ?>
                                        <span class="badge bg-secondary">Annulée</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>

            <?php if (count($attentes) > 0 && $ecart > 0) { ?>
                <h3 class="h5 mt-4">Liste d'attente</h3>
                <ol><?php foreach ($attentes as $a) { ?><li><?php echo htmlspecialchars($a['passager_nom']); ?>, <?php echo (int) $a['nb_places']; ?> place(s)</li><?php } ?></ol>
            <?php } ?>
            <a href="mes_trajets.php" class="btn btn-outline-primary">← Mes trajets</a>
        <?php } ?>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
</body>
</html>
