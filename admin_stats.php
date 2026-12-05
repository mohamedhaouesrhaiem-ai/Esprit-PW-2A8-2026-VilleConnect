<?php
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/../../Controllers/SignalementC.php';

$controller = new SignalementC();
$stats = $controller->getStatsData();

$currentPage = 'signalements';
$title = 'Statistiques & Carte | VilleConnect Admin';
$h = function ($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };

$avgText = 'N/A';
if ($stats['avgResolutionHours'] !== null) {
    $hrs = (float) $stats['avgResolutionHours'];
    $avgText = $hrs >= 24 ? round($hrs / 24, 1) . ' j' : $hrs . ' h';
}

ob_start();
?>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<link href="../assets/css/signalements.css" rel="stylesheet">

<div class="sig-admin">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <h2 class="mb-0">Statistiques &amp; Carte des signalements</h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="admin_signalements.php" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-list me-1"></i>Signalements
            </a>
            <a href="admin_stats.php" class="btn btn-primary btn-sm">
                <i class="fa fa-chart-pie me-1"></i>Statistiques &amp; Carte
            </a>
            <a href="admin_categories.php" class="btn btn-outline-primary btn-sm">
                <i class="fa fa-tags me-1"></i>Catégories
            </a>
            <a href="admin_signalements_export.php?format=csv" class="btn btn-success btn-sm">
                <i class="fa fa-file-csv me-1"></i>Export CSV
            </a>
            <a href="admin_signalements_export.php?format=pdf" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="fa fa-file-pdf me-1"></i>Export PDF
            </a>
        </div>
    </div>

    <!-- KPIs principaux -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total signalements</div>
                    <div class="fs-2 stat-number"><?= (int) $stats['total'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Taux de résolution</div>
                    <div class="fs-2 stat-number text-success"><?= $h($stats['tauxResolution']) ?> %</div>
                    <small class="text-muted"><?= (int) $stats['resolus'] ?> résolu(s)</small>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Temps moyen de résolution</div>
                    <div class="fs-2 stat-number"><?= $h($avgText) ?></div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Soutiens citoyens ("Moi aussi")</div>
                    <div class="fs-2 stat-number" style="color:#F39C12;"><?= (int) $stats['totalSoutiens'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphiques Chart.js -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm p-3 h-100">
                <h5 class="mb-3">Signalements par catégorie</h5>
                <canvas id="chartCategorie" height="220"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm p-3 h-100">
                <h5 class="mb-3">Signalements par statut</h5>
                <canvas id="chartStatut" height="220"></canvas>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card shadow-sm p-3 h-100">
                <h5 class="mb-3">Évolution mensuelle</h5>
                <canvas id="chartMois" height="200"></canvas>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm p-3 h-100">
                <h5 class="mb-3">Répartition par priorité</h5>
                <canvas id="chartPriorite" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Carte complète Leaflet -->
    <div class="card shadow-sm p-3">
        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
            <h5 class="mb-0">Carte des signalements géolocalisés (<?= count($stats['pointsCarte']) ?>)</h5>
            <div class="small">
                <span class="sig-badge sig-st-1">En attente</span>
                <span class="sig-badge sig-st-2">En cours</span>
                <span class="sig-badge sig-st-3">Résolu</span>
            </div>
        </div>
        <div id="sig-stats-map" class="sig-map-viewer" style="height: 420px;"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin=""></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="../assets/js/signalements.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var stats = <?= json_encode($stats, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    // 1. Par catégorie
    new Chart(document.getElementById('chartCategorie'), {
        type: 'doughnut',
        data: {
            labels: stats.parCategorie.map(function (r) { return r.nom; }),
            datasets: [{
                data: stats.parCategorie.map(function (r) { return parseInt(r.total, 10); }),
                backgroundColor: ['#0B3C5D', '#F39C12', '#2ECC71', '#145a86', '#6c7a89', '#e74c3c']
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // 2. Par statut
    new Chart(document.getElementById('chartStatut'), {
        type: 'bar',
        data: {
            labels: stats.parStatut.map(function (r) { return r.nom; }),
            datasets: [{
                label: 'Signalements',
                data: stats.parStatut.map(function (r) { return parseInt(r.total, 10); }),
                backgroundColor: ['#6c7a89', '#F39C12', '#2ECC71'],
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    // 3. Par mois
    new Chart(document.getElementById('chartMois'), {
        type: 'line',
        data: {
            labels: stats.parMois.map(function (r) { return r.mois; }),
            datasets: [{
                label: 'Signalements reçus',
                data: stats.parMois.map(function (r) { return parseInt(r.total, 10); }),
                borderColor: '#0B3C5D',
                backgroundColor: 'rgba(11, 60, 93, 0.15)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    // 4. Par priorité
    var prioColors = { 'Urgente': '#e74c3c', 'Normale': '#145a86', 'Faible': '#6c7a89' };
    new Chart(document.getElementById('chartPriorite'), {
        type: 'bar',
        data: {
            labels: stats.parPriorite.map(function (r) { return r.priorite; }),
            datasets: [{
                label: 'Nombre',
                data: stats.parPriorite.map(function (r) { return parseInt(r.total, 10); }),
                backgroundColor: stats.parPriorite.map(function (r) { return prioColors[r.priorite] || '#0B3C5D'; }),
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    // Carte Leaflet
    SigModule.initLeafletViewer('sig-stats-map', stats.pointsCarte || []);
});
</script>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
