<?php
require_once __DIR__ . '/session.php';
if (!isset($currentPage)) { $currentPage = ''; }
function navActive($page, $currentPage) { return $page === $currentPage ? 'active' : ''; }
?>
<nav class="navbar navbar-expand-lg bg-white navbar-light shadow-sm sticky-top p-0 vc-navbar">
    <a href="accueil.php" class="navbar-brand d-flex align-items-center gap-2 px-4 px-lg-5">
        <span class="vc-logo"><i>VC</i>VilleConnect</span>
            </a>
    <button type="button" class="navbar-toggler me-4" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarCollapse">
        <div class="navbar-nav ms-auto align-items-lg-center p-4 p-lg-0 pe-lg-4">
            <a href="accueil.php" class="nav-item nav-link <?php echo navActive('accueil', $currentPage); ?>">Accueil</a>
            <a href="events.php" class="nav-item nav-link <?php echo navActive('events', $currentPage); ?>">Événements</a>
            <a href="carte.php" class="nav-item nav-link <?php echo navActive('carte', $currentPage); ?>">Carte</a>
            <a href="signalements.php" class="nav-item nav-link <?php echo navActive('signalements', $currentPage); ?>">Signalements</a>
            <a href="commerces.php" class="nav-item nav-link <?php echo navActive('commerces', $currentPage); ?>">Commerces</a>
            <a href="trajets.php" class="nav-item nav-link <?php echo navActive('trajets', $currentPage); ?>">Trajets</a>
            <a href="reservations/index.php" class="nav-item nav-link">Réservations</a>
            <a href="reclamations.php" class="nav-item nav-link <?php echo navActive('reclamations', $currentPage); ?>">Réclamations</a>

            <?php if ($utilisateurConnecte == null) { ?>
                <a href="<?= $urlUtilisateurs; ?>?page=signin" class="nav-item nav-link">Connexion</a>
                <a href="<?= $urlUtilisateurs; ?>?page=signup" class="btn vc-nav-cta ms-lg-2 d-inline-flex align-items-center">
                    <i class="fa fa-user-plus me-2"></i>Inscription
                </a>
            <?php } else { ?>
                <div class="nav-item ms-lg-3 me-lg-2">
                    <?php require __DIR__ . '/notifications.php'; ?>
                </div>
                <div class="nav-item dropdown ms-lg-2">
                    <a href="#" class="nav-link dropdown-toggle d-inline-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <span class="vc-puce">
                            <img class="vc-photo" src="<?= htmlspecialchars(photoProfil($utilisateurConnecte['photo'])); ?>" alt=""><?= htmlspecialchars($utilisateurConnecte['prenom']); ?>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end fade-down m-0 rounded-3 shadow border-0">
                        <a href="<?= $urlUtilisateurs; ?>?page=profile" class="dropdown-item">
                            <i class="fa fa-id-card me-2 text-primary"></i>Mon profil
                        </a>
                        <?php if ($utilisateurConnecte['role'] === 'Commerçant') { ?>
                        <a href="mes_offres.php" class="dropdown-item">
                            <i class="fa fa-store me-2 text-primary"></i>Mes offres
                        </a>
                        <?php } ?>
                        <a href="mes_inscriptions.php" class="dropdown-item">
                            <i class="fa fa-calendar-check me-2 text-primary"></i>Mes inscriptions
                        </a>
                        <a href="reservations/my_bookings.php" class="dropdown-item">
                            <i class="fa fa-bookmark me-2 text-primary"></i>Mes réservations
                        </a>
                        <a href="<?= $urlUtilisateurs; ?>?page=logout" class="dropdown-item text-danger">
                            <i class="fa fa-sign-out-alt me-2"></i>Déconnexion
                        </a>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</nav>
