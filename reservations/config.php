<?php
// Module Réservations intégré à VilleConnect : même base et même session que le reste du site.
date_default_timezone_set('Africa/Tunis');

$db_host = 'localhost';
$db_name = 'villeconnect';
$db_user = 'root';
$db_pass = '';

// Texts shared by several pages.
$day_names = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$status_labels = [
    'pending' => 'En attente',
    'confirmed' => 'Confirmée',
    'rejected' => 'Refusée',
    'cancelled' => 'Annulée'
];

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config.php and import database_complet.sql.');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Utilisateur connecté sur VilleConnect (module Utilisateurs), ou null.
$vcUser = null;
if (isset($_SESSION['user_id'])) {
    $u = $pdo->prepare('SELECT id, nom, prenom, email, statut FROM utilisateur WHERE id = ?');
    $u->execute([$_SESSION['user_id']]);
    $vcUser = $u->fetch();
    if (!$vcUser || $vcUser['statut'] !== 'actif') {
        $vcUser = null;
    }
}

require 'includes/auth.php';
