<?php
if (!isset($title)) {
    $title = 'VilleConnect Admin';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/villeconnect-admin.css" rel="stylesheet">
    <link href="../../assets/css/notifications.css" rel="stylesheet">
<!-- Thème VilleConnect : vidéo 3D, boutons, FR/EN -->
<link href="../../assets/css/vc.css" rel="stylesheet">
<script src="../../assets/js/vc-lang.js"></script>
<script src="../../assets/js/vc.js"></script>
</head>
<body>
