<?php
require_once __DIR__ . '/NotificationTrajetC.php';

class EmbarquementC {
    const LETTRES = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sans I, O, 0, 1 : on les confond

    function __construct() { installerMetierTrajets(); }

    // Code de la réservation, créé la première fois qu'on le demande
    function getCarte($reservationId) {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT * FROM Embarquement WHERE reservation_id = ?");
        for ($essai = 0; $essai < 5; $essai++) {
            $q->execute([$reservationId]);
            $carte = $q->fetch();
            if ($carte) { return $carte; }
            $code = '';
            for ($i = 0; $i < 6; $i++) { $code .= self::LETTRES[random_int(0, strlen(self::LETTRES) - 1)]; }
            // IGNORE : si le code existe déjà, on recommence avec un autre
            $db->prepare("INSERT IGNORE INTO Embarquement (reservation_id, code) VALUES (?, ?)")->execute([$reservationId, $code]);
        }
        return false;
    }
    // Le conducteur valide le code de son passager, de 2 h avant à 12 h après le départ
    function valider($code, $trajetId, $conducteurId) {
        $code = strtoupper(trim($code));
        if (!preg_match('/^[A-Z0-9]{6}$/', $code)) { return [false, "Le code contient 6 lettres ou chiffres."]; }
        $db = config::getConnexion();
        $q = $db->prepare("SELECT e.*, r.statut, r.nb_places, t.date_depart, t.statut AS trajet_statut, r.passager_id, CONCAT(u.prenom, ' ', u.nom) AS passager
                           FROM Embarquement e JOIN Reservation r ON r.id = e.reservation_id JOIN Trajet t ON t.id = r.trajet_id JOIN utilisateur u ON u.id = r.passager_id
                           WHERE e.code = ? AND t.id = ? AND t.conducteur_id = ?");
        $q->execute([$code, $trajetId, $conducteurId]);
        $c = $q->fetch();
        if (!$c) { return [false, "Ce code ne correspond à aucun passager de ce trajet."]; }
        if ($c['statut'] != 'confirmee' || $c['trajet_statut'] != 'actif') { return [false, "Cette réservation est annulée."]; }
        if ($c['valide']) { return [false, $c['passager'] . " est déjà à bord."]; }
        $ecart = strtotime($c['date_depart']) - time();
        if ($ecart > 7200) { return [false, "Trop tôt : l'embarquement ouvre 2 heures avant le départ."]; }
        if ($ecart < -43200) { return [false, "Trop tard : ce trajet est terminé."]; }
        $q = $db->prepare("UPDATE Embarquement SET valide = 1, date_validation = NOW() WHERE reservation_id = ? AND valide = 0");
        $q->execute([$c['reservation_id']]);
        if ($q->rowCount() == 0) { return [false, $c['passager'] . " est déjà à bord."]; }
        return [true, $c['passager'] . " est à bord (" . (int) $c['nb_places'] . " place(s))."];
    }
    // reservation_id => valide (0 ou 1)
    function getByTrajet($trajetId) {
        $q = config::getConnexion()->prepare("SELECT e.reservation_id, e.valide FROM Embarquement e JOIN Reservation r ON r.id = e.reservation_id WHERE r.trajet_id = ?");
        $q->execute([$trajetId]);
        return $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
