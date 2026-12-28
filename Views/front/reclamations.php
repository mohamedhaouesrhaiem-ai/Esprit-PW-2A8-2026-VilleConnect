<?php
require_once __DIR__ . '/../../controllers/ReclamationC.php';
require_once __DIR__ . '/../../models/Reclamation.php';
require_once __DIR__ . '/../../controllers/NotificationC.php';

$reclamationC = new ReclamationC();
$notificationC = new NotificationC();
$reponseC = new ReponseReclamationC();
$erreurs = [];
$message = '';

require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();

$type = '';
$sujet = '';
$description = '';

if (isset($_POST['envoyer'])) {
    $type = $_POST['type'];
    $sujet = $_POST['sujet'];
    $description = $_POST['description'];
    $erreurs = $reclamationC->valider($uid, $type, $sujet, $description);
    $pdf = ['nom' => '', 'erreur' => ''];
    if (empty($erreurs) && isset($_FILES['fichier'])) {
        $pdf = $reclamationC->enregistrerPdf($_FILES['fichier']);
        if (!empty($pdf['erreur'])) {
            $erreurs[] = $pdf['erreur'];
        }
    }
    if (empty($erreurs)) {
        $reclamationC->addReclamation(new Reclamation($uid, $type, $sujet, $description, $pdf['nom']));
        $mesDernieres = $reclamationC->getReclamationsUtilisateur($uid);
        $nouvelId = $mesDernieres[0]['id'];
        $nom = $utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom'];
        $notificationC->addNotification(new Notification('admin', $uid, $nouvelId,
            "Nouvelle réclamation de " . $nom . " : " . $sujet));
        $message = "Votre réclamation a été envoyée. Elle sera traitée par l'administration.";
        $type = '';
        $sujet = '';
        $description = '';
    }
}

if (isset($_POST['supprimer_id'])) {
    $r = $reclamationC->getReclamation($_POST['supprimer_id']);
    if ($r && $r['utilisateur_id'] == $uid && $r['statut'] == 'En attente') {
        $reclamationC->deleteReclamation($_POST['supprimer_id']);
        $message = "La réclamation a été supprimée.";
    }
}

$mesReclamations = [];
$avecReponses = [];
$totalReponses = 0;
if (!empty($uid)) {
    $mesReclamations = $reclamationC->getReclamationsUtilisateur($uid);
    foreach ($mesReclamations as $key => $r) {
        $reponses = $reponseC->getReponses($r['id']);
        $mesReclamations[$key]['nbReponses'] = count($reponses);
        if (count($reponses) > 0) {
            $r['reponses'] = $reponses;
            $avecReponses[] = $r;
            $totalReponses = $totalReponses + count($reponses);
        }
    }
}

$vue = 'reclamations';
if (isset($_GET['vue']) && $_GET['vue'] == 'reponses') {
    $vue = 'reponses';
}

