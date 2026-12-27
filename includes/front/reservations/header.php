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
    <link rel="stylesheet" href="../../../assets/css/reservations.css">
<!-- Thème VilleConnect : vidéo 3D, boutons, FR/EN -->
<link href="../../../assets/css/vc.css" rel="stylesheet">
<script src="../../../assets/js/vc-lang.js"></script>
<script src="../../../assets/js/vc.js"></script>
</head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="logo">VC<span></span></span><span>VilleConnect<small>Services & réservations locales</small></span></a>
<nav>
    <a href="../accueil.php">← VilleConnect</a>
    <a href="index.php">Explorer</a>
    <?php if (is_logged_in()): ?>
        <a href="my_bookings.php">Mes réservations</a>
        <?php $photo = !empty($vcUser['photo']) && is_file(__DIR__ . '/../../../uploads/profils/' . $vcUser['photo']) ? 'uploads/profils/' . rawurlencode($vcUser['photo']) : 'assets/img/user/profile.jpg'; ?>
        <a href="../../../index.php?page=profile" class="vc-puce"><img class="vc-photo" src="../../../<?= htmlspecialchars($photo) ?>" alt=""><?= htmlspecialchars($vcUser['prenom'] . ' ' . $vcUser['nom']) ?></a>
    <?php else: ?>
        <a href="../../../index.php?page=signin">Connexion</a>
    <?php endif; ?>
</nav></header>
<main>
<?php if (isset($_SESSION['flash'])): ?>
    <div class="flash flash-<?= htmlspecialchars($_SESSION['flash']['type']) ?>"><?= htmlspecialchars($_SESSION['flash']['text']) ?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
