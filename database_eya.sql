-- Module Commerces & offres locales + coupons (Eya Ben Said)
-- A importer APRES database.sql (qui cree la base villeconnect).
USE villeconnect;

DROP TABLE IF EXISTS Coupon, Offre, Commerce, CategorieCommerce;

CREATE TABLE CategorieCommerce (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL
);

CREATE TABLE Commerce (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    adresse VARCHAR(255) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    categorie_id INT NOT NULL,
    FOREIGN KEY (categorie_id) REFERENCES CategorieCommerce(id)
);

CREATE TABLE Offre (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commerce_id INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT,
    reduction TINYINT UNSIGNED NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    FOREIGN KEY (commerce_id) REFERENCES Commerce(id) ON DELETE CASCADE
);

INSERT INTO CategorieCommerce (nom) VALUES
('Alimentation'), ('Café & Restaurant'), ('Mode & Vêtements'), ('Santé & Beauté'), ('Services');

INSERT INTO Commerce (nom, description, adresse, telephone, categorie_id) VALUES
('Boulangerie El Baraka', 'Pain frais et viennoiseries faits maison chaque matin.', 'Avenue Habib Bourguiba, Tunis', '71123456', 1),
('Café Les Jasmins', 'Café traditionnel avec terrasse au coeur de la médina.', 'Rue de la Liberté, Tunis', '71234567', 2),
('Boutique Dar Mode', 'Prêt-à-porter et accessoires de créateurs tunisiens.', 'Centre Ville, Ariana', '70345678', 3),
('Pharmacie du Lac', 'Conseils santé, parapharmacie et produits de beauté.', 'Les Berges du Lac, Tunis', '71456789', 4);

INSERT INTO Offre (commerce_id, titre, description, reduction, date_debut, date_fin) VALUES
(1, 'Viennoiseries du matin', '-20% sur toutes les viennoiseries avant 10h.', 20, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
(2, 'Happy hour', '-15% sur les boissons chaudes de 15h à 17h.', 15, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY)),
(3, 'Soldes de saison', '-30% sur la nouvelle collection.', 30, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 45 DAY));

-- Coupons physiques : le code imprime est saisi par le client sur le site.
-- commerce_id NULL = valable dans tous les commerces.
-- utilise passe a 1 des que le client verifie le code sur le site (usage unique).
CREATE TABLE Coupon (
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
INSERT INTO Coupon (code, reduction, commerce_id, date_expiration, utilise, date_utilisation, lot) VALUES
('TEST-2345', 15, NULL, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 0, NULL, '20260101000000'),
('TEST-USED', 10, NULL, DATE_ADD(CURDATE(), INTERVAL 60 DAY), 1, NOW(), '20260101000000'),
('TEST-EXPR', 20, NULL, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 0, NULL, '20260101000000');
