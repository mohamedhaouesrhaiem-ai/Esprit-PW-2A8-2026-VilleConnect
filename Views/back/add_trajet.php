<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/TrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$controller = new TrajetC();
$users = $controller->getUtilisateurs();

$errors = array();
$in = array(
    'conducteur_id' => '',
    'depart'        => '',
    'arrivee'       => '',
    'date_depart'   => '',
    'places'        => 3,
    'prix'          => ''
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // 1) On garde ce que l'administrateur a saisi
    foreach ($in as $nom => $valeur) {
        if (isset($_POST[$nom])) {
            $in[$nom] = mobiliteChamp($nom);
        }
    }

    // 2) Contrôle de saisie (PHP)
    $resultat = $controller->validate($_POST);
    $errors = $resultat[0];
    $d = $resultat[1];

    if (!mobiliteCsrfValide()) {
        $errors[] = "Formulaire expiré. Réessayez.";
    }

    if (count($errors) == 0) {
        $trajet = new Trajet($d['conducteur_id'], $d['depart'], $d['arrivee'], $d['date_depart'], $d['places'], $d['prix']);
        $ok = $controller->addTrajet($trajet);

        if ($ok) {
            header('Location: admin_trajets.php?msg=cree');
            exit;
        } else {
            $errors[] = "Erreur lors de l'enregistrement.";
        }
    }
}

$currentPage = 'trajets';
$title = 'Ajouter un trajet | VilleConnect Admin';
ob_start();
?>
<h3>Ajouter un trajet</h3>
<?php require __DIR__ . '/partials/form_trajet.php'; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>