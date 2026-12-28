<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/LieuC.php';

if (!isset($_GET['id'])) {
    header('Location: admin_lieux.php');
    exit;
}

$id = (int) $_GET['id'];
$lc = new LieuC();
$lieu = $lc->getLieu($id);
if (!$lieu) {
    header('Location: admin_lieux.php');
    exit;
}

$nom = $lieu['nom'];
$adresse = $lieu['adresse'];
$ville = $lieu['ville'];
$capacite = $lieu['capacite'];
$latitude = $lieu['latitude'];
$longitude = $lieu['longitude'];
$erreurs = [];

if (isset($_POST['enregistrer'])) {
    $nom = trim($_POST['nom']);
    $adresse = trim($_POST['adresse']);
    $ville = trim($_POST['ville']);
    $capacite = trim($_POST['capacite']);
    $latitude = trim($_POST['latitude']);
    $longitude = trim($_POST['longitude']);

    $erreurs = $lc->verifier($nom, $adresse, $ville, $capacite, $latitude, $longitude);
    if (empty($erreurs)) {
        $lieu = new Lieu($nom, $adresse, $ville, $capacite, $latitude, $longitude);
        $lc->updateLieu($id, $lieu);
        header('Location: admin_lieux.php');
        exit;
    }
}

$currentPage = 'lieux';
ob_start();
?>
<h3>Modifier le lieu</h3>
<?php require __DIR__ . '/partials/form_lieu.php'; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
