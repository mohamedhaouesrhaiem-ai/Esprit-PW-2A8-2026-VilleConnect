<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/UtilisateurC.php';

$uc = new UtilisateurC();
$id = 0;
$d = ['prenom' => '', 'nom' => '', 'email' => '', 'telephone' => '', 'role_id' => 0, 'statut' => 'actif'];
$roles = $uc->getRoles();
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$erreurs, $d] = $uc->valider($_POST, $id);
    if (!adminCsrfValide()) { $erreurs['general'] = 'Action refusée : formulaire expiré. Réessayez.'; }
    if (!$erreurs) {
        $uc->ajouter($d);
        $_SESSION['flash_admin'] = ['success', "L'utilisateur a été ajouté."];
        header('Location: admin_utilisateurs.php');
        exit;
    }
}
$title = 'Ajouter un utilisateur | VilleConnect Admin';
$currentPage = 'utilisateurs';
ob_start();
?>
<h2 class="mb-4">Ajouter un utilisateur</h2>
<?php require __DIR__ . '/partials/form_utilisateur.php'; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
