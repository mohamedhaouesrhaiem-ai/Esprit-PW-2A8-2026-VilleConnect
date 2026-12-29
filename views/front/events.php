<?php
require_once __DIR__ . '/../../controllers/EvenementC.php';
require_once __DIR__ . '/../../controllers/LieuC.php';

$ec = new EvenementC();
$lc = new LieuC();
$lieux = $lc->getLieux();

if (isset($_GET['lieu']) && $_GET['lieu'] != '') {
    $evenements = $ec->getEvenementsByLieu($_GET['lieu']);
} elseif (isset($_GET['mot']) && $_GET['mot'] != '') {
    $evenements = $ec->rechercherEvenements($_GET['mot']);
} else {
    $evenements = $ec->getEvenements();
}

$pageTitle = 'Événements';
$currentPage = 'events';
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
                    <h1 class="display-3 text-white animated slideInDown">Nos Événements</h1>
                </div>
            </div>
        </div>
    </div>

    <div class="container-xxl py-5">
        <div class="container">
            <div class="row g-2 mb-5">
                <form method="GET" class="col-md-6 d-flex">
                    <input type="text" name="mot" class="form-control me-2" placeholder="Rechercher un événement">
                    <button class="btn btn-primary">Rechercher</button>
                </form>
                <form method="GET" class="col-md-6 d-flex">
                    <select name="lieu" class="form-select me-2">
                        <option value="">Tous les lieux</option>
                        <?php foreach ($lieux as $l) { ?>
                            <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nom']) ?></option>
                        <?php } ?>
                    </select>
                    <button class="btn btn-primary">Filtrer</button>
                </form>
            </div>

            <div class="row g-4 justify-content-center">
                <?php if (empty($evenements)) { ?>
                    <div class="text-center"><p>Aucun événement.</p></div>
                <?php } ?>
                <?php foreach ($evenements as $e) { ?>
                <?php
                    $statut = $ec->getStatut($e);
                    $restantes = $e['capacite'] - $e['nb_inscrits'];
                ?>
                <div class="col-lg-4 col-md-6">
                    <div class="course-item bg-light">
                        <div class="position-relative overflow-hidden">
                            <img class="img-fluid" src="../../<?= $ec->getImage($e) ?>" alt="">
                            <span class="badge bg-<?= $ec->getBadge($statut) ?> position-absolute top-0 end-0 m-3"><?= $statut ?></span>
                            <div class="w-100 d-flex justify-content-center position-absolute bottom-0 start-0 mb-4">
                                <?php if ($statut == 'À venir') { ?>
                                    <a href="inscription.php?id=<?= $e['id'] ?>" class="btn btn-primary" style="border-radius: 30px;">S'inscrire</a>
                                <?php } elseif ($statut == 'Complet') { ?>
                                    <a href="inscription.php?id=<?= $e['id'] ?>" class="btn btn-warning" style="border-radius: 30px;">Liste d'attente</a>
                                <?php } else { ?>
                                    <span class="btn btn-secondary disabled" style="border-radius: 30px;"><?= $statut ?></span>
                                <?php } ?>
                            </div>
                        </div>
                        <div class="text-center p-4 pb-0">
                            <h3 class="mb-0"><?= date('d/m/Y H:i', strtotime($e['date_evenement'])) ?></h3>
                            <h5 class="mb-2"><?= htmlspecialchars($e['titre']) ?></h5>
                            <h5 class="text-primary"><?= $ec->afficherPrix($e['prix']) ?></h5>
                            <p class="small"><?= htmlspecialchars($e['description']) ?></p>
                        </div>
                        <div class="d-flex border-top">
                            <small class="flex-fill text-center py-2"><i class="fa fa-map-marker-alt text-primary me-2"></i><?= htmlspecialchars($e['lieu_nom']) ?>, <?= htmlspecialchars($e['lieu_ville']) ?></small>
                            <small class="flex-fill text-center py-2 border-start"><i class="fa fa-users text-primary me-2"></i><?= max(0, $restantes) ?> place(s)</small>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
