<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Trajet.php';

/**
 * Contrôleur de l'entité Trajet (CRUD + règles métier).
 * Toutes les requêtes utilisent PDO avec des requêtes préparées.
 *
 * Organisation du fichier :
 *   1. Constantes
 *   2. Lecture (READ)
 *   3. Contrôle de saisie (validate)
 *   4. Ajout (CREATE)
 *   5. Modification (UPDATE)
 *   6. Annulation et suppression (DELETE)
 *   7. Règles métier (conflit de conducteur)
 */
class TrajetC {

    // =====================================================================
    // 1. CONSTANTES
    // =====================================================================

    // Liste des lieux autorisés (départ et arrivée).
    const LIEUX = [
        'Centre Ville', 'Lac 1', 'Lac 2', 'Les Berges du Lac', 'Gare de Tunis',
        'Aéroport Tunis-Carthage', 'Bab Saadoun', 'Le Bardo', 'Manouba', 'El Menzah',
        'El Manar', 'Ennasr', 'Ariana', 'Ghazela', 'Charguia', 'Montplaisir', 'Belvédère',
        'Mutuelleville', 'Carthage', 'Sidi Bou Saïd', 'La Marsa', 'La Goulette', 'Radès',
        'Ben Arous', 'Mégrine', 'Ezzahra', 'Tunis', 'Sousse',
    ];

    // Requête de base (JOINTURE) : trajet + nom du conducteur + places encore libres.
    // places_restantes = places du trajet - places des réservations confirmées.
    const SELECT_BASE = "SELECT t.*, u.nom AS conducteur_nom,
        (t.places - COALESCE((SELECT SUM(r.nb_places) FROM Reservation r
                              WHERE r.trajet_id = t.id AND r.statut = 'confirmee'), 0)) AS places_restantes
        FROM Trajet t JOIN utilisateur u ON t.conducteur_id = u.id";


    // =====================================================================
    // 2. LECTURE (READ)
    // =====================================================================

    // Liste des utilisateurs (pour les listes déroulantes de conducteur).
    function getUtilisateurs() {
        return config::getConnexion()->query("SELECT id, nom FROM utilisateur ORDER BY nom")->fetchAll();
    }

    // Front Office : trajets actifs et à venir, avec filtres facultatifs.
    function rechercher($depart = '', $arrivee = '', $date = '') {
        $sql = self::SELECT_BASE . " WHERE t.statut = 'actif' AND t.date_depart >= NOW()";
        $params = [];

        if ($depart !== '')  { $sql .= " AND t.depart = ?";            $params[] = $depart; }
        if ($arrivee !== '') { $sql .= " AND t.arrivee = ?";           $params[] = $arrivee; }
        if ($date !== '')    { $sql .= " AND DATE(t.date_depart) = ?"; $params[] = $date; }

        $sql .= " ORDER BY t.date_depart ASC";
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }

    // Un seul trajet (par son id).
    function getTrajet($id) {
        $q = config::getConnexion()->prepare(self::SELECT_BASE . " WHERE t.id = ?");
        $q->execute([$id]);
        return $q->fetch();
    }

    // Les trajets d'un conducteur.
    function getByConducteur($conducteurId) {
        $q = config::getConnexion()->prepare(self::SELECT_BASE . " WHERE t.conducteur_id = ? ORDER BY t.date_depart DESC");
        $q->execute([$conducteurId]);
        return $q->fetchAll();
    }

    // Tous les trajets.
    function getAll() {
        return config::getConnexion()->query(self::SELECT_BASE . " ORDER BY t.date_depart DESC")->fetchAll();
    }

