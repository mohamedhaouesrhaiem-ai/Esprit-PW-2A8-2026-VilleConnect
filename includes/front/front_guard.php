<?php
require_once __DIR__ . '/session.php';

if ($utilisateurConnecte == null) {
    header('Location: ' . $urlUtilisateurs . '?page=signin');
    exit;
}

$uid = (int) $utilisateurConnecte['id'];
?>