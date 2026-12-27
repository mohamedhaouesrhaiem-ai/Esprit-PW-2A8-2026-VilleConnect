<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Reservation.php';
require_once __DIR__ . '/NotificationTrajetC.php';
require_once __DIR__ . '/AttenteTrajetC.php';

class ReservationC {
    function __construct() { installerMetierTrajets(); }
    const SELECT_BASE = "SELECT r.*, t.depart, t.arrivee, t.date_depart, t.prix, t.conducteur_id,
        CONCAT(p.prenom, ' ', p.nom) AS passager_nom, CONCAT(c.prenom, ' ', c.nom) AS conducteur_nom
        FROM Reservation r
        JOIN Trajet t ON r.trajet_id = t.id
        JOIN utilisateur p ON r.passager_id = p.id
        JOIN utilisateur c ON t.conducteur_id = c.id";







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


    function getPlacesReservees($trajetId) {
        $q = config::getConnexion()->prepare(
            "SELECT COALESCE(SUM(nb_places), 0) FROM Reservation WHERE trajet_id = ? AND statut = 'confirmee'"
        );
        $q->execute([$trajetId]);
        return (int) $q->fetchColumn();
    }


    function passagerADejaReserve($trajetId, $passagerId) {
        $q = config::getConnexion()->prepare(
            "SELECT COUNT(*) FROM Reservation WHERE trajet_id = ? AND passager_id = ? AND statut = 'confirmee'"
        );
        $q->execute([$trajetId, $passagerId]);
        return (int) $q->fetchColumn() > 0;
    }


    function getFiltre($trajetId = 0, $statut = '') {
        $sql = self::SELECT_BASE . " WHERE 1 = 1";
        $params = [];

        if ($trajetId > 0) {
            $sql .= " AND r.trajet_id = ?";
            $params[] = $trajetId;
        }
        if ($statut === 'confirmee' || $statut === 'annulee') {
            $sql .= " AND r.statut = ?";
            $params[] = $statut;
        }

        $sql .= " ORDER BY r.date_reservation DESC";
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }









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


            // Le compte du conducteur doit être actif (un compte bloqué ne transporte personne).
            $q = $db->prepare("SELECT statut FROM utilisateur WHERE id = ?");
            $q->execute([$trajet['conducteur_id']]);
            if ($q->fetchColumn() !== 'actif') {
                $db->rollBack();
                return [false, "Ce trajet n'est plus disponible."];
            }

            if ((int) $trajet['conducteur_id'] === (int) $reservation->getPassagerId()) {
                $db->rollBack();
                return [false, "Le conducteur ne peut pas réserver son propre trajet."];
            }


            // Une seule réservation active par passager et par trajet (il peut la modifier).
            if ($this->passagerADejaReserve($trajet['id'], $reservation->getPassagerId())) {
                $db->rollBack();
                return [false, "Vous avez déjà réservé ce trajet : modifiez votre réservation depuis « Mes réservations »."];
            }

            $libres = (int) $trajet['places'] - $this->getPlacesReservees($trajet['id']);
            if ($reservation->getNbPlaces() > $libres) {
                $db->rollBack();
                return [false, "Il ne reste que $libres place(s) sur ce trajet."];
            }


            $db->prepare("INSERT INTO Reservation (trajet_id, passager_id, nb_places) VALUES (?, ?, ?)")
               ->execute([$reservation->getTrajetId(), $reservation->getPassagerId(), $reservation->getNbPlaces()]);
            // Il a sa place : il quitte la liste d'attente.
            $db->prepare("DELETE FROM AttenteTrajet WHERE trajet_id = ? AND passager_id = ?")
               ->execute([$reservation->getTrajetId(), $reservation->getPassagerId()]);

