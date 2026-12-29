<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Reclamation.php';
require_once __DIR__ . '/ReponseReclamationC.php';

define('DOSSIER_PDF', '../../uploads/reclamations/');
define('TAILLE_MAX_PDF', 2 * 1024 * 1024);

class ReclamationC {

    function getTypes() {
        return ['Commerce', 'Trajet', 'Événement', 'Signalement', 'Compte', 'Autre'];
    }

    function getStatuts() {
        return ['En attente', 'En cours', 'Traitée', 'Rejetée'];
    }

    function couleurStatut($statut) {
        switch ($statut) {
            case 'En attente':
                return 'bg-secondary';
            case 'En cours':
                return 'bg-warning text-dark';
            case 'Traitée':
                return 'bg-success';
            default:
                return 'bg-danger';
        }
    }

    function ajouterCouleurs($reclamations) {
        foreach ($reclamations as $key => $r) {
            $reclamations[$key]['couleur'] = $this->couleurStatut($r['statut']);
        }
        return $reclamations;
    }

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
        foreach ($utilisateurs as $key => $u) {
            if (isset($u['prenom'])) {
                $utilisateurs[$key]['nom_complet'] = $u['prenom'] . ' ' . $u['nom'];
            } else {
                $utilisateurs[$key]['nom_complet'] = $u['nom'];
            }
        }
        return $utilisateurs;
    }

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

    function valider($utilisateurId, $type, $sujet, $description) {
        $erreurs = [];
        if (empty($utilisateurId)) {
            $erreurs[] = "Vous devez être connecté pour envoyer une réclamation.";
        }
        if (!in_array($type, $this->getTypes())) {
            $erreurs[] = "Veuillez choisir un type de réclamation.";
        }
        $taille = mb_strlen(trim($sujet));
        if ($taille < 5 || $taille > 150) {
            $erreurs[] = "Le sujet doit contenir entre 5 et 150 caractères.";
        }
        $taille = mb_strlen(trim($description));
        if ($taille < 20 || $taille > 2000) {
            $erreurs[] = "La description doit contenir entre 20 et 2000 caractères.";
        }
        return $erreurs;
    }

    function enregistrerPdf($fichier) {
        $resultat = ['nom' => '', 'erreur' => ''];
        if ($fichier['error'] == 4) {
            return $resultat;
        }
        if ($fichier['error'] != 0) {
            $resultat['erreur'] = "Le fichier n'a pas pu être envoyé.";
            return $resultat;
        }
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        if ($extension != 'pdf') {
            $resultat['erreur'] = "La pièce jointe doit être un fichier PDF.";
            return $resultat;
        }
        // Le nom peut mentir : on regarde aussi le début du fichier.
        if (file_get_contents($fichier['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            $resultat['erreur'] = "La pièce jointe doit être un fichier PDF.";
            return $resultat;
        }
        if ($fichier['size'] > TAILLE_MAX_PDF) {
            $resultat['erreur'] = "Le PDF ne doit pas dépasser 2 Mo.";
            return $resultat;
        }
        if (!is_dir(DOSSIER_PDF)) {
            mkdir(DOSSIER_PDF, 0755, true);
        }
        $nom = 'reclamation_' . time() . '_' . rand(1000, 9999) . '.pdf';
        if (move_uploaded_file($fichier['tmp_name'], DOSSIER_PDF . $nom)) {
            $resultat['nom'] = $nom;
        } else {
            $resultat['erreur'] = "Le fichier n'a pas pu être enregistré.";
        }
        return $resultat;
    }

    function supprimerPdf($nom) {
        if (!empty($nom) && file_exists(DOSSIER_PDF . $nom)) {
            unlink(DOSSIER_PDF . $nom);
        }
    }

    function addReclamation($reclamation) {
        $sql = "INSERT INTO Reclamation (utilisateur_id, type, sujet, description, fichier)
                VALUES (:utilisateur_id, :type, :sujet, :description, :fichier)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'utilisateur_id' => $reclamation->getUtilisateurId(),
                'type' => $reclamation->getType(),
                'sujet' => $reclamation->getSujet(),
                'description' => $reclamation->getDescription(),
                'fichier' => $reclamation->getFichier()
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
            return $this->ajouterCouleurs($this->ajouterNoms(array_reverse($query->fetchAll())));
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
            return $this->ajouterCouleurs(array_reverse($query->fetchAll()));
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
            $liste = $this->ajouterCouleurs($this->ajouterNoms([$r]));
            $r = $liste[0];
        }
        return $r;
    }

    function updateReclamation($id, $reclamation) {
        $sql = "UPDATE Reclamation SET type = :type, sujet = :sujet, description = :description, fichier = :fichier WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'type' => $reclamation->getType(),
                'sujet' => $reclamation->getSujet(),
                'description' => $reclamation->getDescription(),
                'fichier' => $reclamation->getFichier(),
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
        $r = $this->getReclamation($id);
        if ($r) {
            $this->supprimerPdf($r['fichier']);
        }
        $sql = "DELETE FROM Reclamation WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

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
