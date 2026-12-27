<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/UtilisateurC.php';

$message = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau = $_POST['nouveau'] ?? '';
    if (!adminCsrfValide()) {
        $message = ['danger', 'Action refusée : formulaire expiré. Réessayez.'];
    } elseif (!password_verify($_POST['actuel'] ?? '', $utilisateurConnecte['mot_de_passe'])) {
        $message = ['danger', 'Le mot de passe actuel est incorrect.'];
    } elseif (!Utilisateur::motDePasseValide($nouveau)) {
        $message = ['danger', Utilisateur::REGLE_MOT_DE_PASSE];
    } elseif ($nouveau !== ($_POST['confirmer'] ?? '')) {
        $message = ['danger', 'Les deux nouveaux mots de passe ne sont pas identiques.'];
    } else {
        (new UtilisateurC())->changerMotDePasse($utilisateurConnecte['id'], $nouveau);
        $message = ['success', 'Votre mot de passe a été changé.'];
    }
}
$title = 'Mon compte | VilleConnect Admin';
$currentPage = 'compte';
ob_start();
?>
<h2 class="mb-4">Mon compte</h2>
<?php if ($message) { ?><div class="alert alert-<?= $message[0] ?>"><?= htmlspecialchars($message[1]) ?></div><?php } ?>
<div class="card p-4" style="max-width: 560px;">
    <h5 class="mb-1"><?= htmlspecialchars($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']) ?></h5>
    <p class="text-muted"><?= htmlspecialchars($utilisateurConnecte['email']) ?></p>
    <form method="POST" data-valider>
        <input type="hidden" name="csrf" value="<?= $_SESSION['admin_csrf'] ?>">
        <label class="form-label" for="actuel">Mot de passe actuel</label>
        <input type="password" class="form-control mb-3" id="actuel" name="actuel" data-regles="requis" autocomplete="current-password" required>
        <label class="form-label" for="nouveau">Nouveau mot de passe</label>
        <input type="password" class="form-control mb-3" id="nouveau" name="nouveau" data-regles="requis|mdp" autocomplete="new-password" minlength="8" required>
        <label class="form-label" for="confirmer">Confirmer le mot de passe</label>
        <input type="password" class="form-control mb-4" id="confirmer" name="confirmer" data-regles="requis|egal:nouveau" autocomplete="new-password" required>
        <button type="submit" class="btn btn-success">Changer le mot de passe</button>
    </form>
</div>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
