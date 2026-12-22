<?php
/**
 * Le Back Office (site Admin) est réservé aux administrateurs connectés.
 * À inclure en première ligne de chaque page du Back Office.
 */
require_once __DIR__ . '/../includes/session.php';

if ($utilisateurConnecte == null || $utilisateurConnecte['role'] != 'Administrateur') {
    $_SESSION['apres_login'] = 'admin';   // après la connexion, revenir au Back Office
    if ($utilisateurConnecte != null) {
        unset($_SESSION['user_id']);       // un citoyen connecté doit se reconnecter en administrateur
    }
    header('Location: ' . $urlUtilisateurs . '?page=signin');
    exit;
}
?>
