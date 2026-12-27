<?php
// Métiers du module Trajets : tables, distance, prix conseillé, CO2.
require_once __DIR__ . '/../config/database.php';

// Crée les tables de sql/trajets_metier.sql si elles n'existent pas encore.
function installerMetierTrajets() {
    static $fait = false;
    if ($fait) { return; }
    $fait = true;
    $db = config::getConnexion();
    try {
        $db->query("SELECT 1 FROM NotificationTrajet LIMIT 1");
    } catch (Exception $e) {
        $sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/../sql/trajets_metier.sql'));
        foreach (explode(';', $sql) as $requete) {
            if (trim($requete) != '') { $db->exec($requete); }
        }
    }
}

// Position approximative de chaque lieu (latitude, longitude)
const POSITIONS = [
    'Centre Ville' => [36.8008, 10.1800], 'Lac 1' => [36.8320, 10.2330], 'Lac 2' => [36.8480, 10.2760], 'Les Berges du Lac' => [36.8380, 10.2450],
    'Gare de Tunis' => [36.7950, 10.1805], 'Aéroport Tunis-Carthage' => [36.8510, 10.2272], 'Bab Saadoun' => [36.8090, 10.1590], 'Le Bardo' => [36.8092, 10.1400],
    'Manouba' => [36.8080, 10.0970], 'El Menzah' => [36.8370, 10.1750], 'El Manar' => [36.8400, 10.1560], 'Ennasr' => [36.8590, 10.1620],
    'Ariana' => [36.8625, 10.1956], 'Ghazela' => [36.8930, 10.1870], 'Charguia' => [36.8400, 10.2050], 'Montplaisir' => [36.8190, 10.1890],
    'Belvédère' => [36.8200, 10.1720], 'Mutuelleville' => [36.8290, 10.1690], 'Carthage' => [36.8528, 10.3233], 'Sidi Bou Saïd' => [36.8687, 10.3416],
    'La Marsa' => [36.8782, 10.3247], 'La Goulette' => [36.8183, 10.3050], 'Radès' => [36.7680, 10.2750], 'Ben Arous' => [36.7531, 10.2189],
    'Mégrine' => [36.7690, 10.2310], 'Ezzahra' => [36.7430, 10.3060], 'Tunis' => [36.8065, 10.1815], 'Sousse' => [35.8256, 10.6360],
];
const DETOUR_ROUTE = 1.25;   // la route est plus longue que la ligne droite
const PRIX_PAR_KM = 0.10;    // DT par passager : partage du carburant, pas un bénéfice
const CO2_PAR_KM = 0.17;     // kg par km pour une voiture (hypothèse du projet)

// Distance estimée par la route, en km (formule de haversine x détour)
function distanceTrajet($depart, $arrivee) {
    if (!isset(POSITIONS[$depart], POSITIONS[$arrivee])) { return 0; }
    [$lat1, $lng1] = array_map('deg2rad', POSITIONS[$depart]);
    [$lat2, $lng2] = array_map('deg2rad', POSITIONS[$arrivee]);
    $a = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;
    return max(1, round(2 * 6371 * asin(sqrt($a)) * DETOUR_ROUTE));
}
// 35 km/h en ville, 80 km/h sur une longue distance
function dureeTrajet($km) { return (int) (ceil($km / ($km > 50 ? 80 : 35) * 60 / 5) * 5); }
// Arrondi à 0,50 DT, au moins 1 DT
function prixConseille($km) { return max(1, round($km * PRIX_PAR_KM * 2) / 2); }
// Un passager laisse sa voiture à la maison
function co2Economise($km, $passagers = 1) { return round($km * CO2_PAR_KM * $passagers, 1); }

function texteDuree($min) { return $min < 60 ? $min . ' min' : intdiv($min, 60) . ' h ' . str_pad($min % 60, 2, '0', STR_PAD_LEFT); }
function nombreFr($n, $dec = 1) { return rtrim(rtrim(number_format((float) $n, $dec, ',', ' '), '0'), ','); }

function etoiles($note, $nb) {
    if ((int) $nb == 0) { return "<span class='text-muted'>Nouveau conducteur</span>"; }
    return "<span class='tr-etoiles' style='--note:" . round((float) $note, 1) . "' role='img' aria-label='" . nombreFr($note) . " / 5'></span> <strong>" . nombreFr($note) . "</strong> <span class='text-muted'>(" . (int) $nb . " avis)</span>";
}
