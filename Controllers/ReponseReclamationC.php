<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/ReponseReclamation.php';

class ReponseReclamationC {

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
}
?>
