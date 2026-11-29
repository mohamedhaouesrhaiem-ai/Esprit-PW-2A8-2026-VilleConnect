<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/LieuC.php';
require_once __DIR__ . '/../Models/Evenement.php';

class EvenementC extends Controller {

    const ECART_MINUTES = 180;

    public function getEvenements($recherche = '', $lieu_id = '', $periode = '') {
        try {
            $sql = "SELECT e.*, l.nom AS lieu_nom, l.ville AS lieu_ville, l.capacite AS lieu_capacite,
                           (SELECT COUNT(*) FROM Inscription i WHERE i.evenement_id = e.id) AS nb_inscrits
                    FROM Evenement e
                    JOIN Lieu l ON e.lieu_id = l.id
                    WHERE 1 = 1";
            $params = [];
            if ($recherche !== '') { $sql .= " AND e.titre LIKE ?"; $params[] = '%' . $recherche . '%'; }
            if ($lieu_id !== '')   { $sql .= " AND e.lieu_id = ?";  $params[] = $lieu_id; }
            if ($periode === 'avenir') { $sql .= " AND e.date_evenement >= NOW()"; }
            if ($periode === 'passe')  { $sql .= " AND e.date_evenement < NOW()"; }
            $sql .= " ORDER BY e.date_evenement";
            $q = config::getConnexion()->prepare($sql);
            $q->execute($params);
            return $q->fetchAll();
        } catch (Exception $e) { return []; }
    }

    public function getEvenement($id) {
        $sql = "SELECT e.*, l.nom AS lieu_nom, l.ville AS lieu_ville, l.capacite AS lieu_capacite,
                       (SELECT COUNT(*) FROM Inscription i WHERE i.evenement_id = e.id) AS nb_inscrits
                FROM Evenement e
                JOIN Lieu l ON e.lieu_id = l.id
                WHERE e.id = ?";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([$id]);
        return $q->fetch();
    }


    public function getStatut($e) {
        if (strtotime($e['date_evenement']) < time()) { return 'Terminé'; }
        if ($e['nb_inscrits'] >= $e['capacite'])      { return 'Complet'; }
        return 'À venir';
    }

    public function getBadge($statut) {
        if ($statut == 'À venir') { return 'success'; }
        if ($statut == 'Complet') { return 'warning'; }
        return 'secondary';
    }

    public function validate($in, $id = 0) {
        $errors = [];
        $titre       = trim($in['titre'] ?? '');
        $description = trim($in['description'] ?? '');
        $dateSaisie  = trim($in['date_evenement'] ?? '');
        $lieu_id     = filter_var($in['lieu_id'] ?? null, FILTER_VALIDATE_INT);
        $capacite    = filter_var($in['capacite'] ?? null, FILTER_VALIDATE_INT);

        $ancien = $id > 0 ? $this->getEvenement($id) : false;

        // ---- Règles métier simples ----
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 255) { $errors[] = "Le titre doit contenir entre 3 et 255 caractères."; }
        if ($description !== '' && mb_strlen($description) < 10) { $errors[] = "La description doit contenir au moins 10 caractères."; }
        if ($capacite === false || $capacite < 1) { $errors[] = "La capacité doit être un nombre entier supérieur ou égal à 1."; }

        // Date : format valide ET dans le futur (en modification : seulement si on la change)
        $date = DateTime::createFromFormat('Y-m-d\TH:i', $dateSaisie);
        if (!$date || $date->format('Y-m-d\TH:i') !== $dateSaisie) {
            $errors[] = "La date et l'heure de l'événement sont invalides.";
            $date = null;
        } else {
            $dateChangee = !$ancien || date('Y-m-d\TH:i', strtotime($ancien['date_evenement'])) !== $dateSaisie;
            if ($dateChangee && $date <= new DateTime()) {
                $errors[] = "La date de l'événement doit être dans le futur.";
            }
        }

