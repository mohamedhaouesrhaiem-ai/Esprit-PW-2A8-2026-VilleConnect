-- A importer sur une base déjà installée.
USE villeconnect;
SET NAMES utf8mb4;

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
