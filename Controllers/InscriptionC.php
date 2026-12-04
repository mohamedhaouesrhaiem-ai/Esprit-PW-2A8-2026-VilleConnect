<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Inscription.php';
require_once __DIR__ . '/EvenementC.php';

class InscriptionC {

    public function verifier($evenement_id, $nom, $email) {
        $erreurs = [];
        $ec = new EvenementC();
        $evenement = $ec->getEvenement($evenement_id);

        if (strlen($nom) < 3 || strlen($nom) > 100) {
            $erreurs[] = "Le nom doit contenir entre 3 et 100 caractères.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'adresse email est invalide.";
        }

        if (!$evenement) {
            $erreurs[] = "Cet événement n'existe pas.";
        } else {
            if (strtotime($evenement['date_evenement']) < time()) {
                $erreurs[] = "Les inscriptions sont fermées : cet événement est terminé.";
            } elseif ($evenement['nb_inscrits'] >= $evenement['capacite']) {
                $erreurs[] = "Désolé, cet événement est complet.";
            }
            if ($this->dejaInscrit($evenement_id, $email)) {
                $erreurs[] = "Cet email est déjà inscrit à cet événement.";
            }
        }
        return $erreurs;
    }

    public function dejaInscrit($evenement_id, $email) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM Inscription WHERE evenement_id = ? AND email_participant = ?");
        $query->execute([$evenement_id, $email]);
        return $query->fetchColumn() > 0;
    }

    public function addInscription($inscription) {
        $db = config::getConnexion();
        $query = $db->prepare("INSERT INTO Inscription (evenement_id, nom_participant, email_participant) VALUES (?, ?, ?)");
        $query->execute([$inscription->getIdEvenement(), $inscription->getNomParticipant(), $inscription->getEmailParticipant()]);
    }

    public function getInscriptionsByEvenement($evenement_id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM Inscription WHERE evenement_id = ? ORDER BY date_inscription");
        $query->execute([$evenement_id]);
        return $query->fetchAll();
    }

    public function getInscriptionsByEmail($email) {
        $db = config::getConnexion();
        $sql = "SELECT i.id, e.titre, e.date_evenement, e.prix
                FROM Inscription i
                JOIN Evenement e ON i.evenement_id = e.id
                WHERE i.email_participant = ?
                ORDER BY e.date_evenement";
        $query = $db->prepare($sql);
        $query->execute([$email]);
        return $query->fetchAll();
    }

    public function getToutesInscriptions() {
        $db = config::getConnexion();
        $sql = "SELECT e.titre, e.prix, i.nom_participant, i.email_participant, i.date_inscription
                FROM Inscription i
                JOIN Evenement e ON i.evenement_id = e.id
                ORDER BY e.date_evenement";
        $query = $db->query($sql);
        return $query->fetchAll();
    }

    public function deleteInscription($id) {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM Inscription WHERE id = ?");
        $query->execute([$id]);
    }

    public function annulerInscription($id, $email) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM Inscription WHERE id = ?");
        $query->execute([$id]);
        $inscription = $query->fetch();
        if (!$inscription || $inscription['email_participant'] != $email) {
            return false;
        }
        $ec = new EvenementC();
        $evenement = $ec->getEvenement($inscription['evenement_id']);
        if (strtotime($evenement['date_evenement']) < time()) {
            return false;
        }
        $this->deleteInscription($id);
        return true;
    }
}
?>
