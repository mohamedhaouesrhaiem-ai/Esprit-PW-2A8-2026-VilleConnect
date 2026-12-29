<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../controllers/AlerteTrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$notifsTrajets = new NotificationTrajetC();
$alerteC = new AlerteTrajetC();

// Clic dans la cloche : la notification devient lue, puis on va à la bonne page.
if (isset($_GET['ouvrir'])) {
    $lien = $notifsTrajets->ouvrir((int) $_GET['ouvrir'], $uid);
    header('Location: ' . ($lien ? $lien : 'notifications_trajets.php'));
    exit;
}

$message = '';
$type = 'success';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!mobiliteCsrfValide()) {
        $type = 'danger';
        $message = "Formulaire expiré. Réessayez.";
    } elseif (isset($_POST['supprimer_id'])) {
        $alerteC->supprimer((int) mobiliteChamp('supprimer_id'), $uid);
        header('Location: notifications_trajets.php?msg=alerte_supprimee');
        exit;
    } elseif (isset($_POST['tout_lire'])) {
        $notifsTrajets->toutLire($uid);
    } else {
        $resultat = $alerteC->ajouter(new AlerteTrajet($uid, mobiliteChamp('depart'), mobiliteChamp('arrivee')));
        $type = $resultat[0] ? 'success' : 'danger';
        $message = $resultat[1];
    }
}
$alertes = $alerteC->getByUtilisateur($uid);
$notifications = $notifsTrajets->getListe($uid);
$depart = isset($_GET['depart']) && is_string($_GET['depart']) ? $_GET['depart'] : '';
$arrivee = isset($_GET['arrivee']) && is_string($_GET['arrivee']) ? $_GET['arrivee'] : '';

$pageTitle = 'Alertes trajets';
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
    <div class="container py-5" style="min-height: 60vh;">
        <?= isset($_GET['msg']) && is_string($_GET['msg']) ? mobiliteFlash($_GET['msg']) : '' ?>
        <?php if ($message != '') { ?><div class="alert alert-<?= $type ?>"><?= htmlspecialchars($message) ?></div><?php } ?>
        <div class="row gx-lg-5 gy-5">
            <div class="col-lg-5">
                <h2 class="h3 mb-3">Mes alertes</h2>
                <form method="POST" id="formAlerte" action="notifications_trajets.php" class="p-4 bg-light rounded mb-4">
                    <?= mobiliteChampCsrf() ?>
                    <p>Prévenez-moi quand un trajet est publié :</p>
                    <div class="mb-3">
                        <label class="form-label" for="depart">Départ</label>
                        <?= mobiliteLieuSelect($depart, 'depart') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="arrivee">Arrivée</label>
                        <?= mobiliteLieuSelect($arrivee, 'arrivee') ?>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-bell me-2"></i>Créer une alerte</button>
                </form>
                <?php foreach ($alertes as $a) { ?>
                    <div class="d-flex justify-content-between align-items-center p-3 mb-2 bg-light rounded">
                        <strong><?= htmlspecialchars($a['depart']) ?> → <?= htmlspecialchars($a['arrivee']) ?></strong>
                        <form method="POST" action="notifications_trajets.php">
                            <?= mobiliteChampCsrf() ?>
                            <input type="hidden" name="supprimer_id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cette alerte ?')">Supprimer</button>
                        </form>
                    </div>
                <?php } ?>
            </div>
            <div class="col-lg-7">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h3 mb-0">Mes notifications</h2>
                    <?php if ($notifsTrajets->compterNonLues($uid) > 0) { ?>
                        <form method="POST" action="notifications_trajets.php"><?= mobiliteChampCsrf() ?>
                            <button type="submit" name="tout_lire" value="1" class="btn btn-outline-primary btn-sm">Tout marquer comme lu</button>
                        </form>
                    <?php } ?>
                </div>
                <?php if (count($notifications) == 0) { ?>
                    <p>Aucune notification. Créez une alerte ou réservez un trajet.</p>
                <?php } else { ?>
                    <div class="bg-light rounded tr-liste">
                    <?php foreach ($notifications as $n) { ?>
                        <a class="notif-item <?= $n['lu'] ? '' : 'notif-nouvelle' ?>" href="notifications_trajets.php?ouvrir=<?= (int) $n['id'] ?>">
                            <span class="notif-point"></span>
                            <span><?= htmlspecialchars($n['message']) ?><small><?= mobiliteDate($n['date_notification']) ?></small></span>
                        </a>
                    <?php } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
</body>
</html>
