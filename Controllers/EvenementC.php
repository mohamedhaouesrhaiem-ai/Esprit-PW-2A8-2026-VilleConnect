<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Evenement.php';
require_once __DIR__ . '/LieuC.php';

class EvenementC {

    private $sql = "SELECT e.*, l.nom AS lieu_nom, l.ville AS lieu_ville
                    FROM Evenement e
                    JOIN Lieu l ON e.lieu_id = l.id";

    public function getEvenements($tri = 'date') {
        $db = config::getConnexion();
        $query = $db->query($this->sql . $this->getOrdre($tri));
        return $this->ajouterInscrits($query->fetchAll());
    }

    public function rechercherEvenements($mot, $tri = 'date') {
        $db = config::getConnexion();
        $query = $db->prepare($this->sql . " WHERE e.titre LIKE ?" . $this->getOrdre($tri));
        $query->execute(['%' . $mot . '%']);
        return $this->ajouterInscrits($query->fetchAll());
    }

    public function getEvenementsByLieu($lieu_id, $tri = 'date') {
        $db = config::getConnexion();
        $query = $db->prepare($this->sql . " WHERE e.lieu_id = ?" . $this->getOrdre($tri));
        $query->execute([$lieu_id]);
        return $this->ajouterInscrits($query->fetchAll());
    }

    public function getEvenement($id) {
        $db = config::getConnexion();
        $query = $db->prepare($this->sql . " WHERE e.id = ?");
        $query->execute([$id]);
        $evenement = $query->fetch();
        if ($evenement) {
            $evenement['nb_inscrits'] = $this->compterInscrits($id);
            $evenement['nb_attente'] = $this->compterAttente($id);
        }
        return $evenement;
    }

    private function getOrdre($tri) {
        if ($tri == 'prix') {
            return " ORDER BY e.prix";
        }
        if ($tri == 'prix_desc') {
            return " ORDER BY e.prix DESC";
        }
        if ($tri == 'titre') {
            return " ORDER BY e.titre";
        }
        return " ORDER BY e.date_evenement";
    }

    public function compterInscrits($evenement_id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM Inscription WHERE evenement_id = ? AND statut = 'confirme'");
        $query->execute([$evenement_id]);
        return $query->fetchColumn();
    }

    public function compterAttente($evenement_id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM Inscription WHERE evenement_id = ? AND statut = 'attente'");
        $query->execute([$evenement_id]);
        return $query->fetchColumn();
    }

    public function getTaux($e) {
        return round($e['nb_inscrits'] * 100 / $e['capacite']);
    }

    private function ajouterInscrits($evenements) {
        foreach ($evenements as $i => $e) {
            $evenements[$i]['nb_inscrits'] = $this->compterInscrits($e['id']);
            $evenements[$i]['nb_attente'] = $this->compterAttente($e['id']);
        }
        return $evenements;
    }

    public function getStatut($e) {
        if (strtotime($e['date_evenement']) < time()) {
            return 'Terminé';
        }
        if ($e['nb_inscrits'] >= $e['capacite']) {
            return 'Complet';
        }
        return 'À venir';
    }

    public function getBadge($statut) {
        if ($statut == 'À venir') {
            return 'success';
        }
        if ($statut == 'Complet') {
            return 'warning';
        }
        return 'secondary';
    }

    public function afficherPrix($prix) {
        if ($prix == 0) {
            return 'Gratuit';
        }
        return $prix . ' DT';
    }

