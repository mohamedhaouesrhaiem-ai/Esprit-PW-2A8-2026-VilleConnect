<?php
require_once __DIR__ . '/../includes/mobilite_metier.php';

// Messages du module Trajets, affichés dans la cloche et dans notifications_trajets.php
class NotificationTrajetC {
    function __construct() { installerMetierTrajets(); }

    // Une notification ne doit jamais bloquer l'action principale : une erreur est ignorée.
    function envoyer($utilisateurId, $message, $lien) {
        try {
            $q = config::getConnexion()->prepare("INSERT INTO NotificationTrajet (utilisateur_id, message, lien) VALUES (?, ?, ?)");
            $q->execute([$utilisateurId, mb_substr($message, 0, 255), $lien]);
        } catch (Exception $e) { error_log($e->getMessage()); }
    }
    function getListe($utilisateurId, $max = 50) {
        $q = config::getConnexion()->prepare("SELECT * FROM NotificationTrajet WHERE utilisateur_id = ? ORDER BY id DESC LIMIT " . (int) $max);
        $q->execute([$utilisateurId]);
        return $q->fetchAll();
    }
    function compterNonLues($utilisateurId) {
        $q = config::getConnexion()->prepare("SELECT COUNT(*) FROM NotificationTrajet WHERE utilisateur_id = ? AND lu = 0");
        $q->execute([$utilisateurId]);
        return (int) $q->fetchColumn();
    }
    // Renvoie le lien de la notification (seulement si elle appartient à l'utilisateur)
    function ouvrir($id, $utilisateurId) {
        $db = config::getConnexion();
        $db->prepare("UPDATE NotificationTrajet SET lu = 1 WHERE id = ? AND utilisateur_id = ?")->execute([$id, $utilisateurId]);
        $q = $db->prepare("SELECT lien FROM NotificationTrajet WHERE id = ? AND utilisateur_id = ?");
        $q->execute([$id, $utilisateurId]);
        return $q->fetchColumn();
    }
    function toutLire($utilisateurId) {
        config::getConnexion()->prepare("UPDATE NotificationTrajet SET lu = 1 WHERE utilisateur_id = ?")->execute([$utilisateurId]);
    }
}
