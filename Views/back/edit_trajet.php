<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../controllers/ReservationC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$controller = new TrajetC();
$resaC = new ReservationC();

$id = 0;
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}

$trajet = false;
if ($id > 0) {
    $trajet = $controller->getTrajet($id);
}

if (!$trajet) {
    header('Location: admin_trajets.php?msg=introuvable');
    exit;
}

$modifiable = ($trajet['statut'] == 'actif');

$users = $controller->getUtilisateurs($trajet['conducteur_id']);
$reservees = $resaC->getPlacesReservees($id);
$ancienneDate = date('Y-m-d\TH:i', strtotime($trajet['date_depart']));

$in = array(
    'conducteur_id' => $trajet['conducteur_id'],
    'depart'        => $trajet['depart'],
    'arrivee'       => $trajet['arrivee'],
    'date_depart'   => $ancienneDate,
    'places'        => $trajet['places'],
    'prix'          => $trajet['prix']
);

$errors = array();
if ($modifiable && $_SERVER['REQUEST_METHOD'] == 'POST') {

    foreach ($in as $nom => $valeur) {
        if (isset($_POST[$nom])) {
            $in[$nom] = mobiliteChamp($nom);
        }
    }

    $resultat = $controller->validate($_POST, $ancienneDate,$id);
    $errors = $resultat[0];
    $d = $resultat[1];

    if ($d['places'] !== false && $d['places'] < $reservees) {
        $errors[] = "Impossible de descendre sous " . $reservees . " place(s) : elles sont déjà réservées.";
    }

    if ($d['conducteur_id'] && $resaC->passagerADejaReserve($id, $d['conducteur_id'])) {
        $errors[] = "Ce conducteur a déjà une réservation sur ce trajet : il ne peut pas en être le conducteur.";
    }

    if (!mobiliteCsrfValide()) {
        $errors[] = "Formulaire expiré. Réessayez.";
    }

    if (count($errors) == 0) {
        $nouveau = new Trajet($d['conducteur_id'], $d['depart'], $d['arrivee'], $d['date_depart'], $d['places'], $d['prix']);
        $ok = $controller->updateTrajetAdmin($id, $nouveau);

        if ($ok) {
            header('Location: admin_trajets.php?msg=modifie');
        } else {
            header('Location: admin_trajets.php?msg=erreur');
        }
        exit;
    }
}

$currentPage = 'trajets';
$title = 'Modifier un trajet | VilleConnect Admin';
ob_start();
?>
<h3>Modifier le trajet n° <?php echo (int) $id; ?></h3>

<?php if ($modifiable) { ?>
    <?php require __DIR__ . '/partials/form_trajet.php'; ?>
<?php } else { ?>
    <div class="alert alert-warning">
        Ce trajet est annulé : il n'est plus modifiable.
        <a href="admin_trajets.php">Retour à la liste</a>
    </div>
<?php } ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>