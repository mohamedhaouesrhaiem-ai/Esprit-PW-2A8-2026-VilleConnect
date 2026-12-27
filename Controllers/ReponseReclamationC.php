<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ReponseReclamation.php';

class ReponseReclamationC {

    function valider($reclamationId, $message) {
        $erreurs = [];
        if (empty($reclamationId)) {
            $erreurs[] = "Veuillez choisir une réclamation.";
        }
        $taille = mb_strlen(trim($message));
        if ($taille < 10 || $taille > 2000) {
            $erreurs[] = "Le message doit contenir entre 10 et 2000 caractères.";
        }
        return $erreurs;
    }

    function addReponse($reponse) {
        $sql = "INSERT INTO ReponseReclamation (reclamation_id, message) VALUES (:reclamation_id, :message)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'reclamation_id' => $reponse->getReclamationId(),
                'message' => $reponse->getMessage()
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function getReponses($reclamationId) {
        $sql = "SELECT * FROM ReponseReclamation WHERE reclamation_id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $reclamationId]);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return [];
        }
    }

    function getReponse($id) {
        $sql = "SELECT * FROM ReponseReclamation WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return false;
        }
    }

    function updateReponse($id, $reponse) {
        $sql = "UPDATE ReponseReclamation SET message = :message WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['message' => $reponse->getMessage(), 'id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function deleteReponse($id) {
        $sql = "DELETE FROM ReponseReclamation WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }
}
?>
