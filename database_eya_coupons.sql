-- Migration : ajoute uniquement la table Coupon (sans toucher aux commerces/offres existants).
-- A importer apres database.sql et database_eya.sql, sur la base villeconnect.
USE villeconnect;

CREATE TABLE IF NOT EXISTS Coupon (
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
);

-- Coupons de test : TEST-2345 (valide), TEST-USED (deja utilise), TEST-EXPR (expire).
INSERT IGNORE INTO Coupon (code, reduction, commerce_id, date_expiration, utilise, date_utilisation, lot) VALUES
('TEST-2345', 15, NULL, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 0, NULL, '20260101000000'),
('TEST-USED', 10, NULL, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 1, NOW(), '20260101000000'),
('TEST-EXPR', 20, NULL, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 0, NULL, '20260101000000');
