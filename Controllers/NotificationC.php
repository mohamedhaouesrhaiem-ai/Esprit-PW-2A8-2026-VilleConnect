<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Notification.php';

class NotificationC {

    function addNotification($notification) {
        $sql = "INSERT INTO Notification (destinataire, utilisateur_id, reclamation_id, message)
                VALUES (:destinataire, :utilisateur_id, :reclamation_id, :message)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'destinataire' => $notification->getDestinataire(),
                'utilisateur_id' => $notification->getUtilisateurId(),
                'reclamation_id' => $notification->getReclamationId(),
                'message' => $notification->getMessage()
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function getNotificationsAdmin() {
        $sql = "SELECT * FROM Notification WHERE destinataire = 'admin'";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            return array_reverse($query->fetchAll());
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return [];
        }
    }

    function getNotificationsUtilisateur($utilisateurId) {
        $sql = "SELECT * FROM Notification WHERE destinataire = 'utilisateur' AND utilisateur_id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $utilisateurId]);
            return array_reverse($query->fetchAll());
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return [];
        }
    }

    function compterNonLues($notifications) {
        $n = 0;
        foreach ($notifications as $notif) {
            if ($notif['lu'] == 0) {
                $n++;
            }
        }
        return $n;
    }

    function marquerLue($id) {
        $sql = "UPDATE Notification SET lu = 1 WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function marquerLuesAdmin() {
        $sql = "UPDATE Notification SET lu = 1 WHERE destinataire = 'admin'";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function marquerLuesUtilisateur($utilisateurId) {
        $sql = "UPDATE Notification SET lu = 1 WHERE destinataire = 'utilisateur' AND utilisateur_id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $utilisateurId]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

}
?>
