<?php
require_once __DIR__ . '/NotificationTrajetC.php';
require_once __DIR__ . '/../models/AlerteTrajet.php';

class AlerteTrajetC {
    const MAX = 5;
    function __construct() { installerMetierTrajets(); }

    function getByUtilisateur($id) {
        $q = config::getConnexion()->prepare("SELECT * FROM AlerteTrajet WHERE utilisateur_id = ? ORDER BY id DESC");
        $q->execute([$id]);
        return $q->fetchAll();
    }
    function ajouter($alerte) {
        if (!isset(POSITIONS[$alerte->getDepart()], POSITIONS[$alerte->getArrivee()])) { return [false, "Veuillez choisir le départ et l'arrivée dans la liste."]; }
        if ($alerte->getDepart() == $alerte->getArrivee()) { return [false, "Le départ et l'arrivée doivent être différents."]; }
        $liste = $this->getByUtilisateur($alerte->getUtilisateurId());
        foreach ($liste as $a) {
            if ($a['depart'] == $alerte->getDepart() && $a['arrivee'] == $alerte->getArrivee()) { return [false, "Vous avez déjà une alerte sur cet itinéraire."]; }
        }
        if (count($liste) >= self::MAX) { return [false, "Vous avez déjà 5 alertes : supprimez-en une."]; }
        $q = config::getConnexion()->prepare("INSERT INTO AlerteTrajet (utilisateur_id, depart, arrivee) VALUES (?, ?, ?)");
        $q->execute([$alerte->getUtilisateurId(), $alerte->getDepart(), $alerte->getArrivee()]);
        return [true, "Alerte créée : vous serez prévenu dès qu'un trajet est publié."];
    }
    function supprimer($id, $utilisateurId) {
        $q = config::getConnexion()->prepare("DELETE FROM AlerteTrajet WHERE id = ? AND utilisateur_id = ?");
        $q->execute([$id, $utilisateurId]);
        return $q->rowCount() > 0;
    }
    // Appelé quand un trajet est publié : prévient ceux qui l'attendaient (sauf le conducteur)
    function prevenir($trajetId, $trajet) {
        $q = config::getConnexion()->prepare("SELECT utilisateur_id FROM AlerteTrajet WHERE depart = ? AND arrivee = ? AND utilisateur_id <> ?");
        $q->execute([$trajet->getDepart(), $trajet->getArrivee(), $trajet->getConducteurId()]);
        $notif = new NotificationTrajetC();
        foreach ($q->fetchAll() as $a) {
            $notif->envoyer($a['utilisateur_id'], "Nouveau trajet " . $trajet->getDepart() . " → " . $trajet->getArrivee() . " le " . date('d/m/Y H:i', strtotime($trajet->getDateDepart())), 'reserver.php?id=' . (int) $trajetId);
        }
    }
}
