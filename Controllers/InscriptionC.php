<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/EvenementC.php';
require_once __DIR__ . '/../Models/Inscription.php';

class InscriptionC {

    public function validate($in) {
        $errors = [];
        $event_id = filter_var($in['event_id'] ?? null, FILTER_VALIDATE_INT);
        $nom      = trim($in['nom'] ?? '');
        $email    = strtolower(trim($in['email'] ?? ''));

        // Règles simples sur les champs
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors[] = "Le nom doit contenir entre 2 et 100 caractères.";
        } elseif (!preg_match("/^[\p{L}\s'.-]+$/u", $nom)) {
            $errors[] = "Le nom ne doit contenir que des lettres, espaces, tirets ou apostrophes.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $errors[] = "L'adresse email est invalide.";
        }

        // Règles sur l'événement
        $ev = $event_id ? (new EvenementC())->getEvenement($event_id) : false;
        if (!$ev) {
            $errors[] = "Cet événement n'existe pas.";
        } elseif (strtotime($ev['date_evenement']) < time()) {
            $errors[] = "Les inscriptions sont fermées : cet événement est terminé.";
        } elseif ($ev['nb_inscrits'] >= $ev['capacite']) {
            $errors[] = "Désolé, cet événement est complet.";
        } elseif (!$errors && $this->dejaInscrit($event_id, $email)) {
            $errors[] = "Cet email est déjà inscrit à cet événement.";
        }

        return [$errors, ['event_id' => $event_id, 'nom' => $nom, 'email' => $email], $ev];
    }

    public function dejaInscrit($event_id, $email) {
        $q = config::getConnexion()->prepare("SELECT COUNT(*) FROM Inscription WHERE evenement_id = ? AND email_participant = ?");
        $q->execute([$event_id, $email]);
        return $q->fetchColumn() > 0;
    }

    // CREATE
    public function addInscription($inscription) {
        try {
            $sql = "INSERT INTO Inscription (evenement_id, nom_participant, email_participant) VALUES (:id, :nom, :email)";
            config::getConnexion()->prepare($sql)->execute([
                'id'    => $inscription->getIdEvenement(),
                'nom'   => $inscription->getNomParticipant(),
                'email' => $inscription->getEmailParticipant()
            ]);
            return true;
        } catch (Exception $e) { return false; }

    public function getInscriptionsByEvenement($event_id) {
        $q = config::getConnexion()->prepare("SELECT * FROM Inscription WHERE evenement_id = ? ORDER BY date_inscription");
        $q->execute([$event_id]);
        return $q->fetchAll();
    }

    // READ : les inscriptions d'une personne, avec l'événement et le lieu (jointure) (Front Office)
    public function getInscriptionsByEmail($email) {
        $sql = "SELECT i.id, i.date_inscription, e.id AS event_id, e.titre, e.date_evenement,
                       l.nom AS lieu_nom, l.ville AS lieu_ville
                FROM Inscription i
                JOIN Evenement e ON i.evenement_id = e.id
                JOIN Lieu l ON e.lieu_id = l.id
                WHERE i.email_participant = ?
                ORDER BY e.date_evenement";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([strtolower($email)]);
        return $q->fetchAll();
    }

    public function deleteInscription($id) {
        config::getConnexion()->prepare("DELETE FROM Inscription WHERE id = ?")->execute([$id]);
    }

        $sql = "DELETE i FROM Inscription i
                JOIN Evenement e ON i.evenement_id = e.id
                WHERE i.id = ? AND i.email_participant = ? AND e.date_evenement > NOW()";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([$id, strtolower($email)]);
        return $q->rowCount() > 0;
    }
}
?>
