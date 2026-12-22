<?php
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/../../Controllers/EvenementC.php';
require_once __DIR__ . '/../../Controllers/LieuC.php';

$ec = new EvenementC();
$lc = new LieuC();
$lieux = $lc->getLieux();

$titre = '';
$description = '';
$date = '';
$lieu_id = '';
$capacite = 50;
$prix = 0;
$erreurs = [];

if (isset($_POST['enregistrer'])) {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $date = $_POST['date_evenement'];
    $lieu_id = $_POST['lieu_id'];
    $capacite = trim($_POST['capacite']);
    $prix = trim($_POST['prix']);

    $erreurs = $ec->verifier(0, $titre, $description, $date, $lieu_id, $capacite, $prix);
    if (empty($erreurs)) {
        $evenement = new Evenement($titre, $description, $date, $lieu_id, $capacite, $prix);
        $ec->addEvenement($evenement);
        header('Location: admin_events.php');
        exit;
    }
}

$verifierDate = 'true';
$currentPage = 'events';
ob_start();
?>
<h3>Ajouter un événement</h3>
<?php require __DIR__ . '/partials/form_event.php'; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
