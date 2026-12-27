<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Utilisateur.php';

// Gestion des comptes par l'administrateur (Back Office) : CRUD, rôles et règles métier.
class UtilisateurC {
    const ADMINISTRATEUR = 'Administrateur';
    const TRIS = ['date' => 'u.date_creation DESC, u.id DESC', 'nom' => 'u.nom, u.prenom', 'role' => 'r.id, u.nom'];

    // Liste avec recherche (nom, prénom, email), filtres par rôle et statut, et tri.
    function getUtilisateurs($recherche = '', $roleId = 0, $statut = '', $tri = 'date') {
        $sql = "SELECT u.*, r.nom AS role FROM utilisateur u JOIN role r ON r.id = u.role_id WHERE 1 = 1";
        $params = [];
        if ($recherche !== '') {
            $sql .= " AND (CONCAT(u.prenom, ' ', u.nom) LIKE ? OR u.email LIKE ?)";
            $params[] = "%$recherche%";
            $params[] = "%$recherche%";
        }
        if ($roleId) { $sql .= " AND u.role_id = ?"; $params[] = $roleId; }
        if (in_array($statut, ['actif', 'bloque'], true)) { $sql .= " AND u.statut = ?"; $params[] = $statut; }
        $sql .= " ORDER BY " . (self::TRIS[$tri] ?? self::TRIS['date']);
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }

    function getUtilisateur($id) {
        $q = config::getConnexion()->prepare("SELECT u.*, r.nom AS role, p.telephone, p.adresse, p.bio, p.photo
            FROM utilisateur u JOIN role r ON r.id = u.role_id LEFT JOIN profil p ON p.user_id = u.id WHERE u.id = ?");
        $q->execute([$id]);
        return $q->fetch();
    }

    function getRoles() {
        return config::getConnexion()->query("SELECT * FROM role ORDER BY id")->fetchAll();
    }

    // Chiffres du haut de la page : total, par rôle, bloqués.
    function getStatistiques() {
        $db = config::getConnexion();
        $stats = ['Total' => (int) $db->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn()];
        foreach ($db->query("SELECT r.nom, COUNT(u.id) AS nb FROM role r LEFT JOIN utilisateur u ON u.role_id = r.id GROUP BY r.id, r.nom ORDER BY r.id") as $l) {
            $stats[$l['nom']] = (int) $l['nb'];
        }
        $stats['Bloqués'] = (int) $db->query("SELECT COUNT(*) FROM utilisateur WHERE statut = 'bloque'")->fetchColumn();
        return $stats;
    }

    // Ce que l'utilisateur a fait sur le site (page de détails).
    function getActivite($id, $email) {
        $requetes = [
            'Signalements' => ["SELECT COUNT(*) FROM Signalement WHERE utilisateur_id = ?", $id],
            'Réclamations' => ["SELECT COUNT(*) FROM Reclamation WHERE utilisateur_id = ?", $id],
            'Trajets proposés' => ["SELECT COUNT(*) FROM Trajet WHERE conducteur_id = ?", $id],
            'Trajets réservés' => ["SELECT COUNT(*) FROM Reservation WHERE passager_id = ?", $id],
            'Inscriptions' => ["SELECT COUNT(*) FROM Inscription WHERE email_participant = ?", $email],
            'Réservations' => ["SELECT COUNT(*) FROM bookings WHERE user_id = ?", $id],
        ];
        $activite = [];
        foreach ($requetes as $nom => $r) {
            $q = config::getConnexion()->prepare($r[0]);
            $q->execute([$r[1]]);
            $activite[$nom] = (int) $q->fetchColumn();
        }
        return $activite;
    }

    // Contrôle de saisie commun à « ajouter » et « modifier ». Retourne [erreurs par champ, données nettoyées].
    function valider($in, $id = 0) {
        $erreurs = [];
        $d = [
            'prenom' => trim($in['prenom'] ?? ''),
            'nom' => trim($in['nom'] ?? ''),
            'email' => trim($in['email'] ?? ''),
            'telephone' => trim($in['telephone'] ?? ''),
            'role_id' => (int) ($in['role_id'] ?? 0),
            'statut' => $in['statut'] ?? 'actif',
            'mot_de_passe' => (string) ($in['mot_de_passe'] ?? ''),
        ];
        if (!Utilisateur::nomValide($d['prenom'])) { $erreurs['prenom'] = 'Le prénom doit contenir entre 2 et 50 lettres.'; }
        if (!Utilisateur::nomValide($d['nom'])) { $erreurs['nom'] = 'Le nom doit contenir entre 2 et 50 lettres.'; }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 100) {
            $erreurs['email'] = "L'adresse email n'est pas valide.";
        } elseif (Utilisateur::emailExists($d['email'], $id)) {
            $erreurs['email'] = 'Cet email est déjà utilisé.';
        }
        if ($d['telephone'] !== '' && !preg_match('/^[0-9 +]{8,20}$/', $d['telephone'])) { $erreurs['telephone'] = "Le numéro de téléphone n'est pas valide."; }
        if (!in_array($d['role_id'], array_map('intval', array_column($this->getRoles(), 'id')), true)) { $erreurs['role_id'] = 'Veuillez choisir un rôle.'; }
        if (!in_array($d['statut'], ['actif', 'bloque'], true)) { $erreurs['statut'] = 'Statut invalide.'; }
        // En modification, un mot de passe vide veut dire « ne pas changer ».
        if (($id === 0 || $d['mot_de_passe'] !== '') && !Utilisateur::motDePasseValide($d['mot_de_passe'])) {
            $erreurs['mot_de_passe'] = Utilisateur::REGLE_MOT_DE_PASSE;
        }
        return [$erreurs, $d];
    }

