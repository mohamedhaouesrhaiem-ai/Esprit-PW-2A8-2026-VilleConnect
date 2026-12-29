<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/EvenementC.php';
require_once __DIR__ . '/../../controllers/InscriptionC.php';

if (!isset($_GET['id'])) {
    header('Location: admin_events.php');
    exit;
}

$id = (int) $_GET['id'];
$ec = new EvenementC();
$ic = new InscriptionC();

$evenement = $ec->getEvenement($id);
if (!$evenement) {
    header('Location: admin_events.php');
    exit;
}

if (isset($_POST['supprimer'])) {
    $ic->deleteInscription($_POST['inscription_id']);
    header('Location: admin_inscriptions.php?id=' . $id);
    exit;
}

$inscrits = $ic->getInscriptionsByEvenement($id);
$currentPage = 'events';
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Inscrits : <?= htmlspecialchars($evenement['titre']) ?></h2>
    <a href="admin_events.php" class="btn btn-secondary">Retour</a>
</div>
<p><?= $evenement['nb_inscrits'] ?> confirmé(s) sur <?= $evenement['capacite'] ?> places, <?= $evenement['nb_attente'] ?> en attente - Prix : <?= $ec->afficherPrix($evenement['prix']) ?></p>

<table class="table table-bordered bg-white">
    <thead class="table-dark">
        <tr><th>Nom</th><th>Email</th><th>Statut</th><th>Date d'inscription</th><th>Action</th></tr>
    </thead>
    <tbody>
        <?php if (empty($inscrits)) { ?>
            <tr><td colspan="5" class="text-center">Aucun inscrit.</td></tr>
        <?php } ?>
        <?php foreach ($inscrits as $i) { ?>
        <tr>
            <td><?= htmlspecialchars($i['nom_participant']) ?></td>
            <td><?= htmlspecialchars($i['email_participant']) ?></td>
            <td>
                <?php if ($i['statut'] == 'confirme') { ?>
                    <span class="badge bg-success">Confirmée</span>
                <?php } else { ?>
                    <span class="badge bg-warning">En attente</span>
                <?php } ?>
            </td>
            <td><?= $i['date_inscription'] ?></td>
            <td>
                <form method="POST" style="display:inline;"><?= champCsrf() ?>
                    <input type="hidden" name="inscription_id" value="<?= $i['id'] ?>">
                    <button type="submit" name="supprimer" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cette inscription ?')">Supprimer</button>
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
