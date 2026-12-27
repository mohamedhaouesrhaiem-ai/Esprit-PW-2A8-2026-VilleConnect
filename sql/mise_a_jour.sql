-- Mise à jour VilleConnect : à importer dans phpMyAdmin après chaque nouvelle version.
-- Elle n'efface rien : les comptes, réservations et réclamations restent.
USE villeconnect;
SET NAMES utf8mb4;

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

INSERT IGNORE INTO Coupon (code, reduction, commerce_id, date_expiration, utilise, date_utilisation, lot) VALUES
('TEST-2345', 15, NULL, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 0, NULL, '20260101000000'),
('TEST-USED', 10, NULL, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 1, NOW(), '20260101000000'),
('TEST-EXPR', 20, NULL, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 0, NULL, '20260101000000');

-- Ezzeddine conduit le trajet Tunis -> Ariana (à la place de l'administrateur).
-- Si un compte Ezzeddine existe déjà, c'est lui qui est utilisé ; sinon un compte de test est créé (mot de passe : Admin123!).
INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role_id)
SELECT 'Missaoui', 'Ezzeddine', 'ezzeddine@example.com', '$2y$10$qMY7bIcLY6hvMn5OG5JW.OZ9t8nUsutcWGUGhQwErZTRRYzZz4uSi', 3 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM utilisateur WHERE prenom LIKE 'ez%eddine%' OR nom LIKE 'ez%eddine%');

UPDATE Trajet SET conducteur_id = (SELECT MIN(id) FROM utilisateur WHERE prenom LIKE 'ez%eddine%' OR nom LIKE 'ez%eddine%')
WHERE depart = 'Tunis' AND arrivee = 'Ariana' AND conducteur_id = 1;

-- Tentatives de connexion (5 échecs en 10 minutes = attente)
CREATE TABLE IF NOT EXISTS tentative_connexion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    date_tentative DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (email, date_tentative)
);

-- Espace commerçant : chaque commerce peut avoir un propriétaire (syntaxe MariaDB, la base de XAMPP)
ALTER TABLE Commerce ADD COLUMN IF NOT EXISTS proprietaire_id INT NULL;
ALTER TABLE Commerce ADD FOREIGN KEY IF NOT EXISTS fk_commerce_proprietaire (proprietaire_id) REFERENCES utilisateur(id) ON DELETE SET NULL;
UPDATE Commerce SET proprietaire_id = (SELECT id FROM utilisateur WHERE email = 'eya@example.com')
WHERE nom = 'Boulangerie El Baraka' AND proprietaire_id IS NULL;

-- Photo des événements
ALTER TABLE Evenement ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL;

-- Fidélité : un produit gratuit offert à la 13e visite de Commerces & offres.
-- N'efface rien, peut être importé plusieurs fois.
CREATE TABLE IF NOT EXISTS ProduitCadeau (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commerce_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    UNIQUE (commerce_id, nom),
    FOREIGN KEY (commerce_id) REFERENCES Commerce(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS FideliteVisite (
    user_id INT PRIMARY KEY,
    visites INT UNSIGNED NOT NULL DEFAULT 0,
    derniere_visite DATETIME NULL,
    produit_id INT NULL,
    code CHAR(8) NULL UNIQUE,
    date_choix DATETIME NULL,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES ProduitCadeau(id) ON DELETE SET NULL
);

INSERT IGNORE INTO ProduitCadeau (commerce_id, nom)
SELECT id, 'Un croissant' FROM Commerce WHERE nom = 'Boulangerie El Baraka';
INSERT IGNORE INTO ProduitCadeau (commerce_id, nom)
SELECT id, 'Un café' FROM Commerce WHERE nom = 'Café Les Jasmins';
INSERT IGNORE INTO ProduitCadeau (commerce_id, nom)
SELECT id, 'Un accessoire au choix' FROM Commerce WHERE nom = 'Boutique Dar Mode';
INSERT IGNORE INTO ProduitCadeau (commerce_id, nom)
SELECT id, 'Un échantillon de soin' FROM Commerce WHERE nom = 'Pharmacie du Lac';
