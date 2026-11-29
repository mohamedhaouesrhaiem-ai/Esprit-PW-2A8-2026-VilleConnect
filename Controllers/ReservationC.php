<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Reservation.php';

class ReservationC {
    // Requête de base : réservation + trajet + nom du passager.
    const SELECT_BASE = "SELECT r.*, t.depart, t.arrivee, t.date_depart, t.prix, t.conducteur_id,
        p.nom AS passager_nom, c.nom AS conducteur_nom
        FROM Reservation r
        JOIN Trajet t ON r.trajet_id = t.id
        JOIN Utilisateur p ON r.passager_id = p.id
        JOIN Utilisateur c ON t.conducteur_id = c.id";

    function getAll() {
        return config::getConnexion()->query(self::SELECT_BASE . " ORDER BY r.date_reservation DESC")->fetchAll();
    }

    function getByPassager($passagerId) {
        $q = config::getConnexion()->prepare(self::SELECT_BASE . " WHERE r.passager_id = ? ORDER BY t.date_depart DESC");
        $q->execute([$passagerId]);
        return $q->fetchAll();
    }

    function getByTrajet($trajetId) {
        $q = config::getConnexion()->prepare(self::SELECT_BASE . " WHERE r.trajet_id = ? ORDER BY r.date_reservation ASC");
        $q->execute([$trajetId]);
        return $q->fetchAll();
    }

    // Nombre de places déjà réservées (réservations confirmées) sur un trajet.
    function getPlacesReservees($trajetId) {
        $q = config::getConnexion()->prepare("SELECT COALESCE(SUM(nb_places), 0) FROM Reservation WHERE trajet_id = ? AND statut = 'confirmee'");
        $q->execute([$trajetId]);
        return (int)$q->fetchColumn();
    }

    // Réserve des places. Retourne [true, ''] ou [false, message d'erreur].
    // La transaction verrouille le trajet pour éviter de vendre deux fois la même place.
    function reserver($reservation) {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $q = $db->prepare("SELECT * FROM Trajet WHERE id = ? FOR UPDATE");
            $q->execute([$reservation->getTrajetId()]);
            $trajet = $q->fetch();

            if (!$trajet || $trajet['statut'] !== 'actif' || strtotime($trajet['date_depart']) <= time()) {
                $db->rollBack();
                return [false, "Ce trajet n'est plus disponible."];
            }
            if ((int)$trajet['conducteur_id'] === (int)$reservation->getPassagerId()) {
                $db->rollBack();
                return [false, "Le conducteur ne peut pas réserver son propre trajet."];
            }
            $libres = (int)$trajet['places'] - $this->getPlacesReservees($trajet['id']);
            if ($reservation->getNbPlaces() > $libres) {
                $db->rollBack();
                return [false, "Il ne reste que $libres place(s) sur ce trajet."];
            }

            $db->prepare("INSERT INTO Reservation (trajet_id, passager_id, nb_places) VALUES (?, ?, ?)")
               ->execute([$reservation->getTrajetId(), $reservation->getPassagerId(), $reservation->getNbPlaces()]);
            $db->commit();
            return [true, ''];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            return [false, "La réservation a échoué. Veuillez réessayer."];
        }
    }

    // Le passager annule sa réservation (seulement si elle est confirmée).
    function annuler($id, $passagerId) {
        try {
            $q = config::getConnexion()->prepare("UPDATE Reservation SET statut = 'annulee' WHERE id = ? AND passager_id = ? AND statut = 'confirmee'");
            $q->execute([$id, $passagerId]);
            return $q->rowCount() > 0;
        } catch (Exception $e) { return false; }
    }
}
?>
