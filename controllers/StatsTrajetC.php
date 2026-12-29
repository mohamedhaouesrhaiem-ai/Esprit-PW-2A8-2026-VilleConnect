<?php
require_once __DIR__ . '/NotificationTrajetC.php';

// Statistiques du Back Office : trajets dont le départ est dans les N derniers mois, ou à venir.
class StatsTrajetC {
    private $debut;

    function __construct($mois = 6) {
        installerMetierTrajets();
        $this->debut = date('Y-m-01', strtotime('first day of -' . ((int) $mois - 1) . ' month'));
    }
    // Une ligne par trajet : tout le reste se calcule à partir de cette liste.
    function getLignes() {
        $sql = "SELECT t.id, t.depart, t.arrivee, t.date_depart, t.places, t.prix, t.statut, t.conducteur_id, CONCAT(u.prenom, ' ', u.nom) AS conducteur,
                       COALESCE(SUM(r.nb_places), 0) AS reservees, COALESCE(SUM(IF(e.valide = 1, r.nb_places, 0)), 0) AS abord
                FROM Trajet t JOIN utilisateur u ON u.id = t.conducteur_id
                LEFT JOIN Reservation r ON r.trajet_id = t.id AND r.statut = 'confirmee'
                LEFT JOIN Embarquement e ON e.reservation_id = r.id
                WHERE t.date_depart >= ? GROUP BY t.id, t.depart, t.arrivee, t.date_depart, t.places, t.prix, t.statut, t.conducteur_id, u.prenom, u.nom ORDER BY t.date_depart";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([$this->debut]);
        return $q->fetchAll();
    }
    function getResume($lignes) {
        $s = ['trajets' => 0, 'annules' => 0, 'places' => 0, 'reservees' => 0, 'abord' => 0, 'co2' => 0, 'mois' => [], 'itineraires' => [], 'conducteurs' => []];
        foreach ($lignes as $t) {
            if ($t['statut'] == 'annule') { $s['annules']++; continue; }
            $s['trajets']++;
            $s['places'] += $t['places'];
            $s['reservees'] += $t['reservees'];
            $s['abord'] += $t['abord'];
            $s['co2'] += co2Economise(distanceTrajet($t['depart'], $t['arrivee']), $t['abord']);

            $mois = date('m/Y', strtotime($t['date_depart']));
            if (!isset($s['mois'][$mois])) { $s['mois'][$mois] = ['places' => 0, 'reservees' => 0]; }
            $s['mois'][$mois]['places'] += $t['places'];
            $s['mois'][$mois]['reservees'] += $t['reservees'];

            $itineraire = $t['depart'] . ' → ' . $t['arrivee'];
            $s['itineraires'][$itineraire] = ($s['itineraires'][$itineraire] ?? 0) + $t['reservees'];
            $c = $t['conducteur_id'];
            if (!isset($s['conducteurs'][$c])) { $s['conducteurs'][$c] = ['id' => $c, 'nom' => $t['conducteur'], 'trajets' => 0, 'reservees' => 0]; }
            $s['conducteurs'][$c]['trajets']++;
            $s['conducteurs'][$c]['reservees'] += $t['reservees'];
        }
        $s['itineraires'] = array_filter($s['itineraires']); // sans les itinéraires jamais réservés
        arsort($s['itineraires']);
        $s['itineraires'] = array_slice($s['itineraires'], 0, 5, true);
        usort($s['conducteurs'], function ($a, $b) { return $b['reservees'] <=> $a['reservees']; });
        $s['conducteurs'] = array_slice($s['conducteurs'], 0, 5);
        $s['remplissage'] = $s['places'] > 0 ? round($s['reservees'] / $s['places'] * 100) : 0;
        $total = $s['trajets'] + $s['annules'];
        $s['taux_annulation'] = $total > 0 ? round($s['annules'] / $total * 100) : 0;
        return $s;
    }
}
