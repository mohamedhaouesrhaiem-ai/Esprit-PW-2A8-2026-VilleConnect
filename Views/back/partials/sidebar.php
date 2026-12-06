<nav class="bg-dark text-white p-3 d-flex flex-column" style="width: 250px; height: 100vh; position: fixed; top: 0; left: 0;">
    <h4 class="text-white mb-4">VilleConnect Admin</h4>
    <ul class="nav flex-column">
        <li class="nav-item mb-2">
            <a class="nav-link text-white <?php if ($currentPage == 'events') { echo 'bg-primary'; } ?>" href="admin_events.php">Événements</a>
        </li>
        <li class="nav-item mb-2">
            <a class="nav-link text-white <?php if ($currentPage == 'lieux') { echo 'bg-primary'; } ?>" href="admin_lieux.php">Lieux</a>
        </li>
        <li class="nav-item mb-2">
            <a class="nav-link text-white <?php if ($currentPage == 'coupons') { echo 'bg-primary'; } ?>" href="admin_coupons.php">Coupons</a>
        </li>
    </ul>
    <div class="mt-auto pt-3 border-top border-secondary small">
        <a class="text-white d-block mb-2" href="../front/events.php">Voir le site</a>
        <a class="text-white" href="logout.php">Déconnexion</a>
    </div>
</nav>
