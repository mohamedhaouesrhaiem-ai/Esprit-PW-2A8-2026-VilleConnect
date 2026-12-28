<?php
require_once __DIR__ . '/../../includes/front/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/InscriptionC.php';

$ec = new EvenementC();
$ic = new InscriptionC();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
$evenement = $ec->getEvenement($id);

$nom = '';
$email = '';
if ($utilisateurConnecte != null) {
    $nom = $utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom'];
    $email = $utilisateurConnecte['email'];
}
$erreurs = [];
$succes = false;
$statut = '';

if (isset($_POST['inscrire'])) {
    $nom = trim($_POST['nom']);
    $email = strtolower(trim($_POST['email']));

    $erreurs = $ic->verifier($id, $nom, $email);
    if (empty($erreurs)) {
        $statut = $ic->choisirStatut($evenement);
        $inscription = new Inscription($id, $nom, $email, $statut);
        $ic->addInscription($inscription);
        $succes = true;
        $evenement = $ec->getEvenement($id);
    }
}

$pageTitle = 'Inscription';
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
                <h2 class="text-center mb-4">S'inscrire</h2>

                <?php if (!$evenement) { ?>
                    <div class="alert alert-warning">Événement introuvable. <a href="events.php">Retour aux événements</a></div>
                <?php } else { ?>
                    <img class="img-fluid rounded mb-3 w-100" style="aspect-ratio: 16/9; object-fit: cover;" src="../../<?= $ec->getImage($evenement) ?>" alt="">
                    <div class="alert alert-info">
                        <strong><?= htmlspecialchars($evenement['titre']) ?></strong><br>
                        <?= date('d/m/Y H:i', strtotime($evenement['date_evenement'])) ?> - <?= htmlspecialchars($evenement['lieu_nom']) ?>, <?= htmlspecialchars($evenement['lieu_ville']) ?><br>
                        Prix : <?= $ec->afficherPrix($evenement['prix']) ?><br>
                        Places restantes : <?= max(0, $evenement['capacite'] - $evenement['nb_inscrits']) ?> / <?= $evenement['capacite'] ?>
                        <?php if ($evenement['nb_inscrits'] >= $evenement['capacite']) { ?>
                            <br><strong>Complet : votre inscription ira sur la liste d'attente.</strong>
                        <?php } ?>
                    </div>

                    <?php if ($succes) { ?>
                        <?php if ($statut == 'attente') { ?>
                            <div class="alert alert-warning">Cet événement est complet : vous êtes sur la liste d'attente. Vous serez confirmé automatiquement si une place se libère. <a href="mes_inscriptions.php">Voir mes inscriptions</a></div>
                        <?php } else { ?>
                            <div class="alert alert-success">Inscription réussie ! <a href="mes_inscriptions.php">Voir mes inscriptions</a></div>
                        <?php } ?>
                    <?php } ?>

                    <?php foreach ($erreurs as $erreur) { ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
                    <?php } ?>

                    <?php if (!$succes) { ?>
                    <form method="POST" novalidate onsubmit="return validerInscription();"><?= champCsrf() ?>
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
                        <button type="submit" name="inscrire" class="btn btn-primary w-100"><?php if ($evenement['nb_inscrits'] >= $evenement['capacite']) { echo "Rejoindre la liste d'attente"; } else { echo 'Valider'; } ?></button>
                    </form>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
