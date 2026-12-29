<?php
require_once __DIR__ . '/NotificationTrajetC.php';
require_once __DIR__ . '/../models/AvisTrajet.php';

class AvisTrajetC {
    function __construct() { installerMetierTrajets(); }

    // Peut-on noter ? Il faut avoir vraiment fait le trajet : carte validée par le conducteur et départ passé.
    function refus($reservationId, $passagerId) {
        $q = config::getConnexion()->prepare("SELECT r.statut, t.date_depart, COALESCE(e.valide, 0) AS valide, a.note
            FROM Reservation r JOIN Trajet t ON t.id = r.trajet_id
            LEFT JOIN Embarquement e ON e.reservation_id = r.id LEFT JOIN AvisTrajet a ON a.reservation_id = r.id
            WHERE r.id = ? AND r.passager_id = ?");
        $q->execute([$reservationId, $passagerId]);
        $r = $q->fetch();
        if (!$r || $r['statut'] != 'confirmee') { return "Réservation introuvable ou annulée."; }
        if (strtotime($r['date_depart']) > time()) { return "Vous pourrez donner un avis après le départ."; }
        if (!$r['valide']) { return "Seuls les passagers montés à bord peuvent donner un avis."; }
        if ($r['note'] !== null) { return "Vous avez déjà donné votre avis."; }
        return '';
    }
    function ajouter($avis, $passagerId, $conducteurId) {
        $refus = $this->refus($avis->getReservationId(), $passagerId);
        if ($refus != '') { return [false, $refus]; }
        if ($avis->getNote() < 1 || $avis->getNote() > 5) { return [false, "Choisissez une note de 1 à 5 étoiles."]; }
        if (mb_strlen($avis->getCommentaire()) > 300) { return [false, "Le commentaire est limité à 300 caractères."]; }
        try {
            $q = config::getConnexion()->prepare("INSERT INTO AvisTrajet (reservation_id, note, commentaire) VALUES (?, ?, ?)");
            $q->execute([$avis->getReservationId(), $avis->getNote(), $avis->getCommentaire()]);
        } catch (Exception $e) { return [false, "Vous avez déjà donné votre avis."]; }
        (new NotificationTrajetC())->envoyer($conducteurId, "Vous avez reçu un avis : " . $avis->getNote() . " / 5", 'conducteur.php?id=' . (int) $conducteurId);
        return [true, ''];
    }
    function getByConducteur($conducteurId) {
        $q = config::getConnexion()->prepare("SELECT a.*, u.prenom, t.depart, t.arrivee FROM AvisTrajet a JOIN Reservation r ON r.id = a.reservation_id
            JOIN Trajet t ON t.id = r.trajet_id JOIN utilisateur u ON u.id = r.passager_id WHERE t.conducteur_id = ? ORDER BY a.date_avis DESC LIMIT 30");
        $q->execute([$conducteurId]);
        return $q->fetchAll();
    }
    // reservation_id => note, pour un passager
    function getNotesDonnees($passagerId) {
        $q = config::getConnexion()->prepare("SELECT a.reservation_id, a.note FROM AvisTrajet a JOIN Reservation r ON r.id = a.reservation_id WHERE r.passager_id = ?");
        $q->execute([$passagerId]);
        return $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    // Bilan du conducteur : trajets faits, passagers à bord, km partagés, CO2, note, niveau
    function getBilan($conducteurId) {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT t.id, t.depart, t.arrivee, SUM(r.nb_places) AS passagers FROM Trajet t JOIN Reservation r ON r.trajet_id = t.id
            JOIN Embarquement e ON e.reservation_id = r.id AND e.valide = 1
            WHERE t.conducteur_id = ? AND t.statut = 'actif' AND r.statut = 'confirmee' GROUP BY t.id, t.depart, t.arrivee");
        $q->execute([$conducteurId]);
        $b = ['trajets' => 0, 'passagers' => 0, 'km' => 0, 'co2' => 0];
        foreach ($q->fetchAll() as $t) {
            $km = distanceTrajet($t['depart'], $t['arrivee']);
            $b['trajets']++;
            $b['passagers'] += (int) $t['passagers'];
            $b['km'] += $km * (int) $t['passagers'];
            $b['co2'] += co2Economise($km, (int) $t['passagers']);
        }
        $q = $db->prepare("SELECT AVG(a.note) AS note, COUNT(*) AS nb FROM AvisTrajet a JOIN Reservation r ON r.id = a.reservation_id JOIN Trajet t ON t.id = r.trajet_id WHERE t.conducteur_id = ?");
        $q->execute([$conducteurId]);
        $a = $q->fetch();
        $b['note'] = (float) $a['note'];
        $b['nb_avis'] = (int) $a['nb'];
        if ($b['nb_avis'] >= 3 && $b['note'] >= 4.5) { $b['niveau'] = 'Conducteur étoile'; }
        elseif ($b['passagers'] >= 10) { $b['niveau'] = 'Éco-conducteur'; }
        elseif ($b['passagers'] >= 3) { $b['niveau'] = 'Conducteur habitué'; }
        else { $b['niveau'] = 'Nouveau conducteur'; }
        return $b;
    }
}
