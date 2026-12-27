<?php

require_once __DIR__ . '/../../config/database.php';

// Le Front Office a sa propre session : elle ne se mélange pas avec celle du Back Office.
require_once __DIR__ . '/../../config/session.php';
demarrerSession('VC_FRONT');


$urlUtilisateurs = '../../index.php';

$utilisateurConnecte = null;
if (isset($_SESSION['user_id'])) {
    $sql = "SELECT u.*, r.nom AS role, p.photo FROM utilisateur u JOIN role r ON r.id = u.role_id LEFT JOIN profil p ON p.user_id = u.id WHERE u.id = :id";
    try {
        $query = config::getConnexion()->prepare($sql);
        $query->execute(['id' => $_SESSION['user_id']]);
        $u = $query->fetch();
        if ($u && $u['statut'] == 'actif' && $u['role'] != 'Administrateur') {
            $utilisateurConnecte = $u;
        }
    } catch (Exception $e) {
        $utilisateurConnecte = null;
    }
}

// Jeton qui prouve qu'un formulaire vient bien de notre site (protection CSRF).
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

// Photo de profil : celle de l'utilisateur, sinon l'image par défaut.
if (!function_exists('photoProfil')) {
    function photoProfil($photo) {
        $dossier = '../../';
        if (!empty($photo) && is_file(__DIR__ . '/../../uploads/profils/' . $photo)) {
            return $dossier . 'uploads/profils/' . rawurlencode($photo);
        }
        return $dossier . 'assets/img/user/profile.jpg';
    }
}
?>
