<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Coupon.php';

class CouponC {
    // 32 caractères sans 0/O/1/I pour éviter les confusions sur un coupon imprimé.
    const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const MAX_PAR_LOT = 500;
    // Anti-devinette : au maximum 5 codes inconnus par session sur 10 minutes.
    const MAX_ECHECS = 5;
    const FENETRE_ECHECS = 600;

    // Expression SQL du statut (disponible / utilise / expire), réutilisée partout.
    const SQL_STATUT = "CASE WHEN c.utilise = 1 THEN 'utilise'
                             WHEN c.date_expiration < CURDATE() THEN 'expire'
                             ELSE 'disponible' END";

    // La table Coupon n'est pas dans tous les fichiers SQL : on la crée si elle manque.
    function __construct() {
        config::getConnexion()->exec("CREATE TABLE IF NOT EXISTS Coupon (
                id INT AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(20) NOT NULL UNIQUE,
                reduction TINYINT UNSIGNED NOT NULL,
                gain_dt TINYINT UNSIGNED NULL DEFAULT NULL,
                commerce_id INT NULL,
                date_expiration DATE NOT NULL,
                utilise TINYINT(1) NOT NULL DEFAULT 0,
                date_utilisation DATETIME NULL,
                lot CHAR(14) NOT NULL,
                date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (commerce_id) REFERENCES Commerce(id) ON DELETE CASCADE
            )");
    }

    /* ---------- Codes ---------- */

