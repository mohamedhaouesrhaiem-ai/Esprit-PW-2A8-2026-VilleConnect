<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/UtilisateurC.php';

$uc = new UtilisateurC();
$id = (int) ($_GET['id'] ?? 0);
$compte = $uc->getUtilisateur($id);
if (!$compte) { header('Location: admin_utilisateurs.php'); exit; }
$d = $compte;
$roles = $uc->getRoles();
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$erreurs, $d] = $uc->valider($_POST, $id);
    if (!adminCsrfValide()) { $erreurs['general'] = 'Action refusée : formulaire expiré. Réessayez.'; }
    if (!$erreurs) {
        $refus = $uc->refusModification($compte, $utilisateurConnecte['id'], $d['role_id'], $d['statut']);
        if ($refus !== '') { $erreurs['general'] = $refus; }
    }
    if (!$erreurs) {
        $uc->modifier($id, $d);
        $_SESSION['flash_admin'] = ['success', "L'utilisateur a été modifié."];
        header('Location: admin_utilisateurs.php');
        exit;
    }
}
$title = 'Modifier un utilisateur | VilleConnect Admin';
$currentPage = 'utilisateurs';
ob_start();
?>
<h2 class="mb-4">Modifier un utilisateur</h2>
<?php require __DIR__ . '/partials/form_utilisateur.php'; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
