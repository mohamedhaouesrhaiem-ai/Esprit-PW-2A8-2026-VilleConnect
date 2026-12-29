<?php
// Répond en JSON à proposer_trajet.php : distance, durée, prix conseillé et CO2.
require_once __DIR__ . '/../../includes/mobilite_metier.php';
$depart = isset($_GET['depart']) && is_string($_GET['depart']) ? $_GET['depart'] : '';
$arrivee = isset($_GET['arrivee']) && is_string($_GET['arrivee']) ? $_GET['arrivee'] : '';
$km = $depart != $arrivee ? distanceTrajet($depart, $arrivee) : 0;
header('Content-Type: application/json');
echo json_encode(['km' => $km, 'duree' => texteDuree(dureeTrajet($km)), 'prix' => number_format(prixConseille($km), 2, ',', ''), 'co2' => nombreFr(co2Economise($km))]);
