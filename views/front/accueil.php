<?php
// Page d'accueil : le rond-point 3D des six services de la ville.
require_once __DIR__ . '/../../includes/front/session.php';

function compter($sql) {
    try {
        return (int) config::getConnexion()->query($sql)->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

$services = [
    ['Événements', 'events.php', 'fa-calendar-alt', 'evenements', compter('SELECT COUNT(*) FROM Evenement WHERE date_evenement > NOW()') . ' à venir', 'Sorties, ateliers et concerts près de chez vous'],
    ['Signalements', 'signalements.php', 'fa-bullhorn', 'signalements', compter('SELECT COUNT(*) FROM Signalement WHERE statut_id = 3') . ' résolus', 'Un trou, une panne ? La mairie le voit aussitôt'],
    ['Commerces', 'commerces.php', 'fa-store', 'commerces', compter('SELECT COUNT(*) FROM Commerce') . ' commerces', 'Les boutiques du quartier et leurs promotions'],
    ['Trajets', 'trajets.php', 'fa-car-side', 'trajets', compter("SELECT COUNT(*) FROM Trajet WHERE statut = 'actif' AND date_depart > NOW()") . ' trajets disponibles', "Une place libre dans la voiture d'un voisin"],
    ['Réservations', 'reservations/index.php', 'fa-bookmark', 'reservations', compter('SELECT COUNT(*) FROM venues WHERE is_active = 1') . ' lieux à réserver', 'Terrain, salle, table : réservez votre créneau'],
    ['Réclamations', 'reclamations.php', 'fa-comment-dots', 'reclamations', '', 'Un souci ? Écrivez-nous et suivez la réponse'],
];

$pageTitle = 'VilleConnect';
$currentPage = 'accueil';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../../includes/front/head.php'; ?>
</head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>

    <main class="vc-accueil">
        <div>
            <h1>Toute la ville en un tour</h1>
            <p>Faites tourner le rond-point et choisissez un service.</p>
        </div>

        <div class="vc-scene">
            <div class="vc-roue">
                <?php foreach ($services as $n => $s) { ?>
                    <a class="vc-panneau" href="<?= $s[1] ?>" style="--n:<?= $n ?>;background-image:url(../../assets/img/services/<?= $s[3] ?>.jpg)">
                        <i class="fa <?= $s[2] ?>"></i>
                        <b><?= $s[0] ?></b>
                        <span><?= $s[5] ?></span>
                        <?php if ($s[4] != '') { ?><strong class="mt-2"><?= $s[4] ?></strong><?php } ?>
                    </a>
                <?php } ?>
            </div>
        </div>

        <div class="vc-commandes">
            <button type="button" class="btn btn-secondary" data-tour="-1" aria-label="Service précédent"><i class="fa fa-chevron-left"></i></button>
            <a id="vc-ouvrir" class="btn btn-verte" href="events.php">Ouvrir ce service</a>
            <button type="button" class="btn btn-secondary" data-tour="1" aria-label="Service suivant"><i class="fa fa-chevron-right"></i></button>
        </div>
    </main>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
