<?php
// Module Réservations intégré à VilleConnect : même base et même session que le reste du site.
date_default_timezone_set('Africa/Tunis');

require_once __DIR__ . '/../../../config/database.php';
$pdo = config::getConnexion();

// Texts shared by several pages.
$day_names = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$status_labels = [
    'pending' => 'En attente',
    'confirmed' => 'Confirmée',
    'rejected' => 'Refusée',
    'cancelled' => 'Annulée'
];

require_once __DIR__ . '/../../../config/session.php';
demarrerSession('VC_FRONT'); // même session que le Front Office

// Utilisateur connecté sur VilleConnect (module Utilisateurs), ou null.
$vcUser = null;
if (isset($_SESSION['user_id'])) {
    $u = $pdo->prepare('SELECT u.id, u.nom, u.prenom, u.email, u.statut, u.role_id, p.photo FROM utilisateur u LEFT JOIN profil p ON p.user_id = u.id WHERE u.id = ?');
    $u->execute([$_SESSION['user_id']]);
    $vcUser = $u->fetch();
    if (!$vcUser || $vcUser['statut'] !== 'actif' || (int) $vcUser['role_id'] === 1) {
        $vcUser = null;
    }
}

require __DIR__ . '/auth.php';
