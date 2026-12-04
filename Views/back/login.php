<?php
session_start();
$erreur = '';
if (isset($_POST['connexion'])) {
    if ($_POST['identifiant'] == 'admin' && $_POST['mot_de_passe'] == 'Admin123!') {
        $_SESSION['admin'] = true;
        header('Location: admin_events.php');
        exit;
    }
    $erreur = 'Identifiant ou mot de passe incorrect.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion administrateur</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 420px;">
    <h3 class="text-center mb-4">VilleConnect Admin</h3>
    <?php if ($erreur != '') { ?>
        <div class="alert alert-danger"><?= $erreur ?></div>
    <?php } ?>
    <form method="POST" class="p-4 bg-white rounded shadow-sm">
        <div class="mb-3"><label>Identifiant</label><input type="text" name="identifiant" class="form-control" value="admin"></div>
        <div class="mb-3"><label>Mot de passe</label><input type="password" name="mot_de_passe" class="form-control"></div>
        <button type="submit" name="connexion" class="btn btn-primary w-100">Se connecter</button>
    </form>
    <p class="text-center mt-3"><a href="../front/events.php">Retour au site</a></p>
</div>
</body>
</html>
