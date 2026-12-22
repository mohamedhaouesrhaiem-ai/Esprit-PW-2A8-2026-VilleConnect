<?php
require_once '../../Controllers/ReclamationC.php';
require_once '../../Models/Reclamation.php';
require_once '../../Controllers/NotificationC.php';

$reclamationC = new ReclamationC();
$notificationC = new NotificationC();
$erreurs = [];
$message = '';

require_once '../includes/front_guard.php';

$id = '';
if (isset($_GET['id'])) { $id = $_GET['id']; }
if (isset($_POST['id'])) { $id = $_POST['id']; }

$r = $reclamationC->getReclamation($id);

$modifiable = false;
if ($r && $r['utilisateur_id'] == $uid && $r['statut'] == 'En attente') {
    $modifiable = true;
}

if ($modifiable && isset($_POST['enregistrer'])) {
    $erreurs = $reclamationC->valider($uid, $_POST['type'], $_POST['sujet'], $_POST['description']);
    $fichier = $r['fichier'];
    if (empty($erreurs) && isset($_FILES['fichier'])) {
        $pdf = $reclamationC->enregistrerPdf($_FILES['fichier']);
        if (!empty($pdf['erreur'])) {
            $erreurs[] = $pdf['erreur'];
        }
        if (empty($pdf['erreur']) && !empty($pdf['nom'])) {
            $reclamationC->supprimerPdf($r['fichier']);
            $fichier = $pdf['nom'];
        }
    }
    if (empty($erreurs)) {
        $reclamationC->updateReclamation($id, new Reclamation($uid, $_POST['type'], $_POST['sujet'], $_POST['description'], $fichier));
        $nom = $utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom'];
        $notificationC->addNotification(new Notification('admin', $uid, $id,
            "Réclamation modifiée par " . $nom . " : " . $_POST['sujet']));
        $message = "Votre réclamation a été modifiée.";
        $r['fichier'] = $fichier;
    }
    $r['type'] = $_POST['type'];
    $r['sujet'] = $_POST['sujet'];
    $r['description'] = $_POST['description'];
}

$pageTitle = 'Modifier une réclamation';
$currentPage = 'reclamations';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once '../includes/head.php'; ?>
</head>
<body>
    <?php require_once '../includes/spinner.php'; ?>
    <?php require_once '../includes/navbar.php'; ?>

    <div class="container py-5" style="max-width: 720px;">
        <h2 class="mb-4">Modifier ma réclamation</h2>

        <?php if (!$modifiable) { ?>
            <div class="alert alert-danger">Cette réclamation ne peut plus être modifiée (elle est déjà en cours de traitement, ou elle n'existe pas).</div>
        <?php } else { ?>
            <?php if (!empty($message)) { ?>
                <div class="alert alert-success"><?= $message; ?></div>
            <?php } ?>
            <?php if (!empty($erreurs)) { ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($erreurs as $e) { ?>
                            <li><?= $e; ?></li>
                        <?php } ?>
                    </ul>
                </div>
            <?php } ?>

            <form method="POST" action="modifier_reclamation.php" enctype="multipart/form-data" class="p-4 bg-light rounded">
                <input type="hidden" name="id" value="<?= $r['id']; ?>">
                <div class="mb-3">
                    <label for="type" class="form-label">Type</label>
                    <select name="type" id="type" class="form-select">
                        <?php foreach ($reclamationC->getTypes() as $t) { ?>
                            <?php if ($t == $r['type']) { ?>
                                <option value="<?= $t; ?>" selected><?= $t; ?></option>
                            <?php } else { ?>
                                <option value="<?= $t; ?>"><?= $t; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="sujet" class="form-label">Sujet</label>
                    <input type="text" name="sujet" id="sujet" class="form-control" minlength="5" maxlength="150" value="<?= $r['sujet']; ?>">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="description" id="description" class="form-control" rows="5" minlength="20"><?= $r['description']; ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="fichier" class="form-label">Pièce jointe PDF</label>
                    <?php if (!empty($r['fichier'])) { ?>
                        <p class="small mb-1">PDF actuel : <a href="../../uploads/<?= $r['fichier']; ?>" target="_blank">voir</a> (choisissez un fichier pour le remplacer)</p>
                    <?php } ?>
                    <input type="file" name="fichier" id="fichier" class="form-control" accept=".pdf,application/pdf">
                </div>
                <button type="submit" name="enregistrer" class="btn btn-primary">Enregistrer</button>
            </form>
        <?php } ?>

        <p class="mt-4"><a href="reclamations.php">Retour à mes réclamations</a></p>
    </div>

    <?php require_once '../includes/footer.php'; ?>
    <?php require_once '../includes/scripts.php'; ?>
