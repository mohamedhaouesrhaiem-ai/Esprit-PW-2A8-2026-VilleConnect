<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/EvenementC.php';
require_once __DIR__ . '/../../controllers/LieuC.php';
require_once __DIR__ . '/../../controllers/InscriptionC.php';

if (!isset($_GET['id'])) {
    header('Location: admin_events.php');
    exit;
}

$id = (int) $_GET['id'];
$ec = new EvenementC();
$lc = new LieuC();
$lieux = $lc->getLieux();

$evenement = $ec->getEvenement($id);
if (!$evenement) {
    header('Location: admin_events.php');
    exit;
}

$titre = $evenement['titre'];
$description = $evenement['description'];
$date = date('Y-m-d\TH:i', strtotime($evenement['date_evenement']));
$lieu_id = $evenement['lieu_id'];
$capacite = $evenement['capacite'];
$prix = $evenement['prix'];
$erreurs = [];
$imageActuelle = $evenement['image'];

if (isset($_POST['enregistrer'])) {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $date = $_POST['date_evenement'];
    $lieu_id = $_POST['lieu_id'];
    $capacite = trim($_POST['capacite']);
    $prix = trim($_POST['prix']);

    $erreurs = $ec->verifier($id, $titre, $description, $date, $lieu_id, $capacite, $prix);
    $image = '';
    if (empty($erreurs)) {
        // Le fichier n'est enregistré que si le reste du formulaire est correct.
        $image = $ec->uploaderImage($_FILES['image'] ?? []);
        if ($image === false) {
            $erreurs[] = "La photo doit être un fichier jpg, png ou webp de 2 Mo maximum.";
        }
    }
    if (empty($erreurs)) {
        if ($image == '') {
            $image = $imageActuelle;
        } else {
            $ec->supprimerImage($imageActuelle);
        }
        $evenement = new Evenement($titre, $description, $date, $lieu_id, $capacite, $prix, $image);
        $ec->updateEvenement($id, $evenement);
        $ic = new InscriptionC();
        $ic->promouvoirAttente($id);
        header('Location: admin_events.php');
        exit;
    }
}

$verifierDate = 'false';
$currentPage = 'events';
ob_start();
?>
<h3>Modifier l'événement</h3>
<?php require __DIR__ . '/partials/form_event.php'; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