    // Génère un code aléatoire de la forme XXXX-XXXX.
    function generateCode() {
        $alphabet = self::ALPHABET;
        $max = strlen($alphabet) - 1;
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) { $code .= '-'; }
            $code .= $alphabet[random_int(0, $max)];
        }
        return $code;
    }

    // Saisie client -> format canonique XXXX-XXXX, ou null si le format est invalide.
    function normalizeCode($raw) {
        if (!is_string($raw)) { return null; }
        $clean = preg_replace('/[^A-Z0-9]/', '', strtoupper($raw));
        if (strlen($clean) !== 8) { return null; }
        return substr($clean, 0, 4) . '-' . substr($clean, 4);
    }

    /* ---------- Front Office : vérification ---------- */

    private function nbEchecsRecents() {
        $now = time();
        $liste = $_SESSION['coupon_echecs'] ?? [];
        $liste = array_values(array_filter($liste, function ($t) use ($now) {
            return ($now - $t) < self::FENETRE_ECHECS;
        }));
        $_SESSION['coupon_echecs'] = $liste;
        return count($liste);
    }

    private function noterEchec() {
        $_SESSION['coupon_echecs'][] = time();
    }

    // Vérifie un code saisi sur le site et, s'il est bon, le marque comme utilisé (usage unique).
    // Retourne un tableau prêt à être encodé en JSON.
    function verifier($raw) {
        if ($this->nbEchecsRecents() >= self::MAX_ECHECS) {
            return ['ok' => false, 'raison' => 'bloque',
                'message' => "Trop de tentatives incorrectes. Réessayez dans quelques minutes."];
        }

        $code = $this->normalizeCode($raw);
        if ($code === null) {
            $this->noterEchec();
            return ['ok' => false, 'raison' => 'format',
                'message' => "Code invalide : un code se compose de 8 caractères (ex. ABCD-2345)."];
        }

        $db = config::getConnexion();

        // The first valid use draws and stores the prize atomically with the single-use claim.
        $gain = random_int(10, 100);
        $up = $db->prepare("UPDATE Coupon SET utilise = 1, gain_dt = ?, date_utilisation = NOW()
                            WHERE code = ? AND utilise = 0 AND date_expiration >= CURDATE()");
        $up->execute([$gain, $code]);
        $gagne = ($up->rowCount() === 1);

        $q = $db->prepare("SELECT c.*, co.nom AS commerce_nom
                           FROM Coupon c LEFT JOIN Commerce co ON c.commerce_id = co.id
                           WHERE c.code = ?");
        $q->execute([$code]);
        $c = $q->fetch();

        if (!$c) {
            $this->noterEchec();
            return ['ok' => false, 'raison' => 'inconnu',
                'message' => "Ce code n'existe pas. Vérifiez votre coupon et réessayez."];
        }

        $exp = date('d/m/Y', strtotime($c['date_expiration']));
        $success = ['ok' => true, 'code' => $c['code'], 'gain_dt' => (int)$c['gain_dt'],
            'commerce' => $c['commerce_nom'], 'expiration' => $exp,
            'date_utilisation' => date('d/m/Y H:i', strtotime($c['date_utilisation'])),
            'message' => "La roulette a déterminé votre gain !"];

        if ($gagne) {
            $_SESSION['coupon_valides'][$c['code']] = $success;
            return $success;
        }
        if ((int)$c['utilise'] === 1) {
            $previous = $_SESSION['coupon_valides'][$c['code']] ?? null;
            if (is_array($previous) && !empty($previous['gain_dt'])) {
                $success['rejeu'] = true;
                return $success;
            }
            return ['ok' => false, 'raison' => 'utilise',
                'message' => "Ce coupon a déjà été utilisé" .
                    ($c['date_utilisation'] ? " le " . date('d/m/Y à H:i', strtotime($c['date_utilisation'])) : "") . "."];
        }
        return ['ok' => false, 'raison' => 'expire',
            'message' => "Ce coupon a expiré le $exp."];
    }

    /* ---------- Back Office ---------- */

    function today() {
        return config::getConnexion()->query("SELECT CURDATE()")->fetchColumn();
    }

    function getCommerces() {
        return config::getConnexion()->query("SELECT id, nom FROM Commerce ORDER BY nom")->fetchAll();
    }

    // $statut : '' | disponible | utilise | expire ; $lot : '' ou un identifiant de lot.
    function getCoupons($statut = '', $lot = '') {
        $sql = "SELECT c.*, co.nom AS commerce_nom, " . self::SQL_STATUT . " AS statut
                FROM Coupon c LEFT JOIN Commerce co ON c.commerce_id = co.id WHERE 1 = 1";
        $params = [];
        if (in_array($statut, ['disponible', 'utilise', 'expire'], true)) {
            $sql .= " AND " . self::SQL_STATUT . " = ?";
            $params[] = $statut;
        }
        if ($lot !== '') { $sql .= " AND c.lot = ?"; $params[] = $lot; }
        $sql .= " ORDER BY c.id DESC";
        $q = config::getConnexion()->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }

    function getLots() {
        return config::getConnexion()->query(
            "SELECT lot, COUNT(*) AS total, MIN(date_creation) AS cree_le
             FROM Coupon GROUP BY lot ORDER BY lot DESC")->fetchAll();
    }

    function getStats() {
        $row = config::getConnexion()->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(c.utilise = 0 AND c.date_expiration >= CURDATE()), 0) AS disponibles,
                    COALESCE(SUM(c.utilise = 1), 0) AS utilises,
                    COALESCE(SUM(c.utilise = 0 AND c.date_expiration < CURDATE()), 0) AS expires
             FROM Coupon c")->fetch();
        return array_map('intval', $row);
    }

    function deleteCoupon($id) {
        config::getConnexion()->prepare("DELETE FROM Coupon WHERE id = ?")->execute([$id]);
    }

    // Contrôle de saisie du formulaire de génération. Retourne [erreurs, données nettoyées].
    function validateGeneration($in) {
        $errors = [];
        $quantite = filter_var($in['quantite'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => self::MAX_PAR_LOT]]);
        $date = trim($in['date_expiration'] ?? '');
        $commerceBrut = trim($in['commerce_id'] ?? '');

        if ($quantite === false) { $errors[] = "La quantité doit être un nombre entre 1 et " . self::MAX_PAR_LOT . "."; }
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $errors[] = "Date d'expiration invalide.";
        } elseif ($date < $this->today()) {
            $errors[] = "La date d'expiration ne peut pas être dans le passé.";
        }

        $commerce_id = null;
        if ($commerceBrut !== '') {
            $commerce_id = filter_var($commerceBrut, FILTER_VALIDATE_INT);
            $ids = array_map('intval', array_column($this->getCommerces(), 'id'));
            if ($commerce_id === false || !in_array($commerce_id, $ids, true)) {
                $errors[] = "Commerce invalide.";
                $commerce_id = null;
            }
        }

        return [$errors, ['quantite' => $quantite,
                          'date_expiration' => $date, 'commerce_id' => $commerce_id]];
    }

    // Crée $data['quantite'] coupons uniques dans un même lot. Retourne l'identifiant du lot.
    function generateBatch($data) {
        $db = config::getConnexion();
        $lot = date('YmdHis');
        $stmt = $db->prepare("INSERT INTO Coupon (code, reduction, commerce_id, date_expiration, lot)
                              VALUES (?, ?, ?, ?, ?)");
        $db->beginTransaction();
        try {
            $crees = 0;
            $essais = 0;
            while ($crees < $data['quantite']) {
                if (++$essais > $data['quantite'] * 20 + 100) {
                    throw new RuntimeException("Impossible de générer assez de codes uniques.");
                }
                $coupon = new Coupon($this->generateCode(), 0, $data['commerce_id'], $data['date_expiration'], $lot);
                try {
                    $stmt->execute([$coupon->getCode(), $coupon->getReduction(), $coupon->getCommerceId(),
                                    $coupon->getDateExpiration(), $coupon->getLot()]);
                    $crees++;
                } catch (PDOException $e) {
                    // 1062 = code déjà existant : on en tire un autre. Toute autre erreur est remontée.
                    if ((int)($e->errorInfo[1] ?? 0) !== 1062) { throw $e; }
                }
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            throw $e;
        }
        return $lot;
    }
}
