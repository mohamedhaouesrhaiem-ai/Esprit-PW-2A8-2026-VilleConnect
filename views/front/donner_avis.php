<?php
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../controllers/AvisTrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$avisC = new AvisTrajetC();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$resa = (new ReservationC())->getById($id);
$refus = $avisC->refus($id, $uid);
$erreur = '';
$note = 0;
$commentaire = '';

if ($refus == '' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $note = (int) mobiliteChamp('note');
    $commentaire = mobiliteChamp('commentaire');
    if (!mobiliteCsrfValide()) {
        $erreur = "Formulaire expiré. Réessayez.";
    } else {
        $resultat = $avisC->ajouter(new AvisTrajet($id, $note, $commentaire), $uid, $resa['conducteur_id']);
        if ($resultat[0]) {
            header('Location: mes_reservations.php?msg=avis');
            exit;
        }
        $erreur = $resultat[1];
    }
}

$pageTitle = 'Donner un avis';
$currentPage = 'trajets';
$extraScripts = '<script src="../../assets/js/trajets.js"></script>';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../../includes/front/head.php'; ?>
</head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/mobilite_bg.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/mobilite_nav.php'; ?>
    <div class="container py-5" style="min-height: 60vh;">
        <div class="row justify-content-center"><div class="col-md-8 col-lg-6">
        <h2 class="mb-4">Donner un avis</h2>
        <?php if ($refus != '') { ?>
            <div class="alert alert-warning"><span><?= htmlspecialchars($refus) ?></span> <a href="mes_reservations.php">Mes réservations</a></div>
        <?php } else { ?>
            <?php if ($erreur != '') { ?><div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div><?php } ?>
            <form method="POST" id="formAvis" action="donner_avis.php?id=<?= $id ?>" class="p-4 bg-light rounded">
                <?= mobiliteChampCsrf() ?>
                <p><strong><?= htmlspecialchars($resa['conducteur_nom']) ?></strong><br>
                    <?= htmlspecialchars($resa['depart']) ?> → <?= htmlspecialchars($resa['arrivee']) ?>, <?= mobiliteDate($resa['date_depart']) ?></p>
                <!-- De 5 à 1 : le CSS allume l'étoile choisie et celles qui la suivent -->
                <fieldset class="tr-choix mb-3">
                    <legend class="form-label">Votre note</legend>
                    <div>
                    <?php for ($i = 5; $i >= 1; $i--) { ?>
                        <input type="radio" name="note" id="note<?= $i ?>" value="<?= $i ?>" <?= $note == $i ? 'checked' : '' ?>>
                        <label for="note<?= $i ?>" title="<?= $i ?> / 5">★</label>
                    <?php } ?>
                    </div>
                </fieldset>
                <div class="mb-3">
                    <label class="form-label" for="commentaire">Commentaire (facultatif)</label>
                    <textarea id="commentaire" name="commentaire" class="form-control" rows="3" maxlength="300"><?= htmlspecialchars($commentaire) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100">Envoyer mon avis</button>
            </form>
        <?php } ?>
        </div></div>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
</body>
</html>
