<?php
require_once __DIR__ . '/NotificationTrajetC.php';
require_once __DIR__ . '/ReservationC.php';
require_once __DIR__ . '/TrajetC.php';
require_once __DIR__ . '/../models/AttenteTrajet.php';

class AttenteTrajetC {
    function __construct() { installerMetierTrajets(); }

    function getByTrajet($trajetId) {
        $q = config::getConnexion()->prepare("SELECT a.*, CONCAT(u.prenom, ' ', u.nom) AS passager_nom FROM AttenteTrajet a JOIN utilisateur u ON u.id = a.passager_id WHERE a.trajet_id = ? AND u.statut = 'actif' ORDER BY a.id");
        $q->execute([$trajetId]);
        return $q->fetchAll();
    }
    function getByPassager($passagerId) {
        $sql = "SELECT a.*, t.depart, t.arrivee, t.date_depart,
                       (SELECT COUNT(*) FROM AttenteTrajet x WHERE x.trajet_id = a.trajet_id AND x.id <= a.id) AS position
                FROM AttenteTrajet a JOIN Trajet t ON t.id = a.trajet_id
                WHERE a.passager_id = ? AND t.statut = 'actif' AND t.date_depart > NOW() ORDER BY t.date_depart";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([$passagerId]);
        return $q->fetchAll();
    }
    function inscrire($attente) {
        $trajet = (new TrajetC())->getTrajet($attente->getTrajetId());
        $nb = $attente->getNbPlaces();
        if (!$trajet || $trajet['statut'] != 'actif' || strtotime($trajet['date_depart']) <= time()) { return [false, "Ce trajet n'est plus disponible."]; }
        if ((int) $trajet['conducteur_id'] == (int) $attente->getPassagerId()) { return [false, "Le conducteur ne peut pas réserver son propre trajet."]; }
        if ($nb < 1 || $nb > (int) $trajet['places']) { return [false, "Le nombre de places doit être compris entre 1 et " . (int) $trajet['places'] . "."]; }
        if ((new ReservationC())->passagerADejaReserve($trajet['id'], $attente->getPassagerId())) { return [false, "Vous avez déjà réservé ce trajet."]; }
        if ((int) $trajet['places_restantes'] >= $nb) { return [false, "Il reste des places : réservez directement."]; }
        try {
            $q = config::getConnexion()->prepare("INSERT INTO AttenteTrajet (trajet_id, passager_id, nb_places) VALUES (?, ?, ?)");
            $q->execute([$trajet['id'], $attente->getPassagerId(), $nb]);
            return [true, ''];
        } catch (Exception $e) {
            return [false, "Vous êtes déjà dans la liste d'attente de ce trajet."]; // contrainte UNIQUE
        }
    }
    function quitter($trajetId, $passagerId) {
        $q = config::getConnexion()->prepare("DELETE FROM AttenteTrajet WHERE trajet_id = ? AND passager_id = ?");
        $q->execute([$trajetId, $passagerId]);
        return $q->rowCount() > 0;
    }
    // Une place se libère : on réserve pour le premier de la liste dont la demande tient dans les places libres.
    // À moins de 2 h du départ on ne le fait plus : le passager ne pourrait plus annuler.
    function promouvoir($trajetId) {
        $trajetC = new TrajetC();
        $trajet = $trajetC->getTrajet($trajetId);
        if (!$trajet || $trajet['statut'] != 'actif' || strtotime($trajet['date_depart']) - time() < 7200) { return; }
        $reservationC = new ReservationC();
        $notif = new NotificationTrajetC();
        foreach ($this->getByTrajet($trajetId) as $a) {
            // reserver() refait tous les contrôles et retire le passager de la liste
            $resultat = $reservationC->reserver(new Reservation($trajetId, $a['passager_id'], $a['nb_places']));
            if ($resultat[0]) {
                $notif->envoyer($a['passager_id'], "Une place s'est libérée : votre réservation " . $trajet['depart'] . " → " . $trajet['arrivee'] . " est confirmée.", 'mes_reservations.php');
            }
        }
    }
}
