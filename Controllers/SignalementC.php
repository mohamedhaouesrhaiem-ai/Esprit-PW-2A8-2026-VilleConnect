<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/FlashMessages.php';
require_once __DIR__ . '/CategorieSignalementC.php';
require_once __DIR__ . '/../Models/Signalement.php';
require_once __DIR__ . '/../Models/Statut.php';
require_once __DIR__ . '/../Models/HistoriqueStatut.php';
require_once __DIR__ . '/../Models/Soutien.php';
require_once __DIR__ . '/../Models/NotificationSignalement.php';

/**
 * Contrôleur complet du module Signalements urbains :
 * - CRUD citoyen (ajout, modification et suppression tant que "En attente")
 * - Anti-spam journalier, priorité, photo (JPG/PNG <= 2 Mo), géolocalisation Leaflet
 * - Soutiens ("Moi aussi"), historique des statuts, notifications et réponse municipale
 * - Pagination, tri, export CSV/PDF et statistiques Chart.js
 */
class SignalementC
{
    use FlashMessages;

    public const MAX_REPORTS_PER_DAY = 3;
    public const MAX_PHOTO_BYTES = 2097152; // 2 Mo
    public const PRIORITIES = ['Faible', 'Normale', 'Urgente'];
    public const FRONT_PER_PAGE = 5;
    public const ADMIN_PER_PAGE = 10;

    private $lastError = '';

    public function getLastError(): string
    {
        return $this->lastError;
    }

    /* ---------- Helpers internes ---------- */

    private function uploadDir(): string
    {
        return __DIR__ . '/../Views/assets/uploads/signalements/';
    }

