<?php
require_once __DIR__ . '/../../controllers/NotificationC.php';
require_once __DIR__ . '/../../controllers/NotificationTrajetC.php';

$notifC = new NotificationC();
$notifTrajetC = new NotificationTrajetC();
$listeNotifications = [];
$notificationsTrajets = [];
if ($utilisateurConnecte != null) {
    if (isset($_GET['lu'])) {
        foreach ($notifC->getNotificationsUtilisateur($utilisateurConnecte['id']) as $n) {
            if ($_GET['lu'] == 'tout' || $_GET['lu'] == $n['id']) {
                $notifC->marquerLue($n['id']);
            }
        }
    }
    if (isset($_GET['lu']) && $_GET['lu'] == 'tout') { $notifTrajetC->toutLire($utilisateurConnecte['id']); }
    $notificationsTrajets = $notifTrajetC->getListe($utilisateurConnecte['id'], 8);
    $listeNotifications = $notifC->getNotificationsUtilisateur($utilisateurConnecte['id']);
}
$nbNonLues = $notifC->compterNonLues($listeNotifications);
if ($utilisateurConnecte != null) { $nbNonLues += $notifTrajetC->compterNonLues($utilisateurConnecte['id']); }
?>
<details class="notif" <?php if (isset($_GET['notif'])) { echo 'open'; } ?>>
    <summary class="notif-cloche" title="Notifications">
        <img src="../../assets/img/cloche.svg" alt="Notifications" width="22" height="22">
        <?php if ($nbNonLues > 0) { ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= (int) $nbNonLues ?></span>
        <?php } ?>
    </summary>
    <div class="notif-panel">
        <div class="notif-titre">
            <span>Notifications</span>
            <?php if ($nbNonLues > 0) { ?>
                <a href="reclamations.php?notif=ouvert&lu=tout">Tout marquer comme lu</a>
            <?php } ?>
        </div>
        <?php if (empty($listeNotifications) && empty($notificationsTrajets)) { ?>
            <p class="notif-vide">Aucune notification.</p>
        <?php } ?>
        <?php foreach ($notificationsTrajets as $n) { ?>
            <a class="notif-item <?= $n['lu'] == 0 ? 'notif-nouvelle' : ''; ?>" href="notifications_trajets.php?ouvrir=<?= (int) $n['id']; ?>">
                <span class="notif-point"></span>
                <span><i class="fa fa-car-side me-1"></i><?= htmlspecialchars($n['message']) ?><small><?= date('d/m/Y H:i', strtotime($n['date_notification'])) ?></small></span>
            </a>
        <?php } ?>
        <?php foreach ($listeNotifications as $n) { ?>
            <?php if ($n['lu'] == 0) { ?>
                <a class="notif-item notif-nouvelle" href="reclamations.php?lu=<?= $n['id']; ?>#reclamation-<?= $n['reclamation_id']; ?>">
            <?php } else { ?>
                <a class="notif-item" href="reclamations.php#reclamation-<?= $n['reclamation_id']; ?>">
            <?php } ?>
                <span class="notif-point"></span>
                <span><?= htmlspecialchars((string) $n['message']) ?><small><?= htmlspecialchars((string) $n['date_notification']) ?></small></span>
            </a>
        <?php } ?>
    </div>
</details>
