<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Lieu.php';

class LieuC {

    public function getLieux() {
        $db = config::getConnexion();
        $query = $db->query("SELECT * FROM Lieu ORDER BY nom");
        return $query->fetchAll();
    }

    public function getLieu($id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT * FROM Lieu WHERE id = ?");
        $query->execute([$id]);
        return $query->fetch();
    }

    public function compterEvenements($lieu_id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM Evenement WHERE lieu_id = ?");
        $query->execute([$lieu_id]);
        return $query->fetchColumn();
    }

    public function verifier($nom, $adresse, $ville, $capacite, $latitude, $longitude) {
        $erreurs = [];
        if (strlen($nom) < 2 || strlen($nom) > 100) {
            $erreurs[] = "Le nom doit contenir entre 2 et 100 caractères.";
        }
        if (strlen($adresse) < 3 || strlen($adresse) > 200) {
            $erreurs[] = "L'adresse doit contenir entre 3 et 200 caractères.";
        }
        if (strlen($ville) < 2 || strlen($ville) > 100) {
            $erreurs[] = "La ville doit contenir entre 2 et 100 caractères.";
        }
        if (!is_numeric($capacite) || $capacite < 1) {
            $erreurs[] = "La capacité doit être un nombre supérieur à 0.";
        }
        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            $erreurs[] = "Cliquez sur la carte pour choisir la position du lieu.";
        } elseif ($latitude < 30.2 || $latitude > 37.6 || $longitude < 7.5 || $longitude > 11.7) {
            $erreurs[] = "Le lieu doit se trouver en Tunisie.";
        }
        return $erreurs;
    }

    public function addLieu($lieu) {
        $db = config::getConnexion();
        $query = $db->prepare("INSERT INTO Lieu (nom, adresse, ville, capacite, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
        $query->execute([$lieu->getNom(), $lieu->getAdresse(), $lieu->getVille(), $lieu->getCapacite(), $lieu->getLatitude(), $lieu->getLongitude()]);
    }

    public function updateLieu($id, $lieu) {
        $db = config::getConnexion();
        $query = $db->prepare("UPDATE Lieu SET nom = ?, adresse = ?, ville = ?, capacite = ?, latitude = ?, longitude = ? WHERE id = ?");
        $query->execute([$lieu->getNom(), $lieu->getAdresse(), $lieu->getVille(), $lieu->getCapacite(), $lieu->getLatitude(), $lieu->getLongitude(), $id]);
    }

    public function deleteLieu($id) {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM Lieu WHERE id = ?");
        $query->execute([$id]);
    }
}
?>