        // Le lieu choisi doit exister (clé étrangère)
        $lieu = $lieu_id ? (new LieuC())->getLieu($lieu_id) : false;
        if (!$lieu) { $errors[] = "Veuillez choisir un lieu valide."; }

        // ---- Règles métier avancées ----
        if ($lieu && $capacite !== false && $capacite > $lieu['capacite']) {
            $errors[] = "La capacité de l'événement ($capacite) dépasse celle du lieu (" . $lieu['capacite'] . ").";
        }
        if ($ancien && $capacite !== false && $capacite < $ancien['nb_inscrits']) {
            $errors[] = "La capacité ne peut pas être inférieure au nombre d'inscrits déjà enregistrés (" . $ancien['nb_inscrits'] . ").";
        }
        if ($lieu && $date) {
            $conflit = $this->getConflit($lieu_id, $date->format('Y-m-d H:i:s'), $id);
            if ($conflit) {
                $errors[] = "Ce lieu est déjà occupé par « " . $conflit . " » à moins de " . (self::ECART_MINUTES / 60) . " heures de cet horaire.";
            }
        }

        return [$errors, [
            'titre' => $titre, 'description' => $description, 'date_evenement' => $dateSaisie,
            'lieu_id' => $lieu_id, 'capacite' => $capacite,
        ]];
    }

    // Règle avancée : un lieu ne peut pas accueillir deux événements trop rapprochés.
    // Retourne le titre de l'événement en conflit, ou false.
    public function getConflit($lieu_id, $dateSql, $exceptId = 0) {
        $sql = "SELECT titre FROM Evenement
                WHERE lieu_id = ? AND id <> ?
                AND ABS(TIMESTAMPDIFF(MINUTE, date_evenement, ?)) < ?
                LIMIT 1";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([$lieu_id, $exceptId, $dateSql, self::ECART_MINUTES]);
        return $q->fetchColumn();
    }

    // CREATE
    public function addEvenement($ev) {
        $sql = "INSERT INTO Evenement (titre, description, date_evenement, lieu_id, capacite) VALUES (?, ?, ?, ?, ?)";
        config::getConnexion()->prepare($sql)->execute([
            $ev->getTitre(), $ev->getDescription(), date('Y-m-d H:i:s', strtotime($ev->getDateEvenement())),
            $ev->getLieuId(), $ev->getCapacite()
        ]);
    }

    // UPDATE
    public function updateEvenement($id, $ev) {
        $sql = "UPDATE Evenement SET titre = ?, description = ?, date_evenement = ?, lieu_id = ?, capacite = ? WHERE id = ?";
        config::getConnexion()->prepare($sql)->execute([
            $ev->getTitre(), $ev->getDescription(), date('Y-m-d H:i:s', strtotime($ev->getDateEvenement())),
            $ev->getLieuId(), $ev->getCapacite(), $id
        ]);
    }

    // DELETE (les inscriptions de l'événement sont supprimées automatiquement : ON DELETE CASCADE)
    public function deleteEvenement($id) {
        config::getConnexion()->prepare("DELETE FROM Evenement WHERE id = ?")->execute([$id]);
    }

    // Statistiques du tableau de bord (Back Office)
    public function getStats() {
        $db = config::getConnexion();
        $sql = "SELECT (SELECT COUNT(*) FROM Evenement) AS total_evenements,
                       (SELECT COUNT(*) FROM Evenement WHERE date_evenement >= NOW()) AS a_venir,
                       (SELECT COUNT(*) FROM Lieu) AS total_lieux,
                       (SELECT COUNT(*) FROM Inscription) AS total_inscriptions";
        $stats = $db->query($sql)->fetch();
        // événement le plus populaire
        $sql = "SELECT e.titre, COUNT(i.id) AS nb
                FROM Evenement e JOIN Inscription i ON i.evenement_id = e.id
                GROUP BY e.id, e.titre ORDER BY nb DESC LIMIT 1";
        $stats['populaire'] = $db->query($sql)->fetch();
        return $stats;
    }
}
?>