    function ajouter($d) {
        $db = config::getConnexion();
        $db->beginTransaction();
        $db->prepare("INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id, statut) VALUES (?, ?, ?, ?, ?, ?)")
           ->execute([$d['nom'], $d['prenom'], $d['email'], password_hash($d['mot_de_passe'], PASSWORD_DEFAULT), $d['role_id'], $d['statut']]);
        $id = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO profil (user_id, telephone) VALUES (?, ?)")->execute([$id, $d['telephone'] ?: null]);
        $db->commit();
        return $id;
    }

    function modifier($id, $d) {
        $ancien = $this->getUtilisateur($id);
        $db = config::getConnexion();
        $db->beginTransaction();
        $db->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, email = ?, role_id = ?, statut = ? WHERE id = ?")
           ->execute([$d['nom'], $d['prenom'], $d['email'], $d['role_id'], $d['statut'], $id]);
        $db->prepare("INSERT INTO profil (user_id, telephone) VALUES (?, ?) ON DUPLICATE KEY UPDATE telephone = VALUES(telephone)")
           ->execute([$id, $d['telephone'] ?: null]);
        // Les inscriptions aux événements suivent l'email : on les garde si l'email change.
        if ($ancien['email'] !== $d['email']) {
            $db->prepare("UPDATE IGNORE Inscription SET email_participant = ? WHERE email_participant = ?")->execute([$d['email'], $ancien['email']]);
        }
        if ($d['mot_de_passe'] !== '') { $this->changerMotDePasse($id, $d['mot_de_passe']); }
        $db->commit();
    }

    /* ---------- Règles métier : chaque fonction renvoie '' si c'est permis, sinon la raison du refus ---------- */

    private function nbAdminsActifs() {
        return (int) config::getConnexion()->query("SELECT COUNT(*) FROM utilisateur u JOIN role r ON r.id = u.role_id WHERE r.nom = 'Administrateur' AND u.statut = 'actif'")->fetchColumn();
    }

    // Vrai si cet utilisateur est le seul administrateur encore actif.
    private function estDernierAdmin($u) {
        return $u['role'] === self::ADMINISTRATEUR && $u['statut'] === 'actif' && $this->nbAdminsActifs() <= 1;
    }

    // Modifier le rôle ou le statut d'un compte.
    function refusModification($u, $moi, $roleId, $statut) {
        $change = (int) $u['role_id'] !== (int) $roleId || $u['statut'] !== $statut;
        if ($change && (int) $u['id'] === (int) $moi) { return 'Vous ne pouvez pas changer votre propre rôle ni votre propre statut.'; }
        if ($change && $this->estDernierAdmin($u)) { return 'Impossible : il doit rester au moins un administrateur actif.'; }
        return '';
    }

    function refusSuppression($u, $moi) {
        if ((int) $u['id'] === (int) $moi) { return 'Vous ne pouvez pas supprimer votre propre compte.'; }
        if ($this->estDernierAdmin($u)) { return 'Impossible : il doit rester au moins un administrateur actif.'; }
        $q = config::getConnexion()->prepare("SELECT COUNT(DISTINCT t.id) FROM Trajet t JOIN Reservation re ON re.trajet_id = t.id AND re.statut = 'confirmee'
            WHERE t.conducteur_id = ? AND t.statut = 'actif' AND t.date_depart > NOW()");
        $q->execute([$u['id']]);
        if ($q->fetchColumn() > 0) { return 'Impossible : des passagers ont réservé un trajet à venir de ce conducteur. Bloquez le compte à la place.'; }
        return '';
    }

    function changerRole($id, $roleId) {
        if (!in_array($roleId, array_map('intval', array_column($this->getRoles(), 'id')), true)) { return false; }
        $q = config::getConnexion()->prepare("UPDATE utilisateur SET role_id = ? WHERE id = ?");
        return $q->execute([$roleId, $id]);
    }

    function changerStatut($id, $statut) {
        $q = config::getConnexion()->prepare("UPDATE utilisateur SET statut = ? WHERE id = ?");
        return $q->execute([$statut, $id]);
    }

    function changerMotDePasse($id, $motDePasse) {
        $q = config::getConnexion()->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id = ?");
        return $q->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
    }

    function supprimer($id) {
        $q = config::getConnexion()->prepare("DELETE FROM utilisateur WHERE id = ?");
        return $q->execute([$id]);
    }
}
