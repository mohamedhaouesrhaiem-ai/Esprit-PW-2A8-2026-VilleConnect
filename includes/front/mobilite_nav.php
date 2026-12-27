<?php
$page = basename($_SERVER['PHP_SELF']);
?>
<div class="container-fluid page-header py-4 mb-4">
    <div class="container py-2 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge bg-success mb-2"><i class="fa fa-car-side me-1"></i>Mobilité douce &amp; Covoiturage</span>
            <a href="trajets.php" class="text-decoration-none">
                <h1 class="h2 text-white mb-0">Trajets &amp; Covoiturage</h1>
            </a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="trajets.php"
               class="btn btn-sm <?= $page == 'trajets.php' ? 'btn-success' : 'btn-outline-light' ?>">
                Rechercher
            </a>
            <a href="proposer_trajet.php"
               class="btn btn-sm <?= $page == 'proposer_trajet.php' ? 'btn-success' : 'btn-outline-light' ?>">
                Proposer un trajet
            </a>
            <a href="mes_trajets.php"
               class="btn btn-sm <?= $page == 'mes_trajets.php' ? 'btn-success' : 'btn-outline-light' ?>">
                Mes trajets
            </a>
            <a href="mes_reservations.php"
               class="btn btn-sm <?= $page == 'mes_reservations.php' ? 'btn-success' : 'btn-outline-light' ?>">
                Mes réservations
            </a>
            <a href="notifications_trajets.php"
               class="btn btn-sm <?= $page == 'notifications_trajets.php' ? 'btn-success' : 'btn-outline-light' ?>">
                Alertes
            </a>
        </div>
    </div>
</div>