            $db->commit();
            (new NotificationTrajetC())->envoyer($trajet['conducteur_id'], "Nouvelle réservation (" . (int) $reservation->getNbPlaces() . " place(s)) : " . $trajet['depart'] . " → " . $trajet['arrivee'], 'reservations_trajet.php?id=' . (int) $trajet['id']);
            return [true, ''];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            return [false, "La réservation a échoué. Veuillez réessayer."];
        }
    }

    // no cancelling within 2 hours of departure
    function annuler($id, $passagerId) {
        try {
            $sql = "UPDATE Reservation r JOIN Trajet t ON t.id = r.trajet_id
                    SET r.statut = 'annulee'
                    WHERE r.id = ? AND r.passager_id = ? AND r.statut = 'confirmee'
                    AND t.date_depart >= DATE_ADD(NOW(), INTERVAL 2 HOUR)";
            $q = config::getConnexion()->prepare($sql);
            $q->execute([$id, $passagerId]);
            if ($q->rowCount() == 0) { return false; }
        } catch (Exception $e) {
            return false;
        }
        $r = $this->getById($id);
        (new NotificationTrajetC())->envoyer($r['conducteur_id'], $r['passager_nom'] . " a annulé sa réservation : " . $r['depart'] . " → " . $r['arrivee'], 'reservations_trajet.php?id=' . (int) $r['trajet_id']);
        (new AttenteTrajetC())->promouvoir($r['trajet_id']);
        return true;
    }

    function annulerAdmin($id) {
        try {
            $q = config::getConnexion()->prepare(
                "UPDATE Reservation SET statut = 'annulee' WHERE id = ? AND statut = 'confirmee'"
            );
            $q->execute([$id]);
            if ($q->rowCount() == 0) { return false; }
        } catch (Exception $e) {
            return false;
        }
        $r = $this->getById($id);
        (new NotificationTrajetC())->envoyer($r['passager_id'], "Votre réservation a été annulée par l'administration : " . $r['depart'] . " → " . $r['arrivee'], 'mes_reservations.php');
        (new AttenteTrajetC())->promouvoir($r['trajet_id']);
        return true;
    }
    function getById($id) {
        $q = config::getConnexion()->prepare(self::SELECT_BASE . " WHERE r.id = ?");
        $q->execute([$id]);
        return $q->fetch();
    }

    function modifierPlaces($id, $passagerId, $nbPlaces) {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();

            $q = $db->prepare("SELECT r.*, t.statut AS trajet_statut, t.places AS trajet_places, t.date_depart
                               FROM Reservation r JOIN Trajet t ON t.id = r.trajet_id
                               WHERE r.id = ? AND r.passager_id = ? FOR UPDATE");
            $q->execute([$id, $passagerId]);
            $r = $q->fetch();

            if (!$r || $r['statut'] !== 'confirmee') {
                $db->rollBack();
                return [false, "Réservation introuvable ou déjà annulée."];
            }

            if ($r['trajet_statut'] !== 'actif' || strtotime($r['date_depart']) <= time()) {
                $db->rollBack();
                return [false, "Le trajet est annulé ou déjà parti : modification impossible."];
            }

            $q = $db->prepare("SELECT valide FROM Embarquement WHERE reservation_id = ?");
            $q->execute([$id]);
            if ($q->fetchColumn()) {
                $db->rollBack();
                return [false, "Vous êtes déjà à bord : modification impossible."];
            }

            $autres = $this->getPlacesReservees($r['trajet_id']) - (int) $r['nb_places'];
            $libres = (int) $r['trajet_places'] - $autres;
            if ($nbPlaces > $libres) {
                $db->rollBack();
                return [false, "Vous pouvez réserver au maximum " . $libres . " place(s) sur ce trajet."];
            }

            $db->prepare("UPDATE Reservation SET nb_places = ? WHERE id = ?")->execute([$nbPlaces, $id]);

            $db->commit();
            if ($nbPlaces < (int) $r['nb_places']) { (new AttenteTrajetC())->promouvoir($r['trajet_id']); }
            return [true, ''];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            return [false, "La modification a échoué. Veuillez réessayer."];
        }
    }



    function restaurerAdmin($id) {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();


            $q = $db->prepare("SELECT r.*, t.statut AS trajet_statut, t.places AS trajet_places, t.date_depart
                               FROM Reservation r JOIN Trajet t ON t.id = r.trajet_id
                               WHERE r.id = ? FOR UPDATE");
            $q->execute([$id]);
            $r = $q->fetch();
            if (!$r || $r['statut'] !== 'annulee') {
                $db->rollBack();
                return [false, "Cette réservation ne peut pas être rétablie."];
            }
            if ($r['trajet_statut'] !== 'actif' || strtotime($r['date_depart']) <= time()) {
                $db->rollBack();
                return [false, "Le trajet est annulé ou déjà parti : impossible de rétablir la réservation."];
            }
            if ($this->passagerADejaReserve($r['trajet_id'], $r['passager_id'])) {
                $db->rollBack();
                return [false, "Ce passager a déjà une réservation confirmée sur ce trajet."];
            }
            $libres = (int) $r['trajet_places'] - $this->getPlacesReservees($r['trajet_id']);
            if ((int) $r['nb_places'] > $libres) {
                $db->rollBack();
                return [false, "Il ne reste que $libres place(s) : impossible de rétablir cette réservation."];
            }
            $db->prepare("UPDATE Reservation SET statut = 'confirmee' WHERE id = ?")->execute([$id]);
            $db->commit();
            return [true, ''];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            return [false, "L'opération a échoué. Veuillez réessayer."];
        }
    }
}
?>