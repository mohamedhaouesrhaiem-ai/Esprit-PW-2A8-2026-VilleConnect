<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/InscriptionC.php';

$ic = new InscriptionC();
$inscriptions = $ic->getToutesInscriptions();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="inscriptions.csv"');

echo "\xEF\xBB\xBF";
echo "Evenement;Prix;Participant;Email;Statut;Date inscription\n";
foreach ($inscriptions as $i) {
    echo $i['titre'] . ";" . $i['prix'] . ";" . $i['nom_participant'] . ";" . $i['email_participant'] . ";" . $i['statut'] . ";" . $i['date_inscription'] . "\n";
}
?>
