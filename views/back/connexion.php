<?php
// Connexion du Back Office : seuls les administrateurs entrent.
require_once __DIR__ . '/../../includes/back/session_admin.php';
require_once __DIR__ . '/../../models/TentativeConnexion.php';

if ($utilisateurConnecte != null) {
    header('Location: index.php');
    exit;
}

$erreur = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!adminCsrfValide()) {
        $erreur = 'Session expirée, veuillez réessayer.';
    } elseif (TentativeConnexion::estBloque($email)) {
        $erreur = TentativeConnexion::message();
    } else {
        $q = config::getConnexion()->prepare("SELECT u.*, r.nom AS role FROM utilisateur u JOIN role r ON r.id = u.role_id WHERE u.email = ?");
        $q->execute([$email]);
        $u = $q->fetch();
        if (!$u || !password_verify($_POST['mot_de_passe'] ?? '', $u['mot_de_passe'])) {
            TentativeConnexion::ajouter($email);
            $erreur = 'Email ou mot de passe incorrect.';
        } elseif ($u['role'] != 'Administrateur' || $u['statut'] != 'actif') {
            $erreur = 'Accès réservé aux administrateurs.';
        } else {
            TentativeConnexion::effacer($email);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $u['id'];
            header('Location: index.php');
            exit;
        }
    }
}
$title = 'Connexion | VilleConnect Admin';
require __DIR__ . '/../../includes/back/head.php';
?>
<main class="vc-acces">
    <div class="vc-acces-texte">
        <span class="vc-logo"><i>VC</i>VilleConnect</span>
        <h2>Back Office</h2>
        <p>Espace réservé à l'administration de la ville.</p>
    </div>
    <div class="vc-acces-form py-5">
        <h1 class="mb-4">Connexion administrateur</h1>
        <?php if (isset($_GET['sortie']) && $erreur == '') { ?><div class="alert alert-success">Vous êtes déconnecté.</div><?php } ?>
        <?php if ($erreur != '') { ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreur) ?></div><?php } ?>
        <form method="POST" action="connexion.php" data-valider>
            <input type="hidden" name="csrf" value="<?= $_SESSION['admin_csrf'] ?>">
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" data-regles="requis|email" value="<?= htmlspecialchars($email) ?>" autocomplete="username" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="mot_de_passe">Mot de passe</label>
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" data-regles="requis" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-success w-100 py-3">Se connecter</button>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../../includes/back/scripts.php'; ?>
