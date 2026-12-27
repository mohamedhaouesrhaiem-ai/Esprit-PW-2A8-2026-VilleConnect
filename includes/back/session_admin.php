<?php
// Session du Back Office, séparée de celle du Front Office.
require_once __DIR__ . '/../../config/database.php';

require_once __DIR__ . '/../../config/session.php';
demarrerSession('VC_BACK');
if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
}

$utilisateurConnecte = null;
if (isset($_SESSION['admin_id'])) {
    $query = config::getConnexion()->prepare("SELECT u.*, r.nom AS role FROM utilisateur u JOIN role r ON r.id = u.role_id WHERE u.id = ?");
    $query->execute([$_SESSION['admin_id']]);
    $u = $query->fetch();
    if ($u && $u['statut'] == 'actif' && $u['role'] == 'Administrateur') {
        $utilisateurConnecte = $u;
    }
}

function adminCsrfValide() {
    return hash_equals($_SESSION['admin_csrf'], (string) ($_POST['csrf'] ?? ''));
}
