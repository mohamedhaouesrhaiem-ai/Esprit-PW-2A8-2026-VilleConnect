<?php
require 'config.php';

$page_title = 'Inscription';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? $_POST['confirm'] : '';

    // Check the information entered by the visitor.
    if ($name === '') {
        $errors[] = 'Veuillez saisir votre nom.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse e-mail invalide.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }

    if ($password !== $confirm) {
        $errors[] = 'Les deux mots de passe sont différents.';
    }

    // The e-mail must not already be used.
    if (!$errors) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetchColumn() > 0) {
            $errors[] = 'Cette adresse e-mail est déjà utilisée.';
        }
    }

    // Create the account. Every new account is a normal user.
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
        $ins->execute([$name, $email, $hash]);

        // Log the new user in.
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $pdo->lastInsertId();
        $_SESSION['user_name'] = $name;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = 'user';

        set_flash('Bienvenue ! Votre compte a été créé.');
        header('Location: index.php');
        exit;
    }
}

include 'includes/header.php';
?>
<section class="page-intro"><span class="eyebrow">ESPACE CITOYEN</span><h1>Créer un <em>compte</em></h1></section>
<?php if ($errors): ?><div class="alert"><?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="auth-form">
    <label>Nom complet<input name="name" required value="<?= htmlspecialchars(isset($_POST['name']) ? $_POST['name'] : '') ?>" placeholder="Votre nom"></label>
    <label>E-mail<input name="email" type="email" required value="<?= htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : '') ?>" placeholder="vous@email.com"></label>
    <label>Mot de passe<input name="password" type="password" required></label>
    <label>Confirmer le mot de passe<input name="confirm" type="password" required></label>
    <button class="btn btn-wide" type="submit">Créer mon compte</button>
    <small class="muted">Déjà inscrit ? <a href="login.php"><strong>Se connecter</strong></a></small>
</form>
<?php include 'includes/footer.php'; ?>
