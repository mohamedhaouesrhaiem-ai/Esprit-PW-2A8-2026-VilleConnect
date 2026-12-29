<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/EvenementC.php';
require_once __DIR__ . '/../../controllers/LieuC.php';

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
$imageActuelle = '';

if (isset($_POST['enregistrer'])) {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $date = $_POST['date_evenement'];
    $lieu_id = $_POST['lieu_id'];
    $capacite = trim($_POST['capacite']);
    $prix = trim($_POST['prix']);

    $erreurs = $ec->verifier(0, $titre, $description, $date, $lieu_id, $capacite, $prix);
    $image = '';
    if (empty($erreurs)) {
        // Le fichier n'est enregistré que si le reste du formulaire est correct.
        $image = $ec->uploaderImage($_FILES['image'] ?? []);
        if ($image === false) {
            $erreurs[] = "La photo doit être un fichier jpg, png ou webp de 2 Mo maximum.";
        }
    }
    if (empty($erreurs)) {
        $evenement = new Evenement($titre, $description, $date, $lieu_id, $capacite, $prix, $image);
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
