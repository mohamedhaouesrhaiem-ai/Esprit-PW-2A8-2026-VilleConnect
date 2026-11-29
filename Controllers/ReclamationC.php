<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Reclamation.php';
require_once __DIR__ . '/ReponseReclamationC.php';

class ReclamationC {

    // Valeurs autorisées
    function getTypes() {
        return ['Commerce', 'Trajet', 'Événement', 'Signalement', 'Compte', 'Autre'];
    }

    function getStatuts() {
        return ['En attente', 'En cours', 'Traitée', 'Rejetée'];
    }

    /* ---------- Utilisateurs (table du module de Mohamed Jaafer) ---------- */

    function getUtilisateurs() {
        $sql = "SELECT * FROM utilisateur";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            $utilisateurs = $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return [];
        }
        // nom affiché : "Prénom Nom" si la table contient le prénom
        foreach ($utilisateurs as $key => $u) {
            if (isset($u['prenom'])) {
                $utilisateurs[$key]['nom_complet'] = $u['prenom'] . ' ' . $u['nom'];
            } else {
                $utilisateurs[$key]['nom_complet'] = $u['nom'];
            }
        }
        return $utilisateurs;
    }

    // Ajoute le nom de l'utilisateur à chaque réclamation
    function ajouterNoms($reclamations) {
        $utilisateurs = $this->getUtilisateurs();
        foreach ($reclamations as $key => $r) {
            $reclamations[$key]['utilisateur_nom'] = '';
            foreach ($utilisateurs as $u) {
                if ($u['id'] == $r['utilisateur_id']) {
                    $reclamations[$key]['utilisateur_nom'] = $u['nom_complet'];
                }
            }
        }
        return $reclamations;
    }

    /* ---------- Contrôle de saisie ---------- */

    function valider($utilisateurId, $type, $sujet, $description) {
        $erreurs = [];
        if (empty($utilisateurId)) {
            $erreurs[] = "Vous devez être connecté pour envoyer une réclamation.";
        }
        if (!in_array($type, $this->getTypes())) {
            $erreurs[] = "Veuillez choisir un type de réclamation.";
        }
        if (strlen(trim($sujet)) < 5) {
            $erreurs[] = "Le sujet doit contenir au moins 5 caractères.";
        }
        if (strlen(trim($description)) < 20) {
            $erreurs[] = "La description doit contenir au moins 20 caractères.";
        }
        return $erreurs;
    }

    /* ---------- CRUD ---------- */

    function addReclamation($reclamation) {
        $sql = "INSERT INTO Reclamation (utilisateur_id, type, sujet, description)
                VALUES (:utilisateur_id, :type, :sujet, :description)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'utilisateur_id' => $reclamation->getUtilisateurId(),
                'type' => $reclamation->getType(),
                'sujet' => $reclamation->getSujet(),
                'description' => $reclamation->getDescription()
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function getReclamations() {
        $sql = "SELECT * FROM Reclamation";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute();
            // les plus récentes en premier
            return $this->ajouterNoms(array_reverse($query->fetchAll()));
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return [];
        }
    }

    function getReclamationsUtilisateur($utilisateurId) {
        $sql = "SELECT * FROM Reclamation WHERE utilisateur_id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $utilisateurId]);
            return array_reverse($query->fetchAll());
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return [];
        }
    }

    function getReclamation($id) {
        $sql = "SELECT * FROM Reclamation WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            $r = $query->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
            return false;
        }
        if ($r) {
            $liste = $this->ajouterNoms([$r]);
            $r = $liste[0];
        }
        return $r;
    }

    function updateReclamation($id, $reclamation) {
        $sql = "UPDATE Reclamation SET type = :type, sujet = :sujet, description = :description WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'type' => $reclamation->getType(),
                'sujet' => $reclamation->getSujet(),
                'description' => $reclamation->getDescription(),
                'id' => $id
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function updateStatut($id, $statut) {
        if (!in_array($statut, $this->getStatuts())) {
            return;
        }
        $sql = "UPDATE Reclamation SET statut = :statut WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => $statut, 'id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    function deleteReclamation($id) {
        $sql = "DELETE FROM Reclamation WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    /* ---------- Filtre et statistiques (Back Office) ---------- */

    function filtrer($reclamations, $statut, $type) {
        $resultat = [];
        foreach ($reclamations as $r) {
            $ok = true;
            if (!empty($statut) && $r['statut'] != $statut) {
                $ok = false;
            }
            if (!empty($type) && $r['type'] != $type) {
                $ok = false;
            }
            if ($ok) {
                $resultat[] = $r;
            }
        }
        return $resultat;
    }

    // Nombre de réclamations par statut, ex: ['En attente' => 3, 'En cours' => 1, ...]
    function compterParStatut($reclamations) {
        $stats = [];
        foreach ($this->getStatuts() as $statut) {
            $stats[$statut] = 0;
        }
        foreach ($reclamations as $r) {
            if (isset($stats[$r['statut']])) {
                $stats[$r['statut']]++;
            }
        }
        return $stats;
    }
}
?>
