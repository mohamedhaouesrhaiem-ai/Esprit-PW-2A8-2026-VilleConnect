<?php
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/../../Controllers/EvenementC.php';

$ec = new EvenementC();
$stats = $ec->getStatistiques();

$currentPage = 'stats_events';
ob_start();
?>
<h2 class="mb-4">Statistiques des événements</h2>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card text-center"><div class="card-body">
            <h3><?= $stats['nb_evenements'] ?></h3>
            <p class="mb-0">Événements (<?= $stats['nb_a_venir'] ?> à venir)</p>
        </div></div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center"><div class="card-body">
            <h3><?= $stats['nb_confirmes'] ?></h3>
            <p class="mb-0">Inscriptions confirmées</p>
        </div></div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center"><div class="card-body">
            <h3><?= $stats['nb_attente'] ?></h3>
            <p class="mb-0">En liste d'attente</p>
        </div></div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center"><div class="card-body">
            <h3><?= $stats['revenus'] ?> DT</h3>
            <p class="mb-0">Recettes des inscriptions</p>
        </div></div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h5>Taux de remplissage global</h5>
        <div class="progress" style="height: 24px;">
            <div class="progress-bar bg-success" style="width: <?= $stats['taux_moyen'] ?>%;"><?= $stats['taux_moyen'] ?>%</div>
        </div>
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