    /** Construit la clause WHERE partagée par getSignalements() et countSignalements(). */
    private function buildFilterClause(array $filters): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['categorie_id'])) {
            $where[] = 's.categorie_id = ?';
            $params[] = (int) $filters['categorie_id'];
        }
        if (!empty($filters['statut_id'])) {
            $where[] = 's.statut_id = ?';
            $params[] = (int) $filters['statut_id'];
        }
        if (!empty($filters['priorite']) && in_array($filters['priorite'], self::PRIORITIES, true)) {
            $where[] = 's.priorite = ?';
            $params[] = $filters['priorite'];
        }
        if (!empty($filters['utilisateur_id'])) {
            $where[] = 's.utilisateur_id = ?';
            $params[] = (int) $filters['utilisateur_id'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(s.titre LIKE ? OR s.description LIKE ? OR s.adresse LIKE ?)';
            $term = '%' . $filters['q'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $whereSql = count($where) > 0 ? ' WHERE ' . implode(' AND ', $where) : '';
        return [$whereSql, $params];
    }

    private function buildOrderClause(string $sort): string
    {
        switch ($sort) {
            case 'popular':
                return ' ORDER BY nb_soutiens DESC, s.date_signalement DESC, s.id DESC';
            case 'categorie':
                return ' ORDER BY c.nom ASC, s.date_signalement DESC, s.id DESC';
            case 'priorite':
                return " ORDER BY FIELD(s.priorite, 'Urgente', 'Normale', 'Faible') ASC, s.date_signalement DESC, s.id DESC";
            case 'recent':
            default:
                return ' ORDER BY s.date_signalement DESC, s.id DESC';
        }
    }

    /** Gère le téléversement sécurisé d'une photo JPG/PNG <= 2 Mo. */
    private function handlePhotoUpload(?array $file): array
    {
        if ($file === null || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['filename' => null, 'error' => null];
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return ['filename' => null, 'error' => 'La photo ne doit pas dépasser 2 Mo.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['filename' => null, 'error' => 'Erreur lors du téléversement de la photo.'];
        }
        if ((int) $file['size'] > self::MAX_PHOTO_BYTES) {
            return ['filename' => null, 'error' => 'La photo ne doit pas dépasser 2 Mo.'];
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string) finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
            }
        }
        if ($mime === '' && function_exists('getimagesize')) {
            $info = @getimagesize($file['tmp_name']);
            $mime = $info['mime'] ?? '';
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($allowed[$mime])) {
            return ['filename' => null, 'error' => 'Format invalide : seuls les fichiers JPG et PNG sont acceptés.'];
        }

        $dir = $this->uploadDir();
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return ['filename' => null, 'error' => "Impossible de créer le dossier d'envoi."];
        }

        $filename = 'sig_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
            return ['filename' => null, 'error' => 'Impossible de sauvegarder la photo sur le serveur.'];
        }
        return ['filename' => $filename, 'error' => null];
    }

    private function removePhotoFile(?string $filename): void
    {
        if (empty($filename)) {
            return;
        }
        $path = $this->uploadDir() . basename($filename);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function getStatutIdByNom(string $nom, int $fallback): int
    {
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT id FROM Statut WHERE nom = ? LIMIT 1");
            $st->execute([$nom]);
            $id = $st->fetchColumn();
            return $id ? (int) $id : $fallback;
        } catch (Exception $e) {
            return $fallback;
        }
    }

    /* ---------- Accès à la base ---------- */

    public function countSignalements(array $filters = []): int
    {
        $db = config::getConnexion();
        [$whereSql, $params] = $this->buildFilterClause($filters);
        $sql = "SELECT COUNT(*) FROM Signalement s $whereSql";
        try {
            $st = $db->prepare($sql);
            $st->execute($params);
            return (int) $st->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getSignalements(
        array $filters = [],
        string $sort = 'recent',
        ?int $limit = null,
        int $offset = 0,
        int $currentUserId = 0
    ): array {
        $db = config::getConnexion();
        [$whereSql, $filterParams] = $this->buildFilterClause($filters);
        $orderSql = $this->buildOrderClause($sort);

        $dejaSoutenuExpr = $currentUserId > 0
            ? '(SELECT COUNT(*) FROM Soutien so2 WHERE so2.signalement_id = s.id AND so2.utilisateur_id = ?)'
            : '0';

        $sql = "SELECT s.*, c.nom AS categorie_nom, st.nom AS statut_nom,
                       CONCAT(u.prenom, ' ', u.nom) AS auteur,
                       (SELECT COUNT(*) FROM Soutien so WHERE so.signalement_id = s.id) AS nb_soutiens,
                       $dejaSoutenuExpr AS deja_soutenu
                FROM Signalement s
                JOIN CategorieSignalement c ON s.categorie_id = c.id
                JOIN Statut st ON s.statut_id = st.id
                LEFT JOIN utilisateur u ON s.utilisateur_id = u.id
                $whereSql
                $orderSql";

        $params = [];
        if ($currentUserId > 0) {
            $params[] = $currentUserId;
        }
        foreach ($filterParams as $p) {
            $params[] = $p;
        }

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, $offset);
        }

        try {
            $st = $db->prepare($sql);
            $st->execute($params);
            $rows = $st->fetchAll();
            $this->attachHistoriques($rows);
            return $rows;
        } catch (Exception $e) {
            return [];
        }
    }

    /** Charge l'historique des statuts de chaque signalement en une seule requête. */
    private function attachHistoriques(array &$signalements): void
    {
        if (empty($signalements)) {
            return;
        }
        $ids = array_map(function ($r) { return (int) $r['id']; }, $signalements);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $db = config::getConnexion();
        $map = [];

        try {
            $sql = "SELECT h.*, s1.nom AS ancien_statut_nom, s2.nom AS nouveau_statut_nom,
                           CONCAT(u.prenom, ' ', u.nom) AS modifie_par_nom
                    FROM HistoriqueStatut h
                    LEFT JOIN Statut s1 ON h.ancien_statut_id = s1.id
                    JOIN Statut s2 ON h.nouveau_statut_id = s2.id
                    LEFT JOIN utilisateur u ON h.modifie_par = u.id
                    WHERE h.signalement_id IN ($placeholders)
                    ORDER BY h.date_changement ASC, h.id ASC";
            $st = $db->prepare($sql);
            $st->execute($ids);
            foreach ($st->fetchAll() as $row) {
                $map[(int) $row['signalement_id']][] = $row;
            }
        } catch (Exception $e) {
            $map = [];
        }

        foreach ($signalements as &$sig) {
            $sig['historique'] = $map[(int) $sig['id']] ?? [];
        }
    }

    public function getSignalementById(int $id): ?array
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT s.*, c.nom AS categorie_nom, st.nom AS statut_nom,
                           CONCAT(u.prenom, ' ', u.nom) AS auteur
                    FROM Signalement s
                    JOIN CategorieSignalement c ON s.categorie_id = c.id
                    JOIN Statut st ON s.statut_id = st.id
                    LEFT JOIN utilisateur u ON s.utilisateur_id = u.id
                    WHERE s.id = ?";
            $st = $db->prepare($sql);
            $st->execute([$id]);
            $row = $st->fetch();
            return $row ?: null;
        } catch (Exception $e) {
            return null;
        }
    }

    public function countTodayByUser(int $userId): int
    {
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM Signalement WHERE utilisateur_id = ? AND DATE(date_signalement) = CURDATE()");
            $st->execute([$userId]);
            return (int) $st->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    /** Règle métier : empêche un citoyen d'envoyer deux fois le même titre + même adresse. */
    public function hasDuplicateReport(int $userId, string $titre, string $adresse, int $ignoreId = 0): bool
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT COUNT(*) FROM Signalement
                    WHERE utilisateur_id = ?
                      AND LOWER(TRIM(titre)) = LOWER(?)
                      AND LOWER(TRIM(COALESCE(adresse, ''))) = LOWER(?)
                      AND id <> ?";
            $st = $db->prepare($sql);
            $st->execute([$userId, trim($titre), trim($adresse), $ignoreId]);
            return (int) $st->fetchColumn() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Ordre d'avancement des statuts (En attente=1 -> En cours=2 -> Résolu=3). */
    public function getStatutRankMap(): array
    {
        $map = [];
        foreach ($this->getStatuts() as $idx => $st) {
            $nom = (string) $st['nom'];
            if ($nom === 'En attente') {
                $map[(int) $st['id']] = 1;
            } elseif ($nom === 'En cours') {
                $map[(int) $st['id']] = 2;
            } elseif ($nom === 'Résolu') {
                $map[(int) $st['id']] = 3;
            } else {
                $map[(int) $st['id']] = $idx + 1;
            }
        }
        return $map;
    }

    public function addSignalement(Signalement $signalement): int
    {
        $db = config::getConnexion();
        try {
            $sql = "INSERT INTO Signalement (titre, description, adresse, latitude, longitude, priorite, photo, categorie_id, statut_id, utilisateur_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $db->prepare($sql)->execute([
                $signalement->getTitre(),
                $signalement->getDescription(),
                $signalement->getAdresse(),
                $signalement->getLatitude(),
                $signalement->getLongitude(),
                $signalement->getPriorite(),
                $signalement->getPhoto(),
                $signalement->getCategorieId(),
                $signalement->getStatutId(),
                $signalement->getUtilisateurId(),
            ]);
            $newId = (int) $db->lastInsertId();
            if ($newId > 0) {
                $this->recordHistorique(new HistoriqueStatut(
                    $newId,
                    null,
                    (int) $signalement->getStatutId(),
                    $signalement->getUtilisateurId(),
                    'Signalement créé'
                ));
            }
            return $newId;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function recordHistorique(HistoriqueStatut $h): void
    {
        $db = config::getConnexion();
        try {
            $sql = "INSERT INTO HistoriqueStatut (signalement_id, ancien_statut_id, nouveau_statut_id, modifie_par, commentaire)
                    VALUES (?, ?, ?, ?, ?)";
            $db->prepare($sql)->execute([
                $h->getSignalementId(),
                $h->getAncienStatutId(),
                $h->getNouveauStatutId(),
                $h->getModifiePar(),
                $h->getCommentaire(),
            ]);
        } catch (Exception $e) {
            // Silencieux si la table historique n'est pas encore créée
        }
    }

    public function createNotification(NotificationSignalement $n): void
    {
        $db = config::getConnexion();
        try {
            $sql = "INSERT INTO NotificationSignalement (utilisateur_id, signalement_id, message) VALUES (?, ?, ?)";
            $db->prepare($sql)->execute([$n->getUtilisateurId(), $n->getSignalementId(), $n->getMessage()]);
        } catch (Exception $e) {
            // Silencieux
        }
    }

    /** Modification par le citoyen tant que le signalement est "En attente". */
    public function updateOwnSignalement(int $id, int $userId, array $data, ?string $newPhoto, bool $deletePhoto = false): bool
    {
        $existing = $this->getSignalementById($id);
        $enAttenteId = $this->getStatutIdByNom('En attente', 1);
        if (!$existing || (int) $existing['utilisateur_id'] !== $userId || (int) $existing['statut_id'] !== $enAttenteId) {
            return false;
        }

        $photoToSave = $existing['photo'];
        if ($newPhoto !== null) {
            $photoToSave = $newPhoto;
        } elseif ($deletePhoto) {
            $photoToSave = null;
        }

        $db = config::getConnexion();
        try {
            $sql = "UPDATE Signalement
                    SET titre = ?, description = ?, adresse = ?, latitude = ?, longitude = ?, priorite = ?, categorie_id = ?, photo = ?
                    WHERE id = ? AND utilisateur_id = ? AND statut_id = ?";
            $db->prepare($sql)->execute([
                $data['titre'],
                $data['description'],
                $data['adresse'],
                $data['latitude'],
                $data['longitude'],
                $data['priorite'],
                (int) $data['categorie_id'],
                $photoToSave,
                $id,
                $userId,
                $enAttenteId,
            ]);

            if (($newPhoto !== null || $deletePhoto) && !empty($existing['photo']) && $existing['photo'] !== $photoToSave) {
                $this->removePhotoFile($existing['photo']);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Suppression par le citoyen tant que le signalement est "En attente". */
    public function deleteOwnSignalement(int $id, int $userId): bool
    {
        $existing = $this->getSignalementById($id);
        $enAttenteId = $this->getStatutIdByNom('En attente', 1);
        if (!$existing || (int) $existing['utilisateur_id'] !== $userId || (int) $existing['statut_id'] !== $enAttenteId) {
            return false;
        }

        $db = config::getConnexion();
        try {
            $st = $db->prepare("DELETE FROM Signalement WHERE id = ? AND utilisateur_id = ? AND statut_id = ?");
            $st->execute([$id, $userId, $enAttenteId]);
            if ($st->rowCount() > 0) {
                $this->removePhotoFile($existing['photo'] ?? null);
                return true;
            }
            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Mise à jour Back Office : statut (uniquement vers l'avant, bloqué si Résolu), historique, réponse et notification. */
    public function adminUpdateSignalement(
        int $id,
        int $newStatutId,
        string $reponseAdmin,
        ?int $adminId,
        string $commentaire = ''
    ): bool {
        $this->lastError = '';
        $existing = $this->getSignalementById($id);
        if (!$existing) {
            $this->lastError = 'Signalement introuvable.';
            return false;
        }

        $oldStatutId = (int) $existing['statut_id'];
        $resoluId = $this->getStatutIdByNom('Résolu', 3);
        if ($oldStatutId === $resoluId) {
            $this->lastError = 'Action refusée : un signalement déjà « Résolu » ne peut plus être modifié.';
            return false;
        }

        if ($newStatutId <= 0) {
            $newStatutId = $oldStatutId;
        }
        $statutChanged = ($oldStatutId !== $newStatutId);

        if ($statutChanged) {
            $ranks = $this->getStatutRankMap();
            $oldRank = $ranks[$oldStatutId] ?? $oldStatutId;
            $newRank = $ranks[$newStatutId] ?? $newStatutId;
            if ($newRank < $oldRank) {
                $this->lastError = "Transition refusée : le statut ne peut avancer que dans l'ordre (En attente → En cours → Résolu).";
                return false;
            }
        }

        $cleanReponse = trim($reponseAdmin);
        $oldReponse = trim((string) ($existing['reponse_admin'] ?? ''));
        $reponseChanged = ($cleanReponse !== $oldReponse);

        $dateResolution = $existing['date_resolution'];
        if ($statutChanged && $newStatutId === $resoluId) {
            $dateResolution = date('Y-m-d H:i:s');
        }

        $dateReponse = $existing['date_reponse'];
        if ($cleanReponse === '') {
            $dateReponse = null;
        } elseif ($reponseChanged || empty($dateReponse)) {
            $dateReponse = date('Y-m-d H:i:s');
        }

        $db = config::getConnexion();
        try {
            $sql = "UPDATE Signalement
                    SET statut_id = ?, reponse_admin = ?, date_reponse = ?, date_resolution = ?
                    WHERE id = ?";
            $db->prepare($sql)->execute([
                $newStatutId,
                $cleanReponse !== '' ? $cleanReponse : null,
                $dateReponse,
                $dateResolution,
                $id,
            ]);

            if ($statutChanged) {
                $note = trim($commentaire) !== '' ? trim($commentaire) : "Statut mis à jour par l'administration";
                $this->recordHistorique(new HistoriqueStatut($id, $oldStatutId, $newStatutId, $adminId, $note));
            }

            if (!empty($existing['utilisateur_id']) && ($statutChanged || ($reponseChanged && $cleanReponse !== ''))) {
                $newStatutNom = $this->getStatutNomById($newStatutId);
                $parts = [];
                if ($statutChanged) {
                    $parts[] = "statut passé à « {$newStatutNom} »";
                }
                if ($reponseChanged && $cleanReponse !== '') {
                    $parts[] = 'nouvelle réponse de la municipalité';
                }
                $msg = "Signalement « {$existing['titre']} » : " . implode(' et ', $parts) . '.';
                $this->createNotification(new NotificationSignalement((int) $existing['utilisateur_id'], $id, $msg));
            }
            return true;
        } catch (Exception $e) {
            $this->lastError = 'Erreur lors de la mise à jour.';
            return false;
        }
    }

    /** Édition complète d'un signalement dans le Back Office (impossible si Résolu, statut vers l'avant). */
    public function adminFullUpdate(
        int $id,
        array $data,
        int $newStatutId,
        string $reponseAdmin,
        ?int $adminId,
        string $commentaire = '',
        ?string $newPhoto = null,
        bool $deletePhoto = false
    ): bool {
        $this->lastError = '';
        $existing = $this->getSignalementById($id);
        if (!$existing) {
            $this->lastError = 'Signalement introuvable.';
            return false;
        }

        $oldStatutId = (int) $existing['statut_id'];
        $resoluId = $this->getStatutIdByNom('Résolu', 3);
        if ($oldStatutId === $resoluId) {
            $this->lastError = 'Action refusée : un signalement déjà « Résolu » ne peut plus être modifié.';
            return false;
        }

        $statutChanged = ($newStatutId !== $oldStatutId);
        if ($statutChanged) {
            $ranks = $this->getStatutRankMap();
            $oldRank = $ranks[$oldStatutId] ?? $oldStatutId;
            $newRank = $ranks[$newStatutId] ?? $newStatutId;
            if ($newRank < $oldRank) {
                $this->lastError = "Transition refusée : le statut ne peut avancer que dans l'ordre (En attente → En cours → Résolu).";
                return false;
            }
        }

        $photoToSave = $existing['photo'];
        if ($newPhoto !== null) {
            $photoToSave = $newPhoto;
        } elseif ($deletePhoto) {
            $photoToSave = null;
        }

        $cleanReponse = trim($reponseAdmin);
        $oldReponse = trim((string) ($existing['reponse_admin'] ?? ''));
        $reponseChanged = ($cleanReponse !== $oldReponse);
        $dateResolution = ($statutChanged && $newStatutId === $resoluId) ? date('Y-m-d H:i:s') : $existing['date_resolution'];
        $dateReponse = $cleanReponse === '' ? null : (($reponseChanged || empty($existing['date_reponse'])) ? date('Y-m-d H:i:s') : $existing['date_reponse']);

        $db = config::getConnexion();
        try {
            $sql = "UPDATE Signalement
                    SET titre = ?, description = ?, adresse = ?, latitude = ?, longitude = ?, priorite = ?,
                        categorie_id = ?, statut_id = ?, photo = ?, reponse_admin = ?, date_reponse = ?, date_resolution = ?
                    WHERE id = ?";
            $db->prepare($sql)->execute([
                $data['titre'],
                $data['description'],
                $data['adresse'],
                $data['latitude'],
                $data['longitude'],
                $data['priorite'],
                (int) $data['categorie_id'],
                $newStatutId,
                $photoToSave,
                $cleanReponse !== '' ? $cleanReponse : null,
                $dateReponse,
                $dateResolution,
                $id,
            ]);

            if (($newPhoto !== null || $deletePhoto) && !empty($existing['photo']) && $existing['photo'] !== $photoToSave) {
                $this->removePhotoFile($existing['photo']);
            }

            if ($statutChanged) {
                $note = trim($commentaire) !== '' ? trim($commentaire) : "Modification par l'administration";
                $this->recordHistorique(new HistoriqueStatut($id, $oldStatutId, $newStatutId, $adminId, $note));
            }

            if (!empty($existing['utilisateur_id']) && ($statutChanged || ($reponseChanged && $cleanReponse !== ''))) {
                $newStatutNom = $this->getStatutNomById($newStatutId);
                $parts = [];
                if ($statutChanged) {
                    $parts[] = "statut passé à « {$newStatutNom} »";
                }
                if ($reponseChanged && $cleanReponse !== '') {
                    $parts[] = 'nouvelle réponse de la municipalité';
                }
                $msg = "Signalement « {$data['titre']} » : " . implode(' et ', $parts) . '.';
                $this->createNotification(new NotificationSignalement((int) $existing['utilisateur_id'], $id, $msg));
            }
            return true;
        } catch (Exception $e) {
            $this->lastError = 'Erreur lors de la modification.';
            return false;
        }
    }

    private function getStatutNomById(int $statutId): string
    {
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT nom FROM Statut WHERE id = ?");
            $st->execute([$statutId]);
            $nom = $st->fetchColumn();
            return $nom ? (string) $nom : 'Mis à jour';
        } catch (Exception $e) {
            return 'Mis à jour';
        }
    }

    public function deleteSignalement(int $id): bool
    {
        $existing = $this->getSignalementById($id);
        $db = config::getConnexion();
        try {
            $db->prepare("DELETE FROM Signalement WHERE id = ?")->execute([$id]);
            if ($existing) {
                $this->removePhotoFile($existing['photo'] ?? null);
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Bouton "Moi aussi" : un vote par utilisateur (ajoute ou retire le soutien). */
    public function toggleSoutien(int $signalementId, int $userId): string
    {
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT id FROM Soutien WHERE signalement_id = ? AND utilisateur_id = ?");
            $st->execute([$signalementId, $userId]);
            $existingId = $st->fetchColumn();
            if ($existingId) {
                $db->prepare("DELETE FROM Soutien WHERE id = ?")->execute([(int) $existingId]);
                return 'removed';
            }
            $db->prepare("INSERT INTO Soutien (signalement_id, utilisateur_id) VALUES (?, ?)")->execute([$signalementId, $userId]);
            return 'added';
        } catch (Exception $e) {
            return 'error';
        }
    }

    public function getNotificationsForUser(int $userId, int $limit = 15): array
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT n.*, s.titre AS signalement_titre
                    FROM NotificationSignalement n
                    JOIN Signalement s ON s.id = n.signalement_id
                    WHERE n.utilisateur_id = ?
                    ORDER BY n.est_lu ASC, n.date_creation DESC
                    LIMIT " . (int) $limit;
            $st = $db->prepare($sql);
            $st->execute([$userId]);
            return $st->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function countUnreadNotifications(int $userId): int
    {
        $db = config::getConnexion();
        try {
            $st = $db->prepare("SELECT COUNT(*) FROM NotificationSignalement WHERE utilisateur_id = ? AND est_lu = 0");
            $st->execute([$userId]);
            return (int) $st->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    public function markAllNotificationsRead(int $userId): void
    {
        $db = config::getConnexion();
        try {
            $db->prepare("UPDATE NotificationSignalement SET est_lu = 1 WHERE utilisateur_id = ?")->execute([$userId]);
        } catch (Exception $e) {
            // Silencieux
        }
    }

    public function getStatuts(): array
    {
        $db = config::getConnexion();
        try {
            return $db->query("SELECT * FROM Statut ORDER BY id")->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function countByStatut(): array
    {
        $db = config::getConnexion();
        try {
            $sql = "SELECT st.id, st.nom, COUNT(s.id) AS total
                    FROM Statut st
                    LEFT JOIN Signalement s ON s.statut_id = st.id
                    GROUP BY st.id, st.nom
                    ORDER BY st.id";
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /** Statistiques publiques affichées dans la bannière Smart City du Front Office. */
    public function getPublicHeroStats(): array
    {
        $byStatut = $this->countByStatut();
        $stats = ['total' => 0, 'en_attente' => 0, 'en_cours' => 0, 'resolus' => 0, 'soutiens' => 0];
        foreach ($byStatut as $row) {
            $cnt = (int) $row['total'];
            $stats['total'] += $cnt;
            $nom = mb_strtolower((string) $row['nom'], 'UTF-8');
            if (strpos($nom, 'attente') !== false) {
                $stats['en_attente'] = $cnt;
            } elseif (strpos($nom, 'cours') !== false) {
                $stats['en_cours'] = $cnt;
            } elseif (strpos($nom, 'résolu') !== false || strpos($nom, 'resolu') !== false) {
                $stats['resolus'] = $cnt;
            }
        }
        try {
            $stats['soutiens'] = (int) config::getConnexion()->query("SELECT COUNT(*) FROM Soutien")->fetchColumn();
        } catch (Exception $e) {
            $stats['soutiens'] = 0;
        }
        return $stats;
    }

    /** Données complètes pour le tableau de bord Chart.js + carte Leaflet Admin. */
    public function getStatsData(): array
    {
        $db = config::getConnexion();
        $data = [
            'total' => 0,
            'resolus' => 0,
            'tauxResolution' => 0,
            'avgResolutionHours' => null,
            'totalSoutiens' => 0,
            'parStatut' => $this->countByStatut(),
            'parCategorie' => [],
            'parMois' => [],
            'parPriorite' => [],
            'pointsCarte' => [],
        ];

        try {
            $data['total'] = (int) $db->query("SELECT COUNT(*) FROM Signalement")->fetchColumn();
            $resoluId = $this->getStatutIdByNom('Résolu', 3);
            $stRes = $db->prepare("SELECT COUNT(*) FROM Signalement WHERE statut_id = ?");
            $stRes->execute([$resoluId]);
            $data['resolus'] = (int) $stRes->fetchColumn();
            $data['tauxResolution'] = $data['total'] > 0 ? round(($data['resolus'] / $data['total']) * 100, 1) : 0;

            $avg = $db->query("SELECT AVG(TIMESTAMPDIFF(HOUR, date_signalement, date_resolution)) FROM Signalement WHERE date_resolution IS NOT NULL")->fetchColumn();
            $data['avgResolutionHours'] = $avg !== null ? round((float) $avg, 1) : null;

            $data['totalSoutiens'] = (int) $db->query("SELECT COUNT(*) FROM Soutien")->fetchColumn();

            $data['parCategorie'] = $db->query("
                SELECT c.nom, COUNT(s.id) AS total
                FROM CategorieSignalement c
                LEFT JOIN Signalement s ON s.categorie_id = c.id
                GROUP BY c.id, c.nom
                ORDER BY total DESC, c.nom ASC
            ")->fetchAll();

            $data['parMois'] = $db->query("
                SELECT DATE_FORMAT(date_signalement, '%Y-%m') AS mois, COUNT(*) AS total
                FROM Signalement
                GROUP BY DATE_FORMAT(date_signalement, '%Y-%m')
                ORDER BY mois ASC
                LIMIT 12
            ")->fetchAll();

            $data['parPriorite'] = $db->query("
                SELECT priorite, COUNT(*) AS total
                FROM Signalement
                GROUP BY priorite
                ORDER BY FIELD(priorite, 'Urgente', 'Normale', 'Faible')
            ")->fetchAll();

            $data['pointsCarte'] = $db->query("
                SELECT s.id, s.titre, s.adresse, s.latitude, s.longitude, s.priorite, s.statut_id,
                       st.nom AS statut_nom, c.nom AS categorie_nom
                FROM Signalement s
                JOIN Statut st ON s.statut_id = st.id
                JOIN CategorieSignalement c ON s.categorie_id = c.id
                WHERE s.latitude IS NOT NULL AND s.longitude IS NOT NULL
                ORDER BY s.date_signalement DESC
            ")->fetchAll();
        } catch (Exception $e) {
            // Valeurs par défaut
        }

        return $data;
    }

    /** Contrôle de saisie du formulaire de signalement. */
    public function validate(array $post, array $categoryIds): array
    {
        $errors = [];
        $titre = trim((string) ($post['titre'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $adresse = trim((string) ($post['adresse'] ?? ''));
        $categorieId = (int) ($post['categorie_id'] ?? 0);
        $priorite = (string) ($post['priorite'] ?? 'Normale');
        $latRaw = trim((string) ($post['latitude'] ?? ''));
        $lngRaw = trim((string) ($post['longitude'] ?? ''));

        $length = mb_strlen($titre, 'UTF-8');
        if ($length < 3 || $length > 255) {
            $errors['titre'] = 'Le titre doit contenir entre 3 et 255 caractères.';
        }
        if (mb_strlen($description, 'UTF-8') < 10) {
            $errors['description'] = 'La description doit contenir au moins 10 caractères.';
        }
        if (mb_strlen($adresse, 'UTF-8') > 255) {
            $errors['adresse'] = "L'adresse ne doit pas dépasser 255 caractères.";
        }
        if (!in_array($categorieId, $categoryIds, true)) {
            $errors['categorie_id'] = 'Veuillez choisir une catégorie valide.';
        }
        if (!in_array($priorite, self::PRIORITIES, true)) {
            $errors['priorite'] = 'Veuillez choisir une priorité valide.';
        }
        if ($latRaw !== '' || $lngRaw !== '') {
            if (!is_numeric($latRaw) || !is_numeric($lngRaw)
                || (float) $latRaw < -90 || (float) $latRaw > 90
                || (float) $lngRaw < -180 || (float) $lngRaw > 180) {
                $errors['coords'] = 'Coordonnées GPS invalides.';
            }
        }
        return $errors;
    }

    /* ---------- Gestion des requêtes Front Office ---------- */

    public function front(?array $utilisateur): array
    {
        $this->startSession();

        $categories = (new CategorieSignalementC())->getCategories();
        $categoryIds = array_map(function ($c) { return (int) $c['id']; }, $categories);
        $statuts = $this->getStatuts();
        $userId = $utilisateur !== null ? (int) $utilisateur['id'] : 0;

        $errors = [];
        $old = [
            'titre' => '',
            'description' => '',
            'adresse' => '',
            'categorie_id' => '',
            'priorite' => 'Normale',
            'latitude' => '',
            'longitude' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string) ($_POST['action'] ?? 'create');

            if ($utilisateur === null) {
                $this->setFlash('danger', 'Vous devez être connecté pour effectuer cette action.');
                $this->redirect('signalements.php');
            }
            if (!$this->csrfValid()) {
                $this->setFlash('danger', 'Session expirée, veuillez réessayer.');
                $this->redirect('signalements.php');
            }

            if ($action === 'mark_notifications_read') {
                $this->markAllNotificationsRead($userId);
                $this->setFlash('success', 'Toutes vos notifications ont été marquées comme lues.');
                $this->redirect($_POST['return_to'] ?? 'signalements.php');
            }

            if ($action === 'toggle_soutien') {
                $sigId = (int) ($_POST['signalement_id'] ?? 0);
                $res = $this->toggleSoutien($sigId, $userId);
                if ($res === 'added') {
                    $this->setFlash('success', 'Merci ! Votre soutien ("Moi aussi") a été ajouté.');
                } elseif ($res === 'removed') {
                    $this->setFlash('info', 'Votre soutien a été retiré.');
                } else {
                    $this->setFlash('danger', 'Impossible de traiter votre soutien.');
                }
                $this->redirect($_POST['return_to'] ?? 'signalements.php');
            }

            if ($action === 'delete_own') {
                $sigId = (int) ($_POST['signalement_id'] ?? 0);
                if ($this->deleteOwnSignalement($sigId, $userId)) {
                    $this->setFlash('success', 'Votre signalement a bien été supprimé.');
                } else {
                    $this->setFlash('danger', 'Suppression impossible : seul un signalement "En attente" vous appartenant peut être supprimé.');
                }
                $this->redirect('signalements.php?mine=1');
            }

            // Action par défaut : création d'un signalement
            $old = [
                'titre' => trim((string) ($_POST['titre'] ?? '')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'adresse' => trim((string) ($_POST['adresse'] ?? '')),
                'categorie_id' => (string) ($_POST['categorie_id'] ?? ''),
                'priorite' => (string) ($_POST['priorite'] ?? 'Normale'),
                'latitude' => trim((string) ($_POST['latitude'] ?? '')),
                'longitude' => trim((string) ($_POST['longitude'] ?? '')),
            ];

            if ($this->countTodayByUser($userId) >= self::MAX_REPORTS_PER_DAY) {
                $errors['general'] = 'Limite atteinte : vous ne pouvez pas envoyer plus de ' . self::MAX_REPORTS_PER_DAY . ' signalements par jour (anti-spam).';
            } else {
                $errors = $this->validate($_POST, $categoryIds);
                if (count($errors) === 0 && $this->hasDuplicateReport($userId, $old['titre'], $old['adresse'])) {
                    $errors['general'] = 'Doublon refusé : vous avez déjà envoyé un signalement avec ce même titre et cette même adresse.';
                }
                $upload = $this->handlePhotoUpload($_FILES['photo'] ?? null);
                if ($upload['error'] !== null) {
                    $errors['photo'] = $upload['error'];
                }

                if (count($errors) === 0) {
                    $defaultStatut = $this->getStatutIdByNom('En attente', 1);
                    $lat = $old['latitude'] !== '' ? (float) $old['latitude'] : null;
                    $lng = $old['longitude'] !== '' ? (float) $old['longitude'] : null;
                    $signalement = new Signalement(
                        $old['titre'],
                        $old['description'],
                        $old['adresse'],
                        (int) $old['categorie_id'],
                        $defaultStatut,
                        $userId,
                        $old['priorite'],
                        $upload['filename'],
                        $lat,
                        $lng
                    );
                    if ($this->addSignalement($signalement) > 0) {
                        $this->setFlash('success', 'Votre signalement a bien été envoyé. Vous pouvez suivre son statut ci-dessous.');
                        $this->redirect('signalements.php?mine=1');
                    }
                    $this->removePhotoFile($upload['filename']);
                    $errors['general'] = "Une erreur est survenue lors de l'enregistrement.";
                } elseif (!empty($upload['filename'])) {
                    $this->removePhotoFile($upload['filename']);
                }
            }
        }

        $mine = isset($_GET['mine']) && $_GET['mine'] === '1';
        $sort = (string) ($_GET['sort'] ?? 'recent');
        if (!in_array($sort, ['recent', 'popular', 'categorie', 'priorite'], true)) {
            $sort = 'recent';
        }
        $filters = [
            'categorie_id' => (int) ($_GET['categorie'] ?? 0),
            'statut_id' => (int) ($_GET['statut'] ?? 0),
            'priorite' => (string) ($_GET['priorite'] ?? ''),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];
        $needLogin = $mine && $utilisateur === null;
        if ($mine && $utilisateur !== null) {
            $filters['utilisateur_id'] = $userId;
        }

        $totalItems = $needLogin ? 0 : $this->countSignalements($filters);
        $totalPages = max(1, (int) ceil($totalItems / self::FRONT_PER_PAGE));
        $page = max(1, min($totalPages, (int) ($_GET['page'] ?? 1)));
        $offset = ($page - 1) * self::FRONT_PER_PAGE;

        $signalements = $needLogin ? [] : $this->getSignalements($filters, $sort, self::FRONT_PER_PAGE, $offset, $userId);
        // Pour la carte publique : tous les signalements géolocalisés correspondant aux filtres
        $mapPoints = $needLogin ? [] : array_values(array_filter(
            $this->getSignalements($filters, 'recent', 100, 0, $userId),
            function ($r) { return $r['latitude'] !== null && $r['longitude'] !== null; }
        ));

        return [
            'signalements' => $signalements,
            'mapPoints' => $mapPoints,
            'heroStats' => $this->getPublicHeroStats(),
            'categories' => $categories,
            'statuts' => $statuts,
            'priorities' => self::PRIORITIES,
            'errors' => $errors,
            'old' => $old,
            'filters' => $filters,
            'sort' => $sort,
            'mine' => $mine,
            'needLogin' => $needLogin,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
            'enAttenteId' => $this->getStatutIdByNom('En attente', 1),
            'todayCount' => $userId > 0 ? $this->countTodayByUser($userId) : 0,
            'maxPerDay' => self::MAX_REPORTS_PER_DAY,
            'notifications' => $userId > 0 ? $this->getNotificationsForUser($userId) : [],
            'unreadNotifs' => $userId > 0 ? $this->countUnreadNotifications($userId) : 0,
            'flash' => $this->pullFlash(),
            'csrf' => $this->csrfToken(),
        ];
    }

    /** Page de modification d'un signalement citoyen (Views/front/modifier_signalement.php). */
    public function frontEdit(?array $utilisateur): array
    {
        $this->startSession();
        if ($utilisateur === null) {
            $this->setFlash('danger', 'Connectez-vous pour modifier un signalement.');
            $this->redirect('signalements.php');
        }

        $userId = (int) $utilisateur['id'];
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $sig = $this->getSignalementById($id);
        $enAttenteId = $this->getStatutIdByNom('En attente', 1);

        if (!$sig || (int) $sig['utilisateur_id'] !== $userId || (int) $sig['statut_id'] !== $enAttenteId) {
            $this->setFlash('danger', 'Ce signalement est introuvable ou ne peut plus être modifié (seul le statut "En attente" est modifiable).');
            $this->redirect('signalements.php?mine=1');
        }

        $categories = (new CategorieSignalementC())->getCategories();
        $categoryIds = array_map(function ($c) { return (int) $c['id']; }, $categories);
        $errors = [];
        $old = [
            'titre' => $sig['titre'],
            'description' => $sig['description'],
            'adresse' => (string) ($sig['adresse'] ?? ''),
            'categorie_id' => (string) $sig['categorie_id'],
            'priorite' => (string) ($sig['priorite'] ?? 'Normale'),
            'latitude' => $sig['latitude'] !== null ? (string) $sig['latitude'] : '',
            'longitude' => $sig['longitude'] !== null ? (string) $sig['longitude'] : '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'titre' => trim((string) ($_POST['titre'] ?? '')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'adresse' => trim((string) ($_POST['adresse'] ?? '')),
                'categorie_id' => (string) ($_POST['categorie_id'] ?? ''),
                'priorite' => (string) ($_POST['priorite'] ?? 'Normale'),
                'latitude' => trim((string) ($_POST['latitude'] ?? '')),
                'longitude' => trim((string) ($_POST['longitude'] ?? '')),
            ];

            if (!$this->csrfValid()) {
                $errors['general'] = 'Session expirée, veuillez réessayer.';
            } else {
                $errors = $this->validate($_POST, $categoryIds);
                if (count($errors) === 0 && $this->hasDuplicateReport($userId, $old['titre'], $old['adresse'], $id)) {
                    $errors['general'] = 'Doublon refusé : vous avez déjà un autre signalement avec ce même titre et cette même adresse.';
                }
                $upload = $this->handlePhotoUpload($_FILES['photo'] ?? null);
                if ($upload['error'] !== null) {
                    $errors['photo'] = $upload['error'];
                }

                if (count($errors) === 0) {
                    $payload = [
                        'titre' => $old['titre'],
                        'description' => $old['description'],
                        'adresse' => $old['adresse'],
                        'categorie_id' => (int) $old['categorie_id'],
                        'priorite' => $old['priorite'],
                        'latitude' => $old['latitude'] !== '' ? (float) $old['latitude'] : null,
                        'longitude' => $old['longitude'] !== '' ? (float) $old['longitude'] : null,
                    ];
                    $deletePhoto = isset($_POST['supprimer_photo']) && $_POST['supprimer_photo'] === '1';

                    if ($this->updateOwnSignalement($id, $userId, $payload, $upload['filename'], $deletePhoto)) {
                        $this->setFlash('success', 'Votre signalement a bien été modifié.');
                        $this->redirect('signalements.php?mine=1');
                    }
                    $this->removePhotoFile($upload['filename']);
                    $errors['general'] = 'Impossible de modifier ce signalement.';
                } elseif (!empty($upload['filename'])) {
                    $this->removePhotoFile($upload['filename']);
                }
            }
        }

        return [
            'signalement' => $sig,
            'categories' => $categories,
            'priorities' => self::PRIORITIES,
            'errors' => $errors,
            'old' => $old,
            'csrf' => $this->csrfToken(),
        ];
    }

    /* ---------- Gestion des requêtes Back Office ---------- */

    public function adminList(?array $adminUser = null): array
    {
        $this->startSession();
        $adminId = $adminUser !== null ? (int) $adminUser['id'] : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $returnQuery = trim((string) ($_POST['return_query'] ?? ''));
            $redirectTarget = 'admin_signalements.php' . ($returnQuery !== '' ? '?' . $returnQuery : '');

            if (!$this->csrfValid()) {
                $this->setFlash('danger', 'Session expirée, veuillez réessayer.');
            } elseif (isset($_POST['update_id'])) {
                $ok = $this->adminUpdateSignalement(
                    (int) $_POST['update_id'],
                    (int) ($_POST['new_statut'] ?? 0),
                    (string) ($_POST['reponse_admin'] ?? ''),
                    $adminId,
                    (string) ($_POST['commentaire_historique'] ?? '')
                );
                $errMsg = $this->lastError !== '' ? $this->lastError : 'Impossible de mettre à jour le signalement.';
                $this->setFlash($ok ? 'success' : 'danger', $ok ? 'Signalement mis à jour (statut / réponse / notification).' : $errMsg);
            } elseif (isset($_POST['delete_id'])) {
                $ok = $this->deleteSignalement((int) $_POST['delete_id']);
                $this->setFlash($ok ? 'success' : 'danger', $ok ? 'Signalement supprimé.' : 'Impossible de supprimer le signalement.');
            }
            $this->redirect($redirectTarget);
        }

        $filters = [
            'statut_id' => (int) ($_GET['statut'] ?? 0),
            'categorie_id' => (int) ($_GET['categorie'] ?? 0),
            'priorite' => (string) ($_GET['priorite'] ?? ''),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];
        $sort = (string) ($_GET['sort'] ?? 'recent');
        if (!in_array($sort, ['recent', 'priorite', 'popular', 'categorie'], true)) {
            $sort = 'recent';
        }

        $totalItems = $this->countSignalements($filters);
        $totalPages = max(1, (int) ceil($totalItems / self::ADMIN_PER_PAGE));
        $page = max(1, min($totalPages, (int) ($_GET['page'] ?? 1)));
        $offset = ($page - 1) * self::ADMIN_PER_PAGE;

        $signalements = $this->getSignalements($filters, $sort, self::ADMIN_PER_PAGE, $offset);
        $mapPoints = array_values(array_filter(
            $this->getSignalements($filters, 'recent', 200, 0),
            function ($r) { return $r['latitude'] !== null && $r['longitude'] !== null; }
        ));

        return [
            'signalements' => $signalements,
            'mapPoints' => $mapPoints,
            'statuts' => $this->getStatuts(),
            'statutRanks' => $this->getStatutRankMap(),
            'resoluId' => $this->getStatutIdByNom('Résolu', 3),
            'categories' => (new CategorieSignalementC())->getCategories(),
            'priorities' => self::PRIORITIES,
            'compteurs' => $this->countByStatut(),
            'filters' => $filters,
            'sort' => $sort,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalItems' => $totalItems,
            'flash' => $this->pullFlash(),
            'csrf' => $this->csrfToken(),
        ];
    }

    /** Back Office : édition complète d'un signalement (Views/back/admin_signalement_edit.php). */
    public function adminEdit(?array $adminUser = null): array
    {
        $this->startSession();
        $adminId = $adminUser !== null ? (int) $adminUser['id'] : null;
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $sig = $this->getSignalementById($id);

        if (!$sig) {
            $this->setFlash('danger', 'Signalement introuvable.');
            $this->redirect('admin_signalements.php');
        }

        $resoluId = $this->getStatutIdByNom('Résolu', 3);
        $isLocked = ((int) $sig['statut_id'] === $resoluId);
        $categories = (new CategorieSignalementC())->getCategories();
        $categoryIds = array_map(function ($c) { return (int) $c['id']; }, $categories);
        $statuts = $this->getStatuts();
        $statutIds = array_map(function ($st) { return (int) $st['id']; }, $statuts);
        $ranks = $this->getStatutRankMap();
        $currentRank = $ranks[(int) $sig['statut_id']] ?? (int) $sig['statut_id'];

        $errors = [];
        $old = [
            'titre' => $sig['titre'],
            'description' => $sig['description'],
            'adresse' => (string) ($sig['adresse'] ?? ''),
            'categorie_id' => (string) $sig['categorie_id'],
            'priorite' => (string) ($sig['priorite'] ?? 'Normale'),
            'statut_id' => (string) $sig['statut_id'],
            'reponse_admin' => (string) ($sig['reponse_admin'] ?? ''),
            'commentaire_historique' => '',
            'latitude' => $sig['latitude'] !== null ? (string) $sig['latitude'] : '',
            'longitude' => $sig['longitude'] !== null ? (string) $sig['longitude'] : '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'titre' => trim((string) ($_POST['titre'] ?? '')),
                'description' => trim((string) ($_POST['description'] ?? '')),
                'adresse' => trim((string) ($_POST['adresse'] ?? '')),
                'categorie_id' => (string) ($_POST['categorie_id'] ?? ''),
                'priorite' => (string) ($_POST['priorite'] ?? 'Normale'),
                'statut_id' => (string) ($_POST['statut_id'] ?? $sig['statut_id']),
                'reponse_admin' => trim((string) ($_POST['reponse_admin'] ?? '')),
                'commentaire_historique' => trim((string) ($_POST['commentaire_historique'] ?? '')),
                'latitude' => trim((string) ($_POST['latitude'] ?? '')),
                'longitude' => trim((string) ($_POST['longitude'] ?? '')),
            ];

            if (!$this->csrfValid()) {
                $errors['general'] = 'Session expirée, veuillez réessayer.';
            } elseif ($isLocked) {
                $errors['general'] = 'Action refusée : un signalement déjà « Résolu » ne peut plus être modifié.';
            } else {
                $errors = $this->validate($_POST, $categoryIds);
                $newStatutId = (int) $old['statut_id'];
                if (!in_array($newStatutId, $statutIds, true)) {
                    $errors['statut_id'] = 'Statut invalide.';
                } else {
                    $newRank = $ranks[$newStatutId] ?? $newStatutId;
                    if ($newRank < $currentRank) {
                        $errors['statut_id'] = "Transition refusée : le statut ne peut avancer que dans l'ordre (En attente → En cours → Résolu).";
                    }
                }

                $upload = $this->handlePhotoUpload($_FILES['photo'] ?? null);
                if ($upload['error'] !== null) {
                    $errors['photo'] = $upload['error'];
                }

                if (count($errors) === 0) {
                    $payload = [
                        'titre' => $old['titre'],
                        'description' => $old['description'],
                        'adresse' => $old['adresse'],
                        'categorie_id' => (int) $old['categorie_id'],
                        'priorite' => $old['priorite'],
                        'latitude' => $old['latitude'] !== '' ? (float) $old['latitude'] : null,
                        'longitude' => $old['longitude'] !== '' ? (float) $old['longitude'] : null,
                    ];
                    $deletePhoto = isset($_POST['supprimer_photo']) && $_POST['supprimer_photo'] === '1';

                    if ($this->adminFullUpdate(
                        $id,
                        $payload,
                        $newStatutId,
                        $old['reponse_admin'],
                        $adminId,
                        $old['commentaire_historique'],
                        $upload['filename'],
                        $deletePhoto
                    )) {
                        $this->setFlash('success', 'Signalement modifié avec succès.');
                        $this->redirect('admin_signalements.php');
                    }
                    $this->removePhotoFile($upload['filename']);
                    $errors['general'] = $this->lastError !== '' ? $this->lastError : 'Impossible de modifier ce signalement.';
                } elseif (!empty($upload['filename'])) {
                    $this->removePhotoFile($upload['filename']);
                }
            }
        }

        return [
            'signalement' => $sig,
            'isLocked' => $isLocked,
            'categories' => $categories,
            'statuts' => $statuts,
            'statutRanks' => $ranks,
            'currentRank' => $currentRank,
            'priorities' => self::PRIORITIES,
            'errors' => $errors,
            'old' => $old,
            'csrf' => $this->csrfToken(),
        ];
    }

    /** Données filtrées pour l'export CSV ou PDF. */
    public function adminExportData(): array
    {
        $filters = [
            'statut_id' => (int) ($_GET['statut'] ?? 0),
            'categorie_id' => (int) ($_GET['categorie'] ?? 0),
            'priorite' => (string) ($_GET['priorite'] ?? ''),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];
        $sort = (string) ($_GET['sort'] ?? 'recent');
        return [
            'signalements' => $this->getSignalements($filters, $sort, 1000, 0),
            'compteurs' => $this->countByStatut(),
            'filters' => $filters,
        ];
    }
}
