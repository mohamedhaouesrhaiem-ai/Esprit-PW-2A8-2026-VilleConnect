<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/StatsTrajetC.php';
require_once __DIR__ . '/../../controllers/AvisTrajetC.php';

$mois = isset($_GET['mois']) ? (int) $_GET['mois'] : 6;
if (!in_array($mois, [3, 6, 12])) { $mois = 6; }

$statsC = new StatsTrajetC($mois);
$lignes = $statsC->getLignes();

if (isset($_GET['export'])) {
    // Excel exécute une cellule qui commence par = + - @ : on ajoute une apostrophe devant.
    $propre = function ($v) { return preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v; };
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="trajets_' . date('Y-m-d') . '.csv"');
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF"); // pour que Excel lise bien les accents
    fputcsv($f, ['N°', 'Départ', 'Arrivée', 'Date', 'Conducteur', 'Places', 'Réservées', 'À bord', 'Prix (DT)', 'Distance (km)', 'Statut'], ';', '"', '');
    foreach ($lignes as $t) {
        fputcsv($f, [$t['id'], $t['depart'], $t['arrivee'], date('d/m/Y H:i', strtotime($t['date_depart'])), $propre($t['conducteur']), $t['places'], $t['reservees'], $t['abord'],
            number_format((float) $t['prix'], 2, ',', ''), distanceTrajet($t['depart'], $t['arrivee']), $t['statut'] == 'actif' ? 'Actif' : 'Annulé'], ';', '"', '');
    }
    exit;
}
$s = $statsC->getResume($lignes);
$avisC = new AvisTrajetC();

$currentPage = 'trajet_stats';
$title = 'Statistiques trajets | VilleConnect Admin';
ob_start();
?>
<link href="../../assets/css/trajets.css" rel="stylesheet">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <h2 class="mb-0">Statistiques des trajets</h2>
    <div class="d-flex flex-wrap gap-2">
        <form method="GET">
            <select name="mois" class="form-select" aria-label="Période" onchange="this.form.submit()">
                <?php foreach ([3, 6, 12] as $m) { ?>
                    <option value="<?= $m ?>" <?= $m == $mois ? 'selected' : '' ?>><?= $m ?> derniers mois et à venir</option>
                <?php } ?>
            </select>
        </form>
        <a class="btn btn-success" href="?mois=<?= $mois ?>&export=csv"><i class="fa fa-file-csv me-1"></i>Exporter en CSV</a>
    </div>
</div>

<div class="tr-bilan bg-white rounded mb-4">
    <div><i class="fa fa-car-side"></i><strong><?= $s['trajets'] ?></strong><small>Trajets actifs</small></div>
    <div><i class="fa fa-chair"></i><strong><?= $s['remplissage'] ?> %</strong><small>Places remplies</small></div>
    <div><i class="fa fa-times-circle"></i><strong><?= $s['taux_annulation'] ?> %</strong><small>Trajets annulés</small></div>
    <div><i class="fa fa-leaf"></i><strong><?= nombreFr($s['co2']) ?> kg</strong><small>CO₂ économisé (estimation)</small></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7"><div class="p-4 bg-white rounded h-100">
        <h3 class="h5">Places proposées et réservées par mois</h3>
        <div style="position:relative;height:300px"><canvas id="chartMois" role="img" aria-label="Places proposées et réservées par mois"></canvas></div>
    </div></div>
    <div class="col-lg-5"><div class="p-4 bg-white rounded h-100">
        <h3 class="h5">Itinéraires les plus réservés</h3>
        <?php if (count($s['itineraires']) == 0) { ?><p>Aucune réservation sur cette période.</p><?php } ?>
        <?php $max = count($s['itineraires']) > 0 ? max($s['itineraires']) : 1; ?>
        <?php foreach ($s['itineraires'] as $nom => $nb) { ?>
            <div class="mb-3">
                <div class="d-flex justify-content-between"><span><?= htmlspecialchars($nom) ?></span><strong><?= (int) $nb ?></strong></div>
                <div class="tr-jauge"><i style="width:<?= round($nb / $max * 100) ?>%"></i></div>
            </div>
        <?php } ?>
    </div></div>
</div>

<h3 class="h5">Conducteurs les plus actifs</h3>
<table class="table table-bordered bg-white align-middle">
    <thead class="table-dark"><tr><th>Conducteur</th><th>Trajets actifs</th><th>Places réservées</th><th>Avis</th></tr></thead>
    <tbody>
        <?php foreach ($s['conducteurs'] as $c) { $b = $avisC->getBilan($c['id']); ?>
            <tr><td><?= htmlspecialchars($c['nom']) ?></td><td><?= $c['trajets'] ?></td><td><?= (int) $c['reservees'] ?></td><td><?= $b['nb_avis'] > 0 ? etoiles($b['note'], $b['nb_avis']) : 'Pas encore noté' ?></td></tr>
        <?php } ?>
    </tbody>
</table>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
// Les couleurs suivent le mode jour ou nuit (assets/js/vc.js)
new Chart(document.getElementById('chartMois'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_keys($s['mois'])) ?>,
        datasets: [
            { label: 'Réservées', data: <?= json_encode(array_map('intval', array_column($s['mois'], 'reservees'))) ?>, backgroundColor: '#2ECC71', borderRadius: 4, maxBarThickness: 34 },
            { label: 'Proposées', data: <?= json_encode(array_map('intval', array_column($s['mois'], 'places'))) ?>, backgroundColor: '#0B3C5D', borderRadius: 4, maxBarThickness: 34 }
        ]
    },
    options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: {} }, plugins: { legend: { position: 'bottom', labels: {} } } }
});
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
