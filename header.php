<?php
// Use a default title when a page does not define one.
if (!isset($page_title)) {
    $page_title = 'Reservations';
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($page_title) ?> · VilleConnect</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="logo">VC<span></span></span><span>VilleConnect<small>Services & réservations locales</small></span></a>
<nav>
    <a href="index.php">Explorer</a>
    <?php if (is_logged_in()): ?>
        <a href="my_bookings.php">Mes réservations</a>
        <?php if (is_admin()): ?>
            <a href="admin.php">Gestion</a>
            <a href="admin_schedule.php">Horaires</a>
        <?php endif; ?>
        <a href="logout.php">Déconnexion (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a>
    <?php else: ?>
        <a href="login.php">Connexion</a>
        <a href="register.php">Inscription</a>
    <?php endif; ?>
</nav></header>
<main>
<?php if (isset($_SESSION['flash'])): ?>
    <div class="flash flash-<?= htmlspecialchars($_SESSION['flash']['type']) ?>"><?= htmlspecialchars($_SESSION['flash']['text']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
