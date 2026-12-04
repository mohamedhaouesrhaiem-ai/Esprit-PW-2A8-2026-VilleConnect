<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Evenement.php';
require_once __DIR__ . '/LieuC.php';

class EvenementC {

    private $sql = "SELECT e.*, l.nom AS lieu_nom, l.ville AS lieu_ville
                    FROM Evenement e
                    JOIN Lieu l ON e.lieu_id = l.id";

    public function getEvenements() {
        $db = config::getConnexion();
        $query = $db->query($this->sql . " ORDER BY e.date_evenement");
        return $this->ajouterInscrits($query->fetchAll());
    }

    public function rechercherEvenements($mot) {
        $db = config::getConnexion();
        $query = $db->prepare($this->sql . " WHERE e.titre LIKE ? ORDER BY e.date_evenement");
        $query->execute(['%' . $mot . '%']);
        return $this->ajouterInscrits($query->fetchAll());
    }

    public function getEvenementsByLieu($lieu_id) {
        $db = config::getConnexion();
        $query = $db->prepare($this->sql . " WHERE e.lieu_id = ? ORDER BY e.date_evenement");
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
        }
        return $evenement;
    }

    public function compterInscrits($evenement_id) {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM Inscription WHERE evenement_id = ?");
        $query->execute([$evenement_id]);
        return $query->fetchColumn();
    }

    private function ajouterInscrits($evenements) {
        foreach ($evenements as $i => $e) {
            $evenements[$i]['nb_inscrits'] = $this->compterInscrits($e['id']);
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
        $query = $db->prepare("INSERT INTO Evenement (titre, description, date_evenement, capacite, prix, lieu_id) VALUES (?, ?, ?, ?, ?, ?)");
        $query->execute([
            $evenement->getTitre(),
            $evenement->getDescription(),
            date('Y-m-d H:i:s', strtotime($evenement->getDateEvenement())),
            $evenement->getCapacite(),
            $evenement->getPrix(),
            $evenement->getLieuId()
        ]);
    }

    public function updateEvenement($id, $evenement) {
        $db = config::getConnexion();
        $query = $db->prepare("UPDATE Evenement SET titre = ?, description = ?, date_evenement = ?, capacite = ?, prix = ?, lieu_id = ? WHERE id = ?");
        $query->execute([
            $evenement->getTitre(),
            $evenement->getDescription(),
            date('Y-m-d H:i:s', strtotime($evenement->getDateEvenement())),
            $evenement->getCapacite(),
            $evenement->getPrix(),
            $evenement->getLieuId(),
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
