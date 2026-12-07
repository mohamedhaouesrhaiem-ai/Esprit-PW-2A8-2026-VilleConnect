<?php
require 'config.php';

$page_title = 'Connexion';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    // Find the account with this e-mail.
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Check the password against the hash stored in the database.
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header('Location: admin.php');
        } else {
            header('Location: index.php');
        }
        exit;
    }

    $error = 'E-mail ou mot de passe incorrect.';
}

include 'includes/header.php';
?>
<section class="page-intro"><span class="eyebrow">ESPACE CITOYEN</span><h1>Se <em>connecter</em></h1></section>
<?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post" class="auth-form">
    <label>E-mail<input name="email" type="email" required placeholder="vous@email.com" value="<?= htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : '') ?>"></label>
    <label>Mot de passe<input name="password" type="password" required></label>
    <button class="btn btn-wide" type="submit">Connexion</button>
    <small class="muted">Pas encore de compte ? <a href="register.php"><strong>Créer un compte</strong></a></small>
</form>
<?php include 'includes/footer.php'; ?>