    // Back Office : recherche (départ, arrivée, conducteur) + filtre par statut.
    function rechercherAdmin($texte = '', $statut = '') {
        $sql = self::SELECT_BASE . " WHERE 1 = 1";
        $params = [];

        if ($texte !== '') {
            $sql .= " AND (t.depart LIKE ? OR t.arrivee LIKE ? OR u.nom LIKE ?)";
            $like = '%' . $texte . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($statut === 'actif' || $statut === 'annule') {
            $sql .= " AND t.statut = ?";
            $params[] = $statut;
        }

        $sql .= " ORDER BY t.date_depart DESC";
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }

    // Back Office : statistiques affichées en haut de la page.
    function getStats() {
        $db = config::getConnexion();

        // Nombre de trajets : total, actifs, annulés.
        $stats = $db->query("SELECT COUNT(*) AS total,
                                    COALESCE(SUM(statut = 'actif'), 0) AS actifs,
                                    COALESCE(SUM(statut = 'annule'), 0) AS annules
                             FROM Trajet")->fetch();

        // Nombre de places réservées (réservations confirmées).
        $stats['places_reservees'] = (int) $db->query(
            "SELECT COALESCE(SUM(nb_places), 0) FROM Reservation WHERE statut = 'confirmee'"
        )->fetchColumn();

        // Trajet le plus réservé.
        $stats['populaire'] = $db->query("SELECT t.depart, t.arrivee, SUM(r.nb_places) AS nb
                                          FROM Trajet t JOIN Reservation r ON r.trajet_id = t.id
                                          WHERE r.statut = 'confirmee'
                                          GROUP BY t.id, t.depart, t.arrivee
                                          ORDER BY nb DESC LIMIT 1")->fetch();
        return $stats;
    }


    // =====================================================================
    // 3. CONTRÔLE DE SAISIE (PHP, côté serveur)
    // =====================================================================

    // Commun à "ajouter" et "modifier".
    // $dateInchangee : en modification, la date d'origine (acceptée même si elle est passée).
    // $trajetId      : en modification, l'id du trajet (il ne doit pas être en conflit avec lui-même).
    // Retourne [liste des erreurs, données nettoyées].
    function validate($in, $dateInchangee = null, $trajetId = 0) {
        $errors = [];

        // 1) On récupère et on nettoie les valeurs.
        $conducteur = filter_var($in['conducteur_id'] ?? null, FILTER_VALIDATE_INT);
        $depart     = trim($in['depart'] ?? '');
        $arrivee    = trim($in['arrivee'] ?? '');
        $date       = trim($in['date_depart'] ?? '');
        $places     = filter_var($in['places'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]);
        // Même règle que le JavaScript : chiffres, avec 1 ou 2 décimales (virgule ou point).
        $prixTexte  = trim($in['prix'] ?? '');
        $prix       = preg_match('/^[0-9]+([.,][0-9]{1,2})?$/', $prixTexte) ? (float) str_replace(',', '.', $prixTexte) : false;

        // 2) Le conducteur doit exister.
        $ids = array_map('intval', array_column($this->getUtilisateurs(), 'id'));
        if (!in_array($conducteur, $ids, true)) {
            $errors[] = "Conducteur invalide.";
        }

        // 3) Départ et arrivée : dans la liste, et différents.
        if (!in_array($depart, self::LIEUX, true))  { $errors[] = "Veuillez choisir un lieu de départ dans la liste."; }
        if (!in_array($arrivee, self::LIEUX, true)) { $errors[] = "Veuillez choisir un lieu d'arrivée dans la liste."; }
        if ($depart !== '' && $depart === $arrivee) { $errors[] = "Le départ et l'arrivée doivent être différents."; }

        // 4) Date valide et dans le futur.
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $date);
        if (!$dt || $dt->format('Y-m-d\TH:i') !== $date) {
            $errors[] = "Date de départ invalide.";
        } elseif ($dt <= new DateTime() && $date !== $dateInchangee) {
            $errors[] = "La date de départ doit être dans le futur.";
        }

        // 5) Places (1 à 8) et prix (0 à 999,99).
        if ($places === false) { $errors[] = "Le nombre de places doit être compris entre 1 et 8."; }
        if ($prix === false || $prix < 0 || $prix > 999.99) { $errors[] = "Le prix doit être un nombre entre 0 et 999,99."; }

        // 6) Règle métier : un conducteur ne peut pas avoir deux trajets à moins de 2 h d'écart.
        //    On ne la vérifie que si le conducteur et la date sont valides.
        if ($conducteur && $dt && count($errors) == 0) {
            if ($this->conducteurOccupe($conducteur, $dt->format('Y-m-d H:i:s'), $trajetId)) {
                $errors[] = "Ce conducteur a déjà un trajet à moins de 2 heures de cet horaire.";
            }
        }

        // 7) On renvoie les erreurs et les données prêtes pour la base.
        return [$errors, [
            'conducteur_id' => $conducteur,
            'depart'        => $depart,
            'arrivee'       => $arrivee,
            'date_depart'   => $dt ? $dt->format('Y-m-d H:i:s') : '',
            'places'        => $places,
            'prix'          => $prix,
        ]];
    }


    // =====================================================================
    // 4. AJOUT (CREATE)
    // =====================================================================

    function addTrajet($t) {
        try {
            $sql = "INSERT INTO Trajet (conducteur_id, depart, arrivee, date_depart, places, prix)
                    VALUES (?, ?, ?, ?, ?, ?)";
            return config::getConnexion()->prepare($sql)->execute([
                $t->getConducteurId(), $t->getDepart(), $t->getArrivee(),
                $t->getDateDepart(), $t->getPlaces(), $t->getPrix()
            ]);
        } catch (Exception $e) {
            return false;
        }
    }


    // =====================================================================
    // 5. MODIFICATION (UPDATE)
    // =====================================================================

    // Front Office : seul le conducteur peut modifier, et seulement un trajet actif pas encore parti.
    function updateTrajet($id, $conducteurId, $t) {
        return $this->majTrajet($id, $t, $conducteurId);
    }

    // Back Office : l'administrateur peut aussi changer le conducteur.
    function updateTrajetAdmin($id, $t) {
        return $this->majTrajet($id, $t, null);
    }

    // Mise à jour commune, dans une transaction : on verrouille le trajet (FOR UPDATE),
    // puis on vérifie qu'on ne descend pas sous les places déjà réservées
    // (une réservation concurrente ne peut donc pas passer entre la vérification et l'UPDATE).
    // $conducteurId = null : appel du Back Office (le conducteur peut être changé).
    private function majTrajet($id, $t, $conducteurId = null) {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();

            $q = $db->prepare("SELECT * FROM Trajet WHERE id = ? FOR UPDATE");
            $q->execute([$id]);
            $actuel = $q->fetch();

            $refuse = !$actuel || $actuel['statut'] !== 'actif';
            if (!$refuse && $conducteurId !== null) {
                // Le conducteur ne modifie ni le trajet d'un autre, ni un trajet déjà parti.
                $refuse = (int) $actuel['conducteur_id'] !== (int) $conducteurId
                       || strtotime($actuel['date_depart']) <= time();
            }
            if (!$refuse) {
                $q = $db->prepare("SELECT COALESCE(SUM(nb_places), 0) FROM Reservation WHERE trajet_id = ? AND statut = 'confirmee'");
                $q->execute([$id]);
                $refuse = $t->getPlaces() < (int) $q->fetchColumn();
            }
            if ($refuse) {
                $db->rollBack();
                return false;
            }

            $nouveauConducteur = ($conducteurId === null) ? $t->getConducteurId() : $actuel['conducteur_id'];
            $db->prepare("UPDATE Trajet SET conducteur_id = ?, depart = ?, arrivee = ?, date_depart = ?, places = ?, prix = ?
                          WHERE id = ?")->execute([
                $nouveauConducteur, $t->getDepart(), $t->getArrivee(), $t->getDateDepart(),
                $t->getPlaces(), $t->getPrix(), $id
            ]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            return false;
        }
    }


    // =====================================================================
    // 6. ANNULATION ET SUPPRESSION (DELETE)
    // =====================================================================

    // Annule le trajet ET ses réservations confirmées (dans une transaction :
    // soit les deux changements sont faits, soit aucun).
    // $conducteurId = null : appel du Back Office (l'admin n'a pas besoin d'être le conducteur).
    function annulerTrajet($id, $conducteurId = null) {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();

            // 1) Passer le trajet à "annule".
            $sql = "UPDATE Trajet SET statut = 'annule' WHERE id = ? AND statut = 'actif'";
            $params = [$id];
            if ($conducteurId !== null) {
                // Le conducteur ne peut annuler que SON trajet, et seulement avant le départ.
                $sql .= " AND conducteur_id = ? AND date_depart > NOW()";
                $params[] = $conducteurId;
            }
            $q = $db->prepare($sql);
            $q->execute($params);

            // Aucun trajet modifié : introuvable, déjà annulé ou pas le bon conducteur.
            if ($q->rowCount() === 0) {
                $db->rollBack();
                return false;
            }

            // 2) Annuler ses réservations confirmées.
            $db->prepare("UPDATE Reservation SET statut = 'annulee' WHERE trajet_id = ? AND statut = 'confirmee'")
               ->execute([$id]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            return false;
        }
    }

    // Back Office : suppression définitive (les réservations partent aussi : ON DELETE CASCADE).
    function deleteTrajet($id) {
        try {
            $q = config::getConnexion()->prepare("DELETE FROM Trajet WHERE id = ?");
            $q->execute([$id]);
            return $q->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }


    // =====================================================================
    // 7. RÈGLES MÉTIER
    // =====================================================================

    // Vrai si le conducteur a déjà un trajet ACTIF à moins de 2 heures de cette date.
    // $trajetId : en modification, on ignore le trajet lui-même (id <> ?).
    // TIMESTAMPDIFF(MINUTE, ...) donne l'écart en minutes ; ABS() ignore le signe (avant ou après).
    function conducteurOccupe($conducteurId, $dateDepart, $trajetId = 0) {
        $sql = "SELECT COUNT(*) FROM Trajet
                WHERE conducteur_id = ? AND statut = 'actif' AND id <> ?
                AND ABS(TIMESTAMPDIFF(MINUTE, date_depart, ?)) < 120";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([$conducteurId, $trajetId, $dateDepart]);
        return (int) $q->fetchColumn() > 0;
    }
}
?>