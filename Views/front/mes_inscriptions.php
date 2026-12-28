<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/InscriptionC.php';

$ec = new EvenementC();
$ic = new InscriptionC();

$email = strtolower(trim($utilisateurConnecte['email']));

$message = '';
if (isset($_POST['annuler'])) {
    $erreur = $ic->annulerInscription($_POST['inscription_id'], $email);
    if ($erreur == '') {
        $message = '<div class="alert alert-success">Inscription annulée.</div>';
    } else {
        $message = '<div class="alert alert-danger">' . htmlspecialchars($erreur) . '</div>';
    }
}

$emailValide = filter_var($email, FILTER_VALIDATE_EMAIL);
$inscriptions = [];
if ($emailValide) {
    $inscriptions = $ic->getInscriptionsByEmail($email);
}

$total = 0;
foreach ($inscriptions as $i) {
    if ($i['statut'] == 'confirme') {
        $total = $total + $i['prix'];
    }
}

$pageTitle = 'Mes inscriptions';
$currentPage = 'events';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../../includes/front/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">
        <h2 class="text-center mb-4">Mes inscriptions</h2>

        <p class="text-center text-muted mb-4">Inscriptions de <?= htmlspecialchars($email) ?></p>

        <?= $message ?>

        <?php if ($email != '' && !$emailValide) { ?>
            <div class="alert alert-danger">L'adresse email est invalide.</div>
        <?php } elseif ($emailValide) { ?>
        <table class="table table-bordered">
            <thead class="table-light">
                <tr><th>Événement</th><th>Date</th><th>Prix</th><th>Statut</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php if (empty($inscriptions)) { ?>
                    <tr><td colspan="5" class="text-center">Aucune inscription pour cet email.</td></tr>
                <?php } ?>
                <?php foreach ($inscriptions as $i) { ?>
                <tr>
                    <td><?= htmlspecialchars($i['titre']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($i['date_evenement'])) ?></td>
                    <td><?= $ec->afficherPrix($i['prix']) ?></td>
                    <td>
                        <?php if ($i['statut'] == 'confirme') { ?>
                            <span class="badge bg-success">Confirmée</span>
                        <?php } else { ?>
                            <?php $position = $ic->getPositionAttente(['id' => $i['id'], 'evenement_id' => $i['evenement_id']]); ?>
                            <span class="badge bg-warning">En attente (n° <?= $position ?>)</span>
                        <?php } ?>
                    </td>
                    <td>
                        <?php if (strtotime($i['date_evenement']) < time()) { ?>
                            <span class="badge bg-secondary">Terminé</span>
                        <?php } else { ?>
                            <?php if ($i['statut'] == 'confirme') { ?>
                                <a href="billet.php?id=<?= $i['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">Billet</a>
                            <?php } ?>
                            <a href="modifier_inscription.php?id=<?= $i['id'] ?>" class="btn btn-outline-secondary btn-sm">Modifier</a>
                            <form method="POST" style="display:inline;"><?= champCsrf() ?>
                                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                                <input type="hidden" name="inscription_id" value="<?= $i['id'] ?>">
                                <button type="submit" name="annuler" class="btn btn-danger btn-sm" onclick="return confirm('Annuler cette inscription ?')">Annuler</button>
                            </form>
                        <?php } ?>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        <p class="text-end"><strong>Total : <?= $total ?> DT</strong></p>
        <?php } ?>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
