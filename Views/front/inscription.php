<?php
require_once __DIR__ . '/../../Controllers/InscriptionC.php';

$ec = new EvenementC();
$ic = new InscriptionC();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
$evenement = $ec->getEvenement($id);

$nom = '';
$email = '';
$erreurs = [];
$succes = false;

if (isset($_POST['inscrire'])) {
    $nom = trim($_POST['nom']);
    $email = strtolower(trim($_POST['email']));

    $erreurs = $ic->verifier($id, $nom, $email);
    if (empty($erreurs)) {
        $inscription = new Inscription($id, $nom, $email);
        $ic->addInscription($inscription);
        $succes = true;
        $evenement = $ec->getEvenement($id);
    }
}

$pageTitle = 'Inscription';
$currentPage = 'events';
$extraScripts = '<script src="../assets/js/validation-events.js"></script>';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../includes/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <h2 class="text-center mb-4">S'inscrire</h2>

                <?php if (!$evenement) { ?>
                    <div class="alert alert-warning">Événement introuvable. <a href="events.php">Retour aux événements</a></div>
                <?php } else { ?>
                    <div class="alert alert-info">
                        <strong><?= htmlspecialchars($evenement['titre']) ?></strong><br>
                        <?= date('d/m/Y H:i', strtotime($evenement['date_evenement'])) ?> - <?= htmlspecialchars($evenement['lieu_nom']) ?>, <?= htmlspecialchars($evenement['lieu_ville']) ?><br>
                        Prix : <?= $ec->afficherPrix($evenement['prix']) ?><br>
                        Places restantes : <?= max(0, $evenement['capacite'] - $evenement['nb_inscrits']) ?> / <?= $evenement['capacite'] ?>
                    </div>

                    <?php if ($succes) { ?>
                        <div class="alert alert-success">Inscription réussie ! <a href="mes_inscriptions.php?email=<?= urlencode($email) ?>">Voir mes inscriptions</a></div>
                    <?php } ?>

                    <?php foreach ($erreurs as $erreur) { ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
                    <?php } ?>

                    <?php if (!$succes) { ?>
                    <form method="POST" novalidate onsubmit="return validerInscription();">
                        <div class="mb-3">
                            <label class="form-label">Nom complet</label>
                            <input type="text" id="nom" name="nom" class="form-control" value="<?= htmlspecialchars($nom) ?>">
                            <span class="text-danger" id="erreur_nom"></span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="text" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>">
                            <span class="text-danger" id="erreur_email"></span>
                        </div>
                        <button type="submit" name="inscrire" class="btn btn-primary w-100">Valider</button>
                    </form>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </div>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
