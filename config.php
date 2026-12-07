<?php
// Fuseau horaire de la Tunisie (sinon PHP utilise l'heure du serveur).
date_default_timezone_set('Africa/Tunis');

// Database connection settings.
$db_host = 'localhost';
$db_name = 'villeconnect_reservations';
$db_user = 'root';
$db_pass = '';

// Gmail SMTP settings (used to send the confirmation e-mail).
// $smtp_pass must be a Google "App Password" (16 letters), NOT your normal Gmail password.
$smtp_host = 'smtp.gmail.com';
$smtp_port = 465;
$smtp_user = 'ville.connectt@gmail.com';
$smtp_pass = 'aott evei tjtf glay';
$smtp_from_name = 'VilleConnect';
// Mettre false uniquement en local si l'erreur "certificate verify failed" apparait.
$smtp_verify_ssl = false;

// Texts shared by several pages.
$day_names = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$status_labels = [
    'pending' => 'En attente',
    'confirmed' => 'Confirmée',
    'rejected' => 'Refusée',
    'cancelled' => 'Annulée'
];

try {
    // Connect PHP to MySQL with PDO.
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
    exit('Database connection failed. Check config.php and import database.sql.');
}

// Start the session if it is not already running.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Small login helpers (is_logged_in, is_admin, require_login, require_admin...).
require 'includes/auth.php';
