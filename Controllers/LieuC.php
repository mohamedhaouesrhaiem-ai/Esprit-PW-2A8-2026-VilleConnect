<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Lieu.php';
.
class LieuC {

    public function getLieux() {
        try {
            $sql = "SELECT l.*, COUNT(e.id) AS nb_evenements
                    FROM Lieu l
                    LEFT JOIN Evenement e ON e.lieu_id = l.id
                    GROUP BY l.id
                    ORDER BY l.nom";
            return config::getConnexion()->query($sql)->fetchAll();
        } catch (Exception $e) { return []; }
    }

    public function getLieu($id) {
        $q = config::getConnexion()->prepare("SELECT * FROM Lieu WHERE id = ?");
        $q->execute([$id]);
        return $q->fetch();
    }

 
    public function validate($in, $id = 0) {
        $errors = [];
        $nom      = trim($in['nom'] ?? '');
        $adresse  = trim($in['adresse'] ?? '');
        $ville    = trim($in['ville'] ?? '');
        $capacite = filter_var($in['capacite'] ?? null, FILTER_VALIDATE_INT);

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 255)         
            { $errors[] = "Le nom du lieu doit contenir entre 2 et 255 caractères."; }
        if (mb_strlen($adresse) < 3 || mb_strlen($adresse) > 255) 
            { $errors[] = "L'adresse doit contenir entre 3 et 255 caractères."; }
        if (mb_strlen($ville) < 2 || mb_strlen($ville) > 100)     
            { $errors[] = "La ville doit contenir entre 2 et 100 caractères."; }
        if ($capacite === false || $capacite < 1 || $capacite > 100000)
             {$errors[] = "La capacité doit être un nombre entier entre 1 et 100000.";
        } elseif ($id > 0) {

            $q = config::getConnexion()->prepare("SELECT MAX(capacite) FROM Evenement WHERE lieu_id = ?");
            $q->execute([$id]);
            $max = (int) $q->fetchColumn();
            if ($capacite < $max) {
                $errors[] = "Impossible : un événement de ce lieu a une capacité de $max personnes.";
            }
        }
        return [$errors, ['nom' => $nom, 'adresse' => $adresse, 'ville' => $ville, 'capacite' => $capacite]];
    }

    public function addLieu($lieu) {
        $sql = "INSERT INTO Lieu (nom, adresse, ville, capacite) VALUES (?, ?, ?, ?)";
        config::getConnexion()->prepare($sql)->execute([
            $lieu->getNom(), $lieu->getAdresse(), $lieu->getVille(), $lieu->getCapacite()
        ]);
    }

    public function updateLieu($id, $lieu) {
        $sql = "UPDATE Lieu SET nom = ?, adresse = ?, ville = ?, capacite = ? WHERE id = ?";
        config::getConnexion()->prepare($sql)->execute([
            $lieu->getNom(), $lieu->getAdresse(), $lieu->getVille(), $lieu->getCapacite(), $id
        ]);
    }

    public function deleteLieu($id) {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT COUNT(*) FROM Evenement WHERE lieu_id = ?");
        $q->execute([$id]);
        $nb = (int) $q->fetchColumn();
        if ($nb > 0) {
            return "Ce lieu ne peut pas être supprimé : il est utilisé par $nb événement(s).";
        }
        $db->prepare("DELETE FROM Lieu WHERE id = ?")->execute([$id]);
        return '';
    }
}
?>
