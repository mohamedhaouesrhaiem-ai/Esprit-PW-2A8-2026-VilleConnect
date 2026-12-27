<?php
// $currentPage est fourni par le Controller ou par la page
if (!isset($currentPage)) {
    $currentPage = 'events';
}
// La sidebar peut être affichée depuis Controller::render() : on relit l'administrateur connecté.
require_once __DIR__ . '/admin_guard.php';
global $utilisateurConnecte;

$menu = [
    ['cle' => 'reclamations', 'lien' => 'index.php?page=reclamations',    'texte' => 'Réclamations',         'icon' => 'fa-comment-dots'],
    ['cle' => 'events',       'lien' => 'admin_events.php',               'texte' => 'Événements',           'icon' => 'fa-calendar-alt'],
    ['cle' => 'stats_events', 'lien' => 'admin_stats_events.php',         'texte' => 'Statistiques événements', 'icon' => 'fa-chart-bar'],
    ['cle' => 'lieux',        'lien' => 'admin_lieux.php',                'texte' => 'Lieux',                'icon' => 'fa-map-pin'],
    ['cle' => 'signalements', 'lien' => 'admin_signalements.php',         'texte' => 'Signalements',         'icon' => 'fa-bullhorn'],
    ['cle' => 'commerces',    'lien' => 'admin_commerces.php',            'texte' => 'Commerces',            'icon' => 'fa-store'],
    ['cle' => 'offres',       'lien' => 'admin_offres.php',               'texte' => 'Offres',               'icon' => 'fa-percentage'],
    ['cle' => 'coupons',      'lien' => 'admin_coupons.php',              'texte' => 'Coupons',              'icon' => 'fa-ticket-alt'],
    ['cle' => 'trajets',      'lien' => 'admin_trajets.php',              'texte' => 'Trajets',              'icon' => 'fa-car-side'],
    ['cle' => 'trajet_stats', 'lien' => 'admin_trajets_stats.php',        'texte' => 'Statistiques trajets', 'icon' => 'fa-chart-bar'],
    ['cle' => 'reservations', 'lien' => 'admin_reservations.php',         'texte' => 'Réservations',         'icon' => 'fa-bookmark'],
    ['cle' => 'trajet_resa',  'lien' => 'admin_trajet_reservations.php',  'texte' => 'Réservations trajets', 'icon' => 'fa-ticket-alt'],
    ['cle' => 'utilisateurs', 'lien' => 'admin_utilisateurs.php',       'texte' => 'Utilisateurs',         'icon' => 'fa-users'],
];
?>
<nav class="vc-admin-sidebar p-3 d-flex flex-column">
    <div class="vc-admin-brand mb-4">
        <span class="vc-admin-brand-icon"><i class="fa fa-city"></i></span>
        <div>
            <div class="fw-bold text-white" style="line-height:1.1;">VilleConnect</div>
            <small style="color:#a8d5f2; font-size:0.72rem;">Espace Administration</small>
        </div>
    </div>

    <ul class="nav flex-column gap-1">
        <?php foreach ($menu as $item) { ?>
        <li class="nav-item">
            <a class="nav-link <?= $item['cle'] == $currentPage ? 'active' : ''; ?>" href="<?= $item['lien']; ?>">
                <i class="fa <?= $item['icon']; ?> fa-fw"></i>
                <span><?= $item['texte']; ?></span>
            </a>
        </li>
        <?php } ?>
    </ul>

    <?php if ($utilisateurConnecte != null) { ?>
    <div class="mt-auto pt-3 border-top border-secondary small">
        <div class="d-flex align-items-center gap-2 mb-3">
            <span class="badge bg-success rounded-circle p-2"><i class="fa fa-user-shield"></i></span>
            <div>
                <div class="fw-bold text-white"><?= htmlspecialchars($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']); ?></div>
                <div style="color:#a8d5f2; font-size:0.72rem;">Administrateur</div>
            </div>
        </div>
        <div class="d-grid gap-2">
            <a class="btn btn-outline-light btn-sm" href="mon_compte.php">
                <i class="fa fa-key me-1"></i>Mon compte
            </a>
            <a class="btn btn-danger btn-sm" href="deconnexion.php">
                <i class="fa fa-sign-out-alt me-1"></i>Déconnexion
            </a>
        </div>
    </div>
    <?php } ?>
</nav>
