<?php
require_once __DIR__ . '/../../controllers/NotificationC.php';

$notifC = new NotificationC();
if (isset($_GET['lu'])) {
    foreach ($notifC->getNotificationsAdmin() as $n) {
        if ($_GET['lu'] == 'tout' || $_GET['lu'] == $n['id']) {
            $notifC->marquerLue($n['id']);
        }
    }
}
$listeNotifications = $notifC->getNotificationsAdmin();
$nbNonLues = $notifC->compterNonLues($listeNotifications);
?>
<div class="notif">
    <?php if (isset($_GET['notif'])) { ?>
        <a class="notif-cloche" href="index.php?page=reclamations" title="Fermer">
    <?php } else { ?>
        <a class="notif-cloche" href="index.php?page=reclamations&notif=ouvert" title="Notifications">
    <?php } ?>
        <img src="../../assets/img/cloche.svg" alt="Notifications" width="22" height="22">
        <?php if ($nbNonLues > 0) { ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= htmlspecialchars((string) $nbNonLues) ?></span>
        <?php } ?>
    </a>

    <?php if (isset($_GET['notif'])) { ?>
    <div class="notif-panel">
        <div class="notif-titre">
            <span>Notifications</span>
            <?php if ($nbNonLues > 0) { ?>
                <a href="index.php?page=reclamations&notif=ouvert&lu=tout">Tout marquer comme lu</a>
            <?php } ?>
        </div>
        <?php if (empty($listeNotifications)) { ?>
            <p class="notif-vide">Aucune notification.</p>
        <?php } ?>
        <?php foreach ($listeNotifications as $n) { ?>
            <?php if ($n['lu'] == 0) { ?>
                <a class="notif-item notif-nouvelle" href="index.php?page=reclamation&id=<?= $n['reclamation_id']; ?>&lu=<?= $n['id']; ?>">
            <?php } else { ?>
                <a class="notif-item" href="index.php?page=reclamation&id=<?= $n['reclamation_id']; ?>">
            <?php } ?>
                <span class="notif-point"></span>
                <span><?= htmlspecialchars((string) $n['message']) ?><small><?= htmlspecialchars((string) $n['date_notification']) ?></small></span>
            </a>
        <?php } ?>
    </div>
    <?php } ?>
</div>
