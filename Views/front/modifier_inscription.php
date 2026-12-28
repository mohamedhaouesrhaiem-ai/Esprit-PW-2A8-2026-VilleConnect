<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/InscriptionC.php';

$ec = new EvenementC();
$ic = new InscriptionC();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}

$email = strtolower($utilisateurConnecte['email']);
$inscription = $ic->getInscription($id);
$evenement = false;
$erreurs = [];
$succes = false;

if ($inscription && $inscription['email_participant'] == $email) {
    $evenement = $ec->getEvenement($inscription['evenement_id']);
    if (strtotime($evenement['date_evenement']) < time()) {
        $evenement = false;
    }
}

if ($evenement) {
    $nom = $inscription['nom_participant'];
    if (isset($_POST['modifier'])) {
        $nom = trim($_POST['nom']);
        $erreurs = $ic->verifierNom($nom);
        if (empty($erreurs)) {
            $ic->updateInscription($id, $nom);
            $succes = true;
        }
    }
}

$pageTitle = 'Modifier mon inscription';
$currentPage = 'events';
$extraScripts = '<script src="../../assets/js/validation-events.js"></script>';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../../includes/front/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <h2 class="text-center mb-4">Modifier mon inscription</h2>

                <?php if (!$evenement) { ?>
                    <div class="alert alert-warning">Modification impossible (inscription introuvable ou événement terminé). <a href="mes_inscriptions.php">Retour à mes inscriptions</a></div>
                <?php } else { ?>
                    <div class="alert alert-info">
                        <strong><?= htmlspecialchars($evenement['titre']) ?></strong><br>
                        <?= date('d/m/Y H:i', strtotime($evenement['date_evenement'])) ?> - <?= htmlspecialchars($evenement['lieu_nom']) ?>, <?= htmlspecialchars($evenement['lieu_ville']) ?>
                    </div>

                    <?php if ($succes) { ?>
                        <div class="alert alert-success">Inscription modifiée. <a href="mes_inscriptions.php">Retour à mes inscriptions</a></div>
                    <?php } ?>

                    <?php foreach ($erreurs as $erreur) { ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
                    <?php } ?>

                    <form method="POST" novalidate onsubmit="return validerInscription();"><?= champCsrf() ?>
                        <div class="mb-3">
                            <label class="form-label">Nom complet</label>
                            <input type="text" id="nom" name="nom" class="form-control" value="<?= htmlspecialchars($nom) ?>">
                            <span class="text-danger" id="erreur_nom"></span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email (non modifiable)</label>
                            <input type="text" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" readonly>
                            <span class="text-danger" id="erreur_email"></span>
                        </div>
                        <button type="submit" name="modifier" class="btn btn-primary w-100">Enregistrer</button>
                    </form>
                <?php } ?>
            </div>
        </div>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
