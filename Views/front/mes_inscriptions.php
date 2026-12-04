<?php
require_once __DIR__ . '/../../Controllers/InscriptionC.php';

$ec = new EvenementC();
$ic = new InscriptionC();

$email = '';
if (isset($_POST['email'])) {
    $email = strtolower(trim($_POST['email']));
} elseif (isset($_GET['email'])) {
    $email = strtolower(trim($_GET['email']));
}

$message = '';
if (isset($_POST['annuler'])) {
    if ($ic->annulerInscription($_POST['inscription_id'], $email)) {
        $message = '<div class="alert alert-success">Inscription annulée.</div>';
    } else {
        $message = '<div class="alert alert-danger">Annulation impossible.</div>';
    }
}

$emailValide = filter_var($email, FILTER_VALIDATE_EMAIL);
$inscriptions = [];
if ($emailValide) {
    $inscriptions = $ic->getInscriptionsByEmail($email);
}

$total = 0;
foreach ($inscriptions as $i) {
    $total = $total + $i['prix'];
}

$pageTitle = 'Mes inscriptions';
$currentPage = 'mes_inscriptions';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../includes/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">
        <h2 class="text-center mb-4">Mes inscriptions</h2>

        <form method="GET" class="row g-2 mb-4 justify-content-center">
            <div class="col-md-5"><input type="text" name="email" class="form-control" placeholder="Votre adresse email" value="<?= htmlspecialchars($email) ?>"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Afficher</button></div>
        </form>

        <?= $message ?>

        <?php if ($email != '' && !$emailValide) { ?>
            <div class="alert alert-danger">L'adresse email est invalide.</div>
        <?php } elseif ($emailValide) { ?>
        <table class="table table-bordered">
            <thead class="table-light">
                <tr><th>Événement</th><th>Date</th><th>Prix</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php if (empty($inscriptions)) { ?>
                    <tr><td colspan="4" class="text-center">Aucune inscription pour cet email.</td></tr>
                <?php } ?>
                <?php foreach ($inscriptions as $i) { ?>
                <tr>
                    <td><?= htmlspecialchars($i['titre']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($i['date_evenement'])) ?></td>
                    <td><?= $ec->afficherPrix($i['prix']) ?></td>
                    <td>
                        <?php if (strtotime($i['date_evenement']) < time()) { ?>
                            <span class="badge bg-secondary">Terminé</span>
                        <?php } else { ?>
                            <form method="POST" style="display:inline;">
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
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
