
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Trajet.php';
require_once __DIR__ . '/NotificationTrajetC.php';
require_once __DIR__ . '/AlerteTrajetC.php';
require_once __DIR__ . '/AttenteTrajetC.php';
class TrajetC {
    function __construct() { installerMetierTrajets(); }
    // Lieux autorisés (départ et arrivée)
    const LIEUX = ['Centre Ville','Lac 1','Lac 2','Les Berges du Lac','Gare de Tunis','Aéroport Tunis-Carthage','Bab Saadoun','Le Bardo','Manouba','El Menzah','El Manar','Ennasr','Ariana','Ghazela','Charguia','Montplaisir','Belvédère','Mutuelleville','Carthage','Sidi Bou Saïd','La Marsa','La Goulette','Radès','Ben Arous','Mégrine','Ezzahra','Tunis','Sousse'];
    // ===== 1. LECTURE (READ) =====
    // Requête de base (JOINTURE) : trajet + conducteur + places encore libres + note du conducteur.
    // places_restantes = places du trajet - places des réservations confirmées.
    function getBase() {
        return "SELECT t.*, CONCAT(u.prenom, ' ', u.nom) AS conducteur_nom, (t.places - COALESCE((SELECT SUM(r.nb_places) FROM Reservation r WHERE r.trajet_id = t.id AND r.statut = 'confirmee'), 0)) AS places_restantes,
            (SELECT AVG(a.note) FROM AvisTrajet a JOIN Reservation ra ON ra.id = a.reservation_id JOIN Trajet ta ON ta.id = ra.trajet_id WHERE ta.conducteur_id = t.conducteur_id) AS note_moyenne,
            (SELECT COUNT(*) FROM AvisTrajet a JOIN Reservation ra ON ra.id = a.reservation_id JOIN Trajet ta ON ta.id = ra.trajet_id WHERE ta.conducteur_id = t.conducteur_id) AS nb_avis
            FROM Trajet t JOIN utilisateur u ON t.conducteur_id = u.id";
    }
    // Conducteurs possibles : comptes actifs du Front Office (pas les administrateurs).
    // $conducteurActuel reste dans la liste quand on modifie un ancien trajet.
    function getUtilisateurs($conducteurActuel = 0) {
        $sql = "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom FROM utilisateur u JOIN role r ON r.id = u.role_id
                WHERE (u.statut = 'actif' AND r.nom <> 'Administrateur') OR u.id = ? ORDER BY u.prenom, u.nom";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([(int) $conducteurActuel]);
        return $q->fetchAll();
    }
    const TRIS = ['date' => 't.date_depart ASC', 'prix' => 't.prix ASC, t.date_depart ASC', 'note' => 'note_moyenne DESC, t.date_depart ASC', 'places' => 'places_restantes DESC, t.date_depart ASC'];
    function rechercher($depart = '', $arrivee = '', $date = '', $tri = 'date') {
        $sql = $this->getBase() . " WHERE t.statut = 'actif' AND t.date_depart >= NOW() AND u.statut = 'actif'";
        $params = [];
        if ($depart != '') { $sql .= " AND t.depart = ?"; $params[] = $depart; }
        if ($arrivee != '') { $sql .= " AND t.arrivee = ?"; $params[] = $arrivee; }
        if ($date != '') { $sql .= " AND DATE(t.date_depart) = ?"; $params[] = $date; }
        // Le tri vient de la liste TRIS, jamais directement de l'URL.
        $sql .= " ORDER BY " . (self::TRIS[$tri] ?? self::TRIS['date']);
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }
    function getTrajet($id) {
        $q = config::getConnexion()->prepare($this->getBase() . " WHERE t.id = ?");
        $q->execute([$id]);
        return $q->fetch();
    }
    function getByConducteur($id) {
        $q = config::getConnexion()->prepare($this->getBase() . " WHERE t.conducteur_id = ? ORDER BY t.date_depart DESC");
        $q->execute([$id]);
        return $q->fetchAll();
    }
    function getAll() {
        $q = config::getConnexion()->query($this->getBase() . " ORDER BY t.date_depart DESC");
        return $q->fetchAll();
    }
    function rechercherAdmin($texte = '', $statut = '') {
        $sql = $this->getBase() . " WHERE 1 = 1";
        $params = [];
        if ($texte != '') {
            $sql .= " AND (t.depart LIKE ? OR t.arrivee LIKE ? OR CONCAT(u.prenom, ' ', u.nom) LIKE ?)";
            $like = '%' . $texte . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($statut == 'actif' || $statut == 'annule') {
            $sql .= " AND t.statut = ?";
            $params[] = $statut;
        }
        $sql .= " ORDER BY t.date_depart DESC";
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }
    // Back Office : chiffres affichés en haut de la page.
    function getStats() {
        $db = config::getConnexion();
        $stats = $db->query("SELECT COUNT(*) AS total, COALESCE(SUM(statut = 'actif'), 0) AS actifs, COALESCE(SUM(statut = 'annule'), 0) AS annules FROM Trajet")->fetch();
        $stats['places_reservees'] = (int) $db->query("SELECT COALESCE(SUM(nb_places), 0) FROM Reservation WHERE statut = 'confirmee'")->fetchColumn();
        $stats['populaire'] = $db->query("SELECT t.depart, t.arrivee, SUM(r.nb_places) AS nb FROM Trajet t JOIN Reservation r ON r.trajet_id = t.id WHERE r.statut = 'confirmee' GROUP BY t.id, t.depart, t.arrivee ORDER BY nb DESC LIMIT 1")->fetch();
        return $stats;
    }
    // ===== 2. CONTRÔLE DE SAISIE (PHP, côté serveur) =====
    // Commun à « ajouter » et « modifier ». Retourne [liste des erreurs, données nettoyées].
    // $dateInchangee : en modification, la date d'origine reste acceptée même si elle est passée.
    // $trajetId : en modification, le trajet ne doit pas être en conflit avec lui-même.
    function validate($in, $dateInchangee = null, $trajetId = 0) {
        $errors = [];
        // Un champ envoyé sous forme de tableau est traité comme vide.
        foreach ($in as $cle => $valeur) {
            if (is_array($valeur)) { $in[$cle] = ''; }
        }
        $actuel = $trajetId > 0 ? $this->getTrajet($trajetId) : false;
        $conducteur = filter_var($in['conducteur_id'] ?? null, FILTER_VALIDATE_INT);
        $depart = trim($in['depart'] ?? '');
        $arrivee = trim($in['arrivee'] ?? '');
        $date = trim($in['date_depart'] ?? '');
        $places = filter_var($in['places'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]);
        $prixTexte = trim($in['prix'] ?? '');
        $prix = preg_match('/^[0-9]+([.,][0-9]{1,2})?$/', $prixTexte) ? (float) str_replace(',', '.', $prixTexte) : false;
        $ids = array_map('intval', array_column($this->getUtilisateurs($actuel ? $actuel['conducteur_id'] : 0), 'id'));
        if (!in_array($conducteur, $ids, true)) { $errors[] = "Conducteur invalide."; }
        if (!in_array($depart, self::LIEUX, true)) { $errors[] = "Veuillez choisir un lieu de départ dans la liste."; }
        if (!in_array($arrivee, self::LIEUX, true)) { $errors[] = "Veuillez choisir un lieu d'arrivée dans la liste."; }
        if ($depart != '' && $depart == $arrivee) { $errors[] = "Le départ et l'arrivée doivent être différents."; }
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $date);
        if (!$dt || $dt->format('Y-m-d\TH:i') != $date) {
            $errors[] = "Date de départ invalide.";
        } elseif ($dt <= new DateTime() && $date != $dateInchangee) {
            $errors[] = "La date de départ doit être dans le futur.";
        }
        if ($places === false) { $errors[] = "Le nombre de places doit être compris entre 1 et 8."; }
        if ($prix === false || $prix < 0 || $prix > 999.99) { $errors[] = "Le prix doit être un nombre entre 0 et 999,99."; }
        if ($conducteur && $dt && count($errors) == 0) {
            if ($this->conducteurOccupe($conducteur, $dt->format('Y-m-d H:i:s'), $trajetId)) {
                $errors[] = "Ce conducteur a déjà un trajet à moins de 2 heures de cet horaire.";
            }
        }
        return [$errors, ['conducteur_id' => $conducteur, 'depart' => $depart, 'arrivee' => $arrivee, 'date_depart' => $dt ? $dt->format('Y-m-d H:i:s') : '', 'places' => $places, 'prix' => $prix]];
    }
    // Règle : quand des passagers ont réservé, le conducteur ne change plus l'itinéraire, la date ni le prix.
    function changeAccord($actuel, $t) {
        return $actuel['depart'] != $t->getDepart()
            || $actuel['arrivee'] != $t->getArrivee()
            || strtotime($actuel['date_depart']) != strtotime($t->getDateDepart())
            || abs((float) $actuel['prix'] - (float) $t->getPrix()) > 0.001;
    }
    // ===== 3. AJOUT (CREATE) =====
    function addTrajet($t) {
        try {
            $sql = "INSERT INTO Trajet (conducteur_id, depart, arrivee, date_depart, places, prix) VALUES (?, ?, ?, ?, ?, ?)";
            $db = config::getConnexion();
            $db->prepare($sql)->execute([$t->getConducteurId(), $t->getDepart(), $t->getArrivee(), $t->getDateDepart(), $t->getPlaces(), $t->getPrix()]);
            (new AlerteTrajetC())->prevenir($db->lastInsertId(), $t);
            return true;
        } catch (Exception $e) { return false; }
    }
    // ===== 4. MODIFICATION (UPDATE) =====
    // Front Office : seul le conducteur modifie, et seulement un trajet actif pas encore parti.
    function updateTrajet($id, $conducteurId, $t) {
        return $this->majTrajet($id, $t, $conducteurId);
    }
    function updateTrajetAdmin($id, $t) {
        return $this->majTrajet($id, $t, null);
    }
    // Transaction : on verrouille le trajet (FOR UPDATE), puis on vérifie les places déjà réservées.
    // $conducteurId = null : appel du Back Office (le conducteur peut être changé).
    private function majTrajet($id, $t, $conducteurId = null) {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $q = $db->prepare("SELECT * FROM Trajet WHERE id = ? FOR UPDATE");
            $q->execute([$id]);
            $actuel = $q->fetch();
            $refuse = !$actuel || $actuel['statut'] != 'actif';
            if (!$refuse && $conducteurId !== null) {
                $refuse = (int) $actuel['conducteur_id'] != (int) $conducteurId || strtotime($actuel['date_depart']) <= time();
            }
            if (!$refuse) {
                $q = $db->prepare("SELECT COALESCE(SUM(nb_places), 0) FROM Reservation WHERE trajet_id = ? AND statut = 'confirmee'");
                $q->execute([$id]);
                $reservees = (int) $q->fetchColumn();
                $refuse = $t->getPlaces() < $reservees;
                if ($conducteurId !== null && $reservees > 0 && $this->changeAccord($actuel, $t)) {
                    $refuse = true;
                }
            }
            if ($refuse) {
                $db->rollBack();
                return false;
            }
            $nouveauConducteur = ($conducteurId === null) ? $t->getConducteurId() : $actuel['conducteur_id'];
            $sql = "UPDATE Trajet SET conducteur_id = ?, depart = ?, arrivee = ?, date_depart = ?, places = ?, prix = ? WHERE id = ?";
            $db->prepare($sql)->execute([$nouveauConducteur, $t->getDepart(), $t->getArrivee(), $t->getDateDepart(), $t->getPlaces(), $t->getPrix(), $id]);
            $db->commit();
            if ($this->changeAccord($actuel, $t) || $nouveauConducteur != $actuel['conducteur_id']) {
                $this->prevenirPassagers($id, "Trajet modifié, vérifiez les détails : " . $t->getDepart() . " → " . $t->getArrivee() . " le " . date('d/m/Y H:i', strtotime($t->getDateDepart())));
            }
            (new AttenteTrajetC())->promouvoir($id);
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            return false;
        }
    }
    // À appeler avant une annulation ou une suppression : après, il n'y a plus de réservation confirmée.
    private function prevenirPassagers($id, $message, $aussiAttente = false) {
        $db = config::getConnexion();
        $sql = "SELECT passager_id FROM Reservation WHERE trajet_id = ? AND statut = 'confirmee'";
        $params = [$id];
        if ($aussiAttente) { $sql .= " UNION SELECT passager_id FROM AttenteTrajet WHERE trajet_id = ?"; $params[] = $id; }
        $q = $db->prepare($sql);
        $q->execute($params);
        foreach ($q->fetchAll() as $p) { (new NotificationTrajetC())->envoyer($p['passager_id'], $message, 'mes_reservations.php'); }
    }
    // ===== 5. ANNULATION ET SUPPRESSION (DELETE) =====
    // Annule le trajet ET ses réservations : les deux changements sont faits, ou aucun.
    function annulerTrajet($id, $conducteurId = null) {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $sql = "UPDATE Trajet SET statut = 'annule' WHERE id = ? AND statut = 'actif'";
            $params = [$id];
            if ($conducteurId !== null) {
                $sql .= " AND conducteur_id = ? AND date_depart > NOW()";
                $params[] = $conducteurId;
            }
            $q = $db->prepare($sql);
            $q->execute($params);
            if ($q->rowCount() == 0) {
                $db->rollBack();
                return false;
            }
            $t = $this->getTrajet($id);
            $this->prevenirPassagers($id, "Trajet annulé : " . $t['depart'] . " → " . $t['arrivee'] . " du " . date('d/m/Y H:i', strtotime($t['date_depart'])), true);
            $db->prepare("DELETE FROM AttenteTrajet WHERE trajet_id = ?")->execute([$id]);
            $db->prepare("UPDATE Reservation SET statut = 'annulee' WHERE trajet_id = ? AND statut = 'confirmee'")->execute([$id]);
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
            $t = $this->getTrajet($id);
            if ($t && $t['statut'] == 'actif' && strtotime($t['date_depart']) > time()) {
                $this->prevenirPassagers($id, "Trajet supprimé par l'administration : " . $t['depart'] . " → " . $t['arrivee'], true);
            }
            $q = config::getConnexion()->prepare("DELETE FROM Trajet WHERE id = ?");
            $q->execute([$id]);
            return $q->rowCount() > 0;
        } catch (Exception $e) { return false; }
    }
    // ===== 6. RÈGLE MÉTIER =====
    // Vrai si le conducteur a déjà un trajet actif à moins de 2 heures de cette date.
    // TIMESTAMPDIFF donne l'écart en minutes ; ABS ignore le signe (avant ou après).
    function conducteurOccupe($conducteurId, $dateDepart, $trajetId = 0) {
        $sql = "SELECT COUNT(*) FROM Trajet WHERE conducteur_id = ? AND statut = 'actif' AND id <> ? AND ABS(TIMESTAMPDIFF(MINUTE, date_depart, ?)) < 120";
        $q = config::getConnexion()->prepare($sql);
        $q->execute([$conducteurId, $trajetId, $dateDepart]);
        return (int) $q->fetchColumn() > 0;
    }
}
?>
