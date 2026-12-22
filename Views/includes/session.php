<?php

require_once __DIR__ . '/../../config.php';

if (!isset($_SESSION)) {
    session_start();
}


$urlUtilisateurs = '../../utilisateurs/public/index.php';

$utilisateurConnecte = null;
if (isset($_SESSION['user_id'])) {
    $sql = "SELECT u.*, r.nom AS role FROM utilisateur u JOIN role r ON r.id = u.role_id WHERE u.id = :id";
    try {
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $_SESSION['user_id']]);
        $u = $query->fetch();
        if ($u && $u['statut'] == 'actif') {
            $utilisateurConnecte = $u;
        }
    } catch (Exception $e) {
        $utilisateurConnecte = null;
    }
}
?>