$pageTitle = 'Réclamations';
$currentPage = 'reclamations';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../../includes/front/head.php'; ?>
</head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>

    <div class="container-fluid bg-primary py-5 mb-5 page-header">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-10 text-center">
                    <h1 class="display-3 text-white animated slideInDown">Réclamations</h1>
                    <p class="text-white">Un problème avec un commerce, un trajet ou un événement ? Dites-le nous.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container py-3">
        <?php if (empty($uid)) { ?>
            <div class="alert alert-info">
                Utilisateur de démonstration introuvable : importez database_reclamation_seule.sql.
            </div>
        <?php } ?>

        <?php if (!empty($message)) { ?>
            <div class="alert alert-success"><?= htmlspecialchars((string) $message) ?></div>
        <?php } ?>
        <?php if (!empty($erreurs)) { ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($erreurs as $e) { ?>
                        <li><?= htmlspecialchars((string) $e) ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>

        <div class="row g-5">
            <section class="col-lg-5">
                <h2 class="mb-4">Nouvelle réclamation</h2>
                <?php if (empty($uid)) { ?>
                    <p class="text-muted">Choisissez d'abord votre nom en haut de la page.</p>
                <?php } else { ?>
                <form data-valider method="POST" action="reclamations.php" enctype="multipart/form-data" class="p-4 bg-light rounded"><?= champCsrf() ?>
                    <div class="mb-3">
                        <label for="type" class="form-label">Type</label>
                        <select name="type" data-regles="requis" id="type" class="form-select">
                            <option value="">-- Choisir --</option>
                            <?php foreach ($reclamationC->getTypes() as $t) { ?>
                                <?php if ($t == $type) { ?>
                                    <option value="<?= htmlspecialchars((string) $t) ?>" selected><?= htmlspecialchars((string) $t) ?></option>
                                <?php } else { ?>
                                    <option value="<?= htmlspecialchars((string) $t) ?>"><?= htmlspecialchars((string) $t) ?></option>
                                <?php } ?>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="sujet" class="form-label">Sujet</label>
                        <input type="text" name="sujet" data-regles="requis|min:5|max:150" id="sujet" class="form-control" minlength="5" maxlength="150" placeholder="Ex : Remise non appliquée" value="<?= htmlspecialchars((string) $sujet) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="description" data-regles="requis|min:20|max:2000" id="description" class="form-control" rows="5" minlength="20" placeholder="Décrivez le problème (20 caractères minimum)"><?= htmlspecialchars((string) $description) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="fichier" class="form-label">Pièce jointe PDF (facultative, 2 Mo maximum)</label>
                        <input type="file" name="fichier" data-regles="pdf" id="fichier" class="form-control" accept=".pdf,application/pdf">
                    </div>
                    <button type="submit" name="envoyer" class="btn btn-primary w-100">Envoyer la réclamation</button>
                </form>
                <?php } ?>
            </section>

            <section class="col-lg-7">
                <ul class="nav nav-tabs mb-4">
                    <li class="nav-item">
                        <?php if ($vue == 'reclamations') { ?>
                            <a class="nav-link active fw-bold" href="reclamations.php">Mes réclamations (<?= count($mesReclamations); ?>)</a>
                        <?php } else { ?>
                            <a class="nav-link" href="reclamations.php">Mes réclamations (<?= count($mesReclamations); ?>)</a>
                        <?php } ?>
                    </li>
                    <li class="nav-item">
                        <?php if ($vue == 'reponses') { ?>
                            <a class="nav-link active fw-bold" href="reclamations.php?vue=reponses">Mes réponses (<?= htmlspecialchars((string) $totalReponses) ?>)</a>
                        <?php } else { ?>
                            <a class="nav-link" href="reclamations.php?vue=reponses">Mes réponses (<?= htmlspecialchars((string) $totalReponses) ?>)</a>
                        <?php } ?>
                    </li>
                </ul>

                <?php if ($vue == 'reclamations') { ?>
                <?php if (empty($mesReclamations)) { ?>
                    <p class="text-muted">Vous n'avez encore envoyé aucune réclamation.</p>
                <?php } ?>

                <?php foreach ($mesReclamations as $r) { ?>
                <article class="card mb-3" id="reclamation-<?= $r['id']; ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <h3 class="h5 mb-1"><?= htmlspecialchars((string) $r['sujet']) ?></h3>
                            <span class="badge <?= $r['couleur']; ?>"><?= htmlspecialchars((string) $r['statut']) ?></span>
                        </div>
                        <p class="small text-muted mb-2"><?= htmlspecialchars((string) $r['type']) ?> · <?= htmlspecialchars((string) $r['date_creation']) ?></p>
                        <p class="mb-2"><?= htmlspecialchars((string) $r['description']) ?></p>

                        <?php if (!empty($r['fichier'])) { ?>
                            <p class="mb-2"><a href="../../uploads/reclamations/<?= htmlspecialchars((string) $r['fichier']) ?>" target="_blank"><i class="fa fa-file-pdf me-1"></i>Voir le PDF joint</a></p>
                        <?php } ?>
                        <?php if ($r['nbReponses'] > 0) { ?>
                            <p class="mb-2"><a href="reclamations.php?vue=reponses#reponses-<?= $r['id']; ?>"><?= $r['nbReponses']; ?> réponse(s) de l'administration</a></p>
                        <?php } ?>

                        <span class="badge <?= $r['couleur']; ?>"><?= htmlspecialchars((string) $r['statut']) ?></span>
                    </div>
                </article>
                <?php } ?>
                <?php } ?>

                <?php if ($vue == 'reponses') { ?>
                <?php if (empty($avecReponses)) { ?>
                    <p class="text-muted">Aucune réponse de l'administration pour le moment.</p>
                <?php } ?>

                <?php foreach ($avecReponses as $r) { ?>
                <article class="card mb-3" id="reponses-<?= $r['id']; ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <h3 class="h5 mb-1">Réclamation : <?= htmlspecialchars((string) $r['sujet']) ?></h3>
                            <span class="badge <?= $r['couleur']; ?>"><?= htmlspecialchars((string) $r['statut']) ?></span>
                        </div>
                        <p class="small text-muted mb-3"><?= htmlspecialchars((string) $r['type']) ?> · <?= htmlspecialchars((string) $r['date_creation']) ?></p>
                        <?php foreach ($r['reponses'] as $rep) { ?>
                            <div class="p-3 mb-2 bg-light rounded">
                                <p class="small fw-bold mb-1">Réponse · <?= htmlspecialchars((string) $rep['date_reponse']) ?></p>
                                <p class="mb-0"><?= htmlspecialchars((string) $rep['message']) ?></p>
                            </div>
                        <?php } ?>
                    </div>
                </article>
                <?php } ?>
                <?php } ?>
            </section>
        </div>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
