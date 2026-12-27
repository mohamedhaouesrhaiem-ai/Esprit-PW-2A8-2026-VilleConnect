<?php
// Page réservée au rôle « Commerçant ». On vérifie le rôle dans la base, pas seulement dans le menu.
require_once __DIR__ . '/front_guard.php';

if ($utilisateurConnecte['role'] !== 'Commerçant') {
    http_response_code(403);
    header('Location: accueil.php');
    exit;
}
