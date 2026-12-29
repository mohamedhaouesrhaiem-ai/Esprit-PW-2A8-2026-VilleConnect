<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Inscription.php';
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
            }
            if ($this->dejaInscrit($evenement_id, $email)) {
                $erreurs[] = "Cet email est déjà inscrit à cet événement.";
            } else {
                $erreurs = array_merge($erreurs, $this->verifierConflit($evenement, $email));
            }
        }
        return $erreurs;
    }

    public function verifierConflit($evenement, $email) {
        $erreurs = [];
        $debut = strtotime($evenement['date_evenement']);
        foreach ($this->getInscriptionsByEmail($email) as $autre) {
            $ecart = abs(strtotime($autre['date_evenement']) - $debut);
            if ($ecart < 3 * 3600) {
                $erreurs[] = "Vous êtes déjà inscrit à « " . $autre['titre'] . " » à la même période.";
            }
        }
        return $erreurs;
    }

    public function choisirStatut($evenement) {
        if ($evenement['nb_inscrits'] >= $evenement['capacite']) {
            return 'attente';
        }
        return 'confirme';
    }

    public function dejaInscrit($evenement_id, $email) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM Inscription WHERE evenement_id = ? AND email_participant = ?");
        $query->execute([$evenement_id, $email]);
        return $query->fetchColumn() > 0;
    }

    public function addInscription($inscription) {
        $db = config::getConnexion();
        $query = $db->prepare("INSERT INTO Inscription (evenement_id, nom_participant, email_participant, statut) VALUES (?, ?, ?, ?)");
        $query->execute([
            $inscription->getIdEvenement(),
            $inscription->getNomParticipant(),
            $inscription->getEmailParticipant(),
            $inscription->getStatut()
        ]);
    }

    public function getInscription($id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM Inscription WHERE id = ?");
        $query->execute([$id]);
        return $query->fetch();
    }

    public function getInscriptionsByEvenement($evenement_id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM Inscription WHERE evenement_id = ? ORDER BY id");
        $query->execute([$evenement_id]);
        return $query->fetchAll();
    }

    public function getInscriptionsByEmail($email) {
        $db = config::getConnexion();
        $sql = "SELECT i.id, i.statut, i.evenement_id, e.titre, e.date_evenement, e.prix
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
        $sql = "SELECT e.titre, e.prix, i.nom_participant, i.email_participant, i.statut, i.date_inscription
                FROM Inscription i
                JOIN Evenement e ON i.evenement_id = e.id
                ORDER BY e.date_evenement";
        $query = $db->query($sql);
        return $query->fetchAll();
    }

    public function getPositionAttente($inscription) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM Inscription WHERE evenement_id = ? AND statut = 'attente' AND id <= ?");
        $query->execute([$inscription['evenement_id'], $inscription['id']]);
        return $query->fetchColumn();
    }

    public function verifierNom($nom) {
        $erreurs = [];
        if (strlen($nom) < 3 || strlen($nom) > 100) {
            $erreurs[] = "Le nom doit contenir entre 3 et 100 caractères.";
        }
        return $erreurs;
    }

    public function updateInscription($id, $nom) {
        $db = config::getConnexion();
        $query = $db->prepare("UPDATE Inscription SET nom_participant = ? WHERE id = ?");
        $query->execute([$nom, $id]);
    }

    public function deleteInscription($id) {
        $db = config::getConnexion();
        $inscription = $this->getInscription($id);
        $query = $db->prepare("DELETE FROM Inscription WHERE id = ?");
        $query->execute([$id]);
        if ($inscription) {
            $this->promouvoirAttente($inscription['evenement_id']);
        }
    }

    public function promouvoirAttente($evenement_id) {
        $ec = new EvenementC();
        $evenement = $ec->getEvenement($evenement_id);
        $places = $evenement['capacite'] - $evenement['nb_inscrits'];
        if ($places <= 0) {
            return;
        }
        $db = config::getConnexion();
        $query = $db->prepare("SELECT id FROM Inscription WHERE evenement_id = ? AND statut = 'attente' ORDER BY id LIMIT " . (int) $places);
        $query->execute([$evenement_id]);
        foreach ($query->fetchAll() as $attente) {
            $update = $db->prepare("UPDATE Inscription SET statut = 'confirme' WHERE id = ?");
            $update->execute([$attente['id']]);
        }
    }

    public function annulerInscription($id, $email) {
        $inscription = $this->getInscription($id);
        if (!$inscription || $inscription['email_participant'] != $email) {
            return "Inscription introuvable.";
        }
        $ec = new EvenementC();
        $evenement = $ec->getEvenement($inscription['evenement_id']);
        $debut = strtotime($evenement['date_evenement']);
        if ($debut < time()) {
            return "Annulation impossible : l'événement a déjà eu lieu.";
        }
        if ($debut - time() < 24 * 3600 && $inscription['statut'] == 'confirme') {
            return "Annulation impossible moins de 24 heures avant l'événement.";
        }
        $this->deleteInscription($id);
        return '';
    }
}
?>
