<?php
// Espace du commerçant : il ajoute, modifie et supprime les offres de SES commerces.
require_once __DIR__ . '/../../includes/front/commercant_guard.php';
require_once __DIR__ . '/../../controllers/CommerceC.php';
require_once __DIR__ . '/../../controllers/OffreC.php';
require_once __DIR__ . '/../../models/Offre.php';

$commerceC = new CommerceC();
$offreC = new OffreC();
$commerces = $commerceC->getCommercesDe($uid);
$mesIds = array_map('intval', array_column($commerces, 'id'));

// Une offre n'est modifiable que si son commerce appartient au commerçant connecté.
function monOffre($offreC, $mesIds, $id) {
    $o = $offreC->getOffre((int) $id);
    return $o && in_array((int) $o['commerce_id'], $mesIds, true) ? $o : false;
}

$errors = [];
$vide = ['id' => 0, 'commerce_id' => $mesIds[0] ?? 0, 'titre' => '', 'description' => '', 'reduction' => '', 'date_debut' => date('Y-m-d'), 'date_fin' => ''];
$d = isset($_GET['id']) ? (monOffre($offreC, $mesIds, $_GET['id']) ?: $vide) : $vide;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'Action refusée : formulaire expiré. Réessayez.';
    } elseif ($id && !monOffre($offreC, $mesIds, $id)) {
        $errors[] = 'Cette offre ne vous appartient pas.';
    } elseif (isset($_POST['supprimer'])) {
        $offreC->deleteOffre($id);
        $_SESSION['flash_offre'] = "L'offre a été supprimée.";
        header('Location: mes_offres.php');
        exit;
    } else {
        [$errors, $d] = $offreC->validate($_POST);
        $d['id'] = $id;
        if (!in_array((int) $d['commerce_id'], $mesIds, true)) { $errors[] = 'Ce commerce ne vous appartient pas.'; }
        if (!$errors) {
            $offre = new Offre($d['commerce_id'], $d['titre'], $d['description'], $d['reduction'], $d['date_debut'], $d['date_fin']);
            $id ? $offreC->updateOffre($id, $offre) : $offreC->addOffre($offre);
            $_SESSION['flash_offre'] = $id ? "L'offre a été modifiée." : "L'offre a été ajoutée.";
            header('Location: mes_offres.php');
            exit;
        }
    }
}

$offres = [];
foreach ($mesIds as $c) { $offres = array_merge($offres, $offreC->getOffres($c)); }
$message = $_SESSION['flash_offre'] ?? '';
unset($_SESSION['flash_offre']);
$h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Mes offres';
$currentPage = 'commerces';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../../includes/front/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>
    <div class="container py-5">
        <h1 class="mb-4">Mes offres</h1>
        <?php if ($message !== '') { ?><div class="alert alert-success"><?= $h($message) ?></div><?php } ?>
        <?php if ($errors) { ?><div class="alert alert-danger"><?= implode('<br>', array_map($h, $errors)) ?></div><?php } ?>

        <?php if (!$commerces) { ?>
            <div class="alert alert-info">Aucun commerce n'est encore relié à votre compte. L'administration doit vous désigner comme propriétaire.</div>
        <?php } else { ?>
        <div class="row g-4">
            <div class="col-lg-5">
                <form method="POST" action="mes_offres.php" class="card p-4" data-valider>
                    <h3 class="mb-3"><?= $d['id'] ? "Modifier l'offre" : 'Ajouter une offre' ?></h3>
                    <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>">
                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <div class="mb-3"><label for="commerce_id">Commerce</label>
                        <select id="commerce_id" name="commerce_id" class="form-select" data-regles="requis">
                            <?php foreach ($commerces as $c) { ?><option value="<?= (int) $c['id'] ?>" <?= (int) $d['commerce_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= $h($c['nom']) ?></option><?php } ?>
                        </select></div>
                    <div class="mb-3"><label for="titre">Titre</label><input id="titre" name="titre" class="form-control" data-regles="requis|min:3|max:255" value="<?= $h($d['titre']) ?>"></div>
                    <div class="mb-3"><label for="description">Description</label><textarea id="description" name="description" class="form-control" data-regles="min:10"><?= $h($d['description']) ?></textarea></div>
                    <div class="mb-3"><label for="reduction">Réduction (%)</label><input type="number" id="reduction" name="reduction" class="form-control" data-regles="requis|entre:1,100" value="<?= $h($d['reduction']) ?>"></div>
                    <div class="row"><div class="col mb-3"><label for="date_debut">Date de début</label><input type="date" id="date_debut" name="date_debut" class="form-control" data-regles="requis" value="<?= $h($d['date_debut']) ?>"></div>
                    <div class="col mb-3"><label for="date_fin">Date de fin</label><input type="date" id="date_fin" name="date_fin" class="form-control" data-regles="requis|apres:date_debut" value="<?= $h($d['date_fin']) ?>"></div></div>
                    <div><button type="submit" class="btn btn-success">Enregistrer</button>
                    <?php if ($d['id']) { ?><a href="mes_offres.php" class="btn btn-secondary">Annuler</a><?php } ?></div>
                </form>
            </div>
            <div class="col-lg-7">
                <table class="table">
                    <thead class="table-dark"><tr><th>Commerce</th><th>Titre</th><th>Réduction</th><th>Date de fin</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if (!$offres) { ?><tr><td colspan="5">Aucune offre pour le moment.</td></tr><?php } ?>
                    <?php foreach ($offres as $o) { ?>
                        <tr>
                            <td><?= $h($o['commerce_nom']) ?></td><td><?= $h($o['titre']) ?></td><td>-<?= (int) $o['reduction'] ?>%</td><td><?= date('d/m/Y', strtotime($o['date_fin'])) ?></td>
                            <td><a href="mes_offres.php?id=<?= (int) $o['id'] ?>" class="btn btn-primary btn-sm">Modifier</a>
                                <form method="POST" action="mes_offres.php" class="d-inline">
                                    <input type="hidden" name="csrf" value="<?= $h($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                                    <button type="submit" name="supprimer" value="1" class="btn btn-danger btn-sm" data-confirm="Supprimer cette offre ?">Supprimer</button>
                                </form></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php } ?>
    </div>
    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
