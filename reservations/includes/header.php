<?php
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
    <a href="../Views/front/events.php">← VilleConnect</a>
    <a href="index.php">Explorer</a>
    <?php if (is_logged_in()): ?>
        <a href="my_bookings.php">Mes réservations</a>
        <a href="../utilisateurs/public/index.php?page=profile"><?= htmlspecialchars($vcUser['prenom'] . ' ' . $vcUser['nom']) ?></a>
    <?php else: ?>
        <a href="../utilisateurs/public/index.php?page=signin">Connexion</a>
    <?php endif; ?>
</nav></header>
<main>
<?php if (isset($_SESSION['flash'])): ?>
    <div class="flash flash-<?= htmlspecialchars($_SESSION['flash']['type']) ?>"><?= htmlspecialchars($_SESSION['flash']['text']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
