<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/EvenementC.php';

$ec = new EvenementC();
$stats = $ec->getStatistiques();

$currentPage = 'stats_events';
$title = 'Statistiques événements | VilleConnect Admin';
ob_start();
?>
<link href="../../assets/css/trajets.css" rel="stylesheet">
<h2 class="mb-4">Statistiques des événements</h2>

<div class="tr-bilan bg-white rounded mb-4">
    <div><i class="fa fa-calendar-alt"></i><strong><?= (int) $stats['nb_evenements'] ?></strong><small>Événements (<?= (int) $stats['nb_a_venir'] ?> à venir)</small></div>
    <div><i class="fa fa-user-check"></i><strong><?= (int) $stats['nb_confirmes'] ?></strong><small>Inscriptions confirmées</small></div>
    <div><i class="fa fa-hourglass-half"></i><strong><?= (int) $stats['nb_attente'] ?></strong><small>En liste d'attente</small></div>
    <div><i class="fa fa-coins"></i><strong><?= number_format((float) $stats['revenus'], 2, ',', ' ') ?> DT</strong><small>Recettes des inscriptions</small></div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h5>Taux de remplissage global</h5>
        <p class="mb-2"><strong><?= (int) $stats['taux_moyen'] ?> %</strong></p>
        <div class="tr-jauge"><i style="width: <?= min(100, (int) $stats['taux_moyen']) ?>%"></i></div>
    </div>
</div>

<div class="row">
    <div class="col-md-5 mb-4">
        <h5>Événements les plus populaires</h5>
        <table class="table table-bordered bg-white">
            <thead class="table-dark"><tr><th>Événement</th><th>Inscrits</th></tr></thead>
            <tbody>
                <?php foreach ($stats['populaires'] as $p) { ?>
                <tr>
                    <td><?= htmlspecialchars($p['titre']) ?></td>
                    <td><?= $p['total'] ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <div class="col-md-7 mb-4">
        <h5>Activité par lieu</h5>
        <table class="table table-bordered bg-white">
            <thead class="table-dark"><tr><th>Lieu</th><th>Ville</th><th>Événements</th><th>Inscrits</th></tr></thead>
            <tbody>
                <?php foreach ($stats['par_lieu'] as $l) { ?>
                <tr>
                    <td><?= htmlspecialchars($l['nom']) ?></td>
                    <td><?= htmlspecialchars($l['ville']) ?></td>
                    <td><?= $l['nb_evenements'] ?></td>
                    <td><?= $l['nb_inscrits'] ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