    public function uploaderImage($fichier) {
        if (!isset($fichier['name']) || $fichier['error'] == UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ($fichier['error'] != UPLOAD_ERR_OK) {
            return false;
        }
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
            return false;
        }
        if ($fichier['size'] > 2 * 1024 * 1024) {
            return false;
        }
        $dossier = __DIR__ . '/../Views/assets/uploads/evenements/';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0777, true);
        }
        $nom = 'event_' . uniqid() . '.' . $extension;
        move_uploaded_file($fichier['tmp_name'], $dossier . $nom);
        return $nom;
    }

    public function getImage($evenement) {
        if (!empty($evenement['image'])) {
            return 'uploads/evenements/' . $evenement['image'];
        }
        $titre = strtolower($evenement['titre']);
        if (strpos($titre, 'patrimoine') !== false) {
            return 'img/evenements/patrimoine.svg';
        }
        if (strpos($titre, 'recyclage') !== false) {
            return 'img/evenements/recyclage.svg';
        }
        if (strpos($titre, 'photo') !== false) {
            return 'img/evenements/photo.svg';
        }
        if (strpos($titre, 'musique') !== false || strpos($titre, 'concert') !== false) {
            return 'img/evenements/concert.svg';
        }
        if (strpos($titre, 'march') !== false) {
            return 'img/evenements/marche.svg';
        }
        if (strpos($titre, 'sport') !== false || strpos($titre, 'course') !== false) {
            return 'img/evenements/sport.svg';
        }
        if (strpos($titre, 'atelier') !== false) {
            return 'img/evenements/atelier.svg';
        }
        return 'img/evenements/general.svg';
    }

    public function getStatistiques() {
        $db = config::getConnexion();
        $stats = [];

        $stats['nb_evenements'] = $db->query("SELECT COUNT(*) FROM Evenement")->fetchColumn();
        $stats['nb_a_venir'] = $db->query("SELECT COUNT(*) FROM Evenement WHERE date_evenement > NOW()")->fetchColumn();
        $stats['nb_confirmes'] = $db->query("SELECT COUNT(*) FROM Inscription WHERE statut = 'confirme'")->fetchColumn();
        $stats['nb_attente'] = $db->query("SELECT COUNT(*) FROM Inscription WHERE statut = 'attente'")->fetchColumn();

        $capacite = $db->query("SELECT SUM(capacite) FROM Evenement")->fetchColumn();
        if ($capacite > 0) {
            $stats['taux_moyen'] = round($stats['nb_confirmes'] * 100 / $capacite);
        } else {
            $stats['taux_moyen'] = 0;
        }

        $revenus = $db->query("SELECT SUM(e.prix) FROM Inscription i JOIN Evenement e ON i.evenement_id = e.id WHERE i.statut = 'confirme'")->fetchColumn();
        $stats['revenus'] = $revenus + 0;

        $stats['populaires'] = $db->query("SELECT e.titre, COUNT(i.id) AS total FROM Evenement e JOIN Inscription i ON i.evenement_id = e.id WHERE i.statut = 'confirme' GROUP BY e.id, e.titre ORDER BY total DESC LIMIT 3")->fetchAll();

        $stats['par_lieu'] = $db->query("SELECT l.nom, l.ville, COUNT(DISTINCT e.id) AS nb_evenements, COUNT(i.id) AS nb_inscrits FROM Lieu l LEFT JOIN Evenement e ON e.lieu_id = l.id LEFT JOIN Inscription i ON i.evenement_id = e.id AND i.statut = 'confirme' GROUP BY l.id, l.nom, l.ville ORDER BY nb_evenements DESC")->fetchAll();

        return $stats;
    }

    public function verifier($id, $titre, $description, $date, $lieu_id, $capacite, $prix) {
        $erreurs = [];
        $lc = new LieuC();
        $lieu = $lc->getLieu($lieu_id);
        $ancien = false;
        if ($id > 0) {
            $ancien = $this->getEvenement($id);
        }

        if (strlen($titre) < 3 || strlen($titre) > 100) {
            $erreurs[] = "Le titre doit contenir entre 3 et 100 caractères.";
        }
        if ($description != '' && strlen($description) < 10) {
            $erreurs[] = "La description doit contenir au moins 10 caractères.";
        }
        if (!is_numeric($prix) || $prix < 0) {
            $erreurs[] = "Le prix doit être un nombre positif (0 = gratuit).";
        } elseif ($prix > 1000) {
            $erreurs[] = "Le prix ne peut pas dépasser 1000 DT.";
        }
        if (!$lieu) {
            $erreurs[] = "Veuillez choisir un lieu.";
        }

        if (!is_numeric($capacite) || $capacite < 1) {
            $erreurs[] = "La capacité doit être un nombre supérieur à 0.";
        } else {
            if ($lieu && $capacite > $lieu['capacite']) {
                $erreurs[] = "La capacité dépasse celle du lieu (" . $lieu['capacite'] . " places).";
            }
            if ($ancien && $capacite < $ancien['nb_inscrits']) {
                $erreurs[] = "La capacité ne peut pas être inférieure au nombre d'inscrits (" . $ancien['nb_inscrits'] . ").";
            }
        }

        $timestamp = strtotime($date);
        if ($date == '' || $timestamp === false) {
            $erreurs[] = "La date de l'événement est invalide.";
        } else {
            $dateChangee = true;
            if ($ancien && strtotime($ancien['date_evenement']) == $timestamp) {
                $dateChangee = false;
            }
            if ($dateChangee && $timestamp <= time()) {
                $erreurs[] = "La date de l'événement doit être dans le futur.";
            }
            if ($lieu) {
                foreach ($this->getEvenementsByLieu($lieu_id) as $autre) {
                    $ecart = abs(strtotime($autre['date_evenement']) - $timestamp);
                    if ($autre['id'] != $id && $ecart < 3 * 3600) {
                        $erreurs[] = "Ce lieu est déjà occupé par « " . $autre['titre'] . " » à moins de 3 heures.";
                    }
                }
            }
        }
        return $erreurs;
    }

    public function addEvenement($evenement) {
        $db = config::getConnexion();
        $query = $db->prepare("INSERT INTO Evenement (titre, description, date_evenement, capacite, prix, lieu_id, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $query->execute([
            $evenement->getTitre(),
            $evenement->getDescription(),
            date('Y-m-d H:i:s', strtotime($evenement->getDateEvenement())),
            $evenement->getCapacite(),
            $evenement->getPrix(),
            $evenement->getLieuId(),
            $evenement->getImage()
        ]);
    }

    public function updateEvenement($id, $evenement) {
        $db = config::getConnexion();
        $query = $db->prepare("UPDATE Evenement SET titre = ?, description = ?, date_evenement = ?, capacite = ?, prix = ?, lieu_id = ?, image = ? WHERE id = ?");
        $query->execute([
            $evenement->getTitre(),
            $evenement->getDescription(),
            date('Y-m-d H:i:s', strtotime($evenement->getDateEvenement())),
            $evenement->getCapacite(),
            $evenement->getPrix(),
            $evenement->getLieuId(),
            $evenement->getImage(),
            $id
        ]);
    }

    public function deleteEvenement($id) {
        $db = config::getConnexion();
        $query = $db->prepare("DELETE FROM Evenement WHERE id = ?");
        $query->execute([$id]);
    }
}
?>
