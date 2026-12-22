<?php
require_once '../../Controllers/NotificationC.php';

$notifC = new NotificationC();
$listeNotifications = [];
if ($utilisateurConnecte != null) {
    if (isset($_GET['lu'])) {
        foreach ($notifC->getNotificationsUtilisateur($utilisateurConnecte['id']) as $n) {
            if ($_GET['lu'] == 'tout' || $_GET['lu'] == $n['id']) {
                $notifC->marquerLue($n['id']);
            }
        }
    }
    $listeNotifications = $notifC->getNotificationsUtilisateur($utilisateurConnecte['id']);
}
$nbNonLues = $notifC->compterNonLues($listeNotifications);
?>
<div class="notif">
    <?php if (isset($_GET['notif'])) { ?>
        <a class="notif-cloche" href="reclamations.php" title="Fermer">
    <?php } else { ?>
        <a class="notif-cloche" href="reclamations.php?notif=ouvert" title="Notifications">
    <?php } ?>
        <img src="../assets/img/cloche.svg" alt="Notifications" width="22" height="22">
        <?php if ($nbNonLues > 0) { ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $nbNonLues; ?></span>
        <?php } ?>
    </a>

    <?php if (isset($_GET['notif'])) { ?>
    <div class="notif-panel">
        <div class="notif-titre">
            <span>Notifications</span>
            <?php if ($nbNonLues > 0) { ?>
                <a href="reclamations.php?notif=ouvert&lu=tout">Tout marquer comme lu</a>
            <?php } ?>
        </div>
        <?php if (empty($listeNotifications)) { ?>
            <p class="notif-vide">Aucune notification.</p>
        <?php } ?>
        <?php foreach ($listeNotifications as $n) { ?>
            <?php if ($n['lu'] == 0) { ?>
                <a class="notif-item notif-nouvelle" href="reclamations.php?lu=<?= $n['id']; ?>#reclamation-<?= $n['reclamation_id']; ?>">
            <?php } else { ?>
                <a class="notif-item" href="reclamations.php#reclamation-<?= $n['reclamation_id']; ?>">
            <?php } ?>
                <span class="notif-point"></span>
                <span><?= $n['message']; ?><small><?= $n['date_notification']; ?></small></span>
            </a>
        <?php } ?>
    </div>
    <?php } ?>
</div>
