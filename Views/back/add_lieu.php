<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../includes/csrf.php';
exigerCsrf();
require_once __DIR__ . '/../../controllers/LieuC.php';

$lc = new LieuC();
$nom = '';
$adresse = '';
$ville = '';
$capacite = 100;
$latitude = '';
$longitude = '';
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
        $lc->addLieu($lieu);
        header('Location: admin_lieux.php');
        exit;
    }
}

$currentPage = 'lieux';
ob_start();
?>
<h3>Ajouter un lieu</h3>
<?php require __DIR__ . '/partials/form_lieu.php'; ?>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
?>
