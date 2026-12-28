<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/EvenementC.php';
require_once __DIR__ . '/../../controllers/LieuC.php';

$ec = new EvenementC();
$lc = new LieuC();

if (isset($_POST['supprimer'])) {
    $ec->deleteEvenement($_POST['id']);
    header('Location: admin_events.php');
    exit;
}

$lieux = $lc->getLieux();
$tri = 'date';
if (isset($_GET['tri'])) {
    $tri = $_GET['tri'];
}
$tous = $ec->getEvenements($tri);

$nbEvenements = count($tous);
$nbAvenir = 0;
$nbInscriptions = 0;
$recette = 0;
foreach ($tous as $e) {
    if ($ec->getStatut($e) != 'Terminé') {
        $nbAvenir = $nbAvenir + 1;
    }
    $nbInscriptions = $nbInscriptions + $e['nb_inscrits'];
    $recette = $recette + $e['prix'] * $e['nb_inscrits'];
}

if (isset($_GET['lieu']) && $_GET['lieu'] != '') {
    $evenements = $ec->getEvenementsByLieu($_GET['lieu']);
} elseif (isset($_GET['mot']) && $_GET['mot'] != '') {
    $evenements = $ec->rechercherEvenements($_GET['mot']);
} else {
    $evenements = $tous;
}

$currentPage = 'events';
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Gestion des Événements</h2>
    <div>
        <a href="admin_stats_events.php" class="btn btn-primary"><i class="fa fa-chart-bar me-1"></i>Statistiques</a>
        <a href="export_inscriptions.php" class="btn btn-outline-secondary">Exporter les inscriptions (CSV)</a>
        <a href="add_event.php" class="btn btn-success">+ Nouvel Événement</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm text-center"><h3><?= $nbEvenements ?></h3>Événements</div></div>
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm text-center"><h3><?= $nbAvenir ?></h3>À venir</div></div>
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm text-center"><h3><?= $nbInscriptions ?></h3>Inscriptions</div></div>
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm text-center"><h3><?= $recette ?> DT</h3>Recette</div></div>
</div>

<p>
    Trier par :
    <a href="admin_events.php?tri=date">Date</a> |
    <a href="admin_events.php?tri=titre">Titre</a> |
    <a href="admin_events.php?tri=prix">Prix croissant</a> |
    <a href="admin_events.php?tri=prix_desc">Prix décroissant</a>
</p>

<div class="row g-2 mb-3">
    <form method="GET" class="col-md-6 d-flex">
        <input type="text" name="mot" class="form-control me-2" placeholder="Rechercher un titre">
        <button class="btn btn-primary">Rechercher</button>
    </form>
    <form method="GET" class="col-md-6 d-flex">
        <select name="lieu" class="form-control me-2">
            <option value="">Tous les lieux</option>
            <?php foreach ($lieux as $l) { ?>
                <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nom']) ?></option>
            <?php } ?>
        </select>
        <button class="btn btn-primary">Filtrer</button>
    </form>
</div>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>Photo</th><th>Titre</th><th>Date</th><th>Lieu</th><th>Prix</th><th>Inscrits</th><th>Remplissage</th><th>Recette</th><th>Statut</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php if (empty($evenements)) { ?>
            <tr><td colspan="10" class="text-center">Aucun événement.</td></tr>
        <?php } ?>
        <?php foreach ($evenements as $e) { ?>
        <?php $statut = $ec->getStatut($e); ?>
        <tr>
            <td><img src="../../<?= $ec->getImage($e) ?>" style="height: 45px; width: 70px; object-fit: cover; border-radius: 8px;" alt=""></td>
            <td><?= htmlspecialchars($e['titre']) ?></td>
            <td><?= date('d/m/Y H:i', strtotime($e['date_evenement'])) ?></td>
            <td><?= htmlspecialchars($e['lieu_nom']) ?> (<?= htmlspecialchars($e['lieu_ville']) ?>)</td>
            <td><?= $ec->afficherPrix($e['prix']) ?></td>
            <td>
                <?= $e['nb_inscrits'] ?> / <?= $e['capacite'] ?>
                <?php if ($e['nb_attente'] > 0) { ?>
                    <br><small class="text-warning">+ <?= $e['nb_attente'] ?> en attente</small>
                <?php } ?>
            </td>
            <td style="min-width: 110px;">
                <div class="progress">
                    <div class="progress-bar" style="width: <?= $ec->getTaux($e) ?>%"><?= $ec->getTaux($e) ?>%</div>
                </div>
            </td>
            <td><?= $e['prix'] * $e['nb_inscrits'] ?> DT</td>
            <td><span class="badge bg-<?= $ec->getBadge($statut) ?>"><?= $statut ?></span></td>
            <td>
                <a href="admin_inscriptions.php?id=<?= $e['id'] ?>" class="btn btn-info btn-sm">Inscrits</a>
                <a href="edit_event.php?id=<?= $e['id'] ?>" class="btn btn-primary btn-sm">Modifier</a>
                <form method="POST" style="display:inline;"><?= champCsrf() ?>
                    <input type="hidden" name="id" value="<?= $e['id'] ?>">
                    <button type="submit" name="supprimer" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cet événement ?')">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php } ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
