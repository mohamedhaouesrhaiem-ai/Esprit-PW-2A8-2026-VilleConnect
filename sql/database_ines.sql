-- Module Mobilité douce & trajets (Ines Missaoui)
-- À importer APRÈS villeconnect.sql : utilise la table utilisateur du module de Mohamed Jaafer.
USE villeconnect;
SET NAMES utf8mb4;

-- Utilisateurs de test (mot de passe : Admin123!, rôle 3 = Citoyen)
INSERT IGNORE INTO utilisateur (nom, prenom, email, mot_de_passe, role_id) VALUES
('Missaoui', 'Ines', 'ines@example.com', '$2y$10$qMY7bIcLY6hvMn5OG5JW.OZ9t8nUsutcWGUGhQwErZTRRYzZz4uSi', 3),
('Houes Rhaiem', 'Mohamed', 'mohamed@example.com', '$2y$10$qMY7bIcLY6hvMn5OG5JW.OZ9t8nUsutcWGUGhQwErZTRRYzZz4uSi', 3),
('Touati', 'Adem', 'adem@example.com', '$2y$10$qMY7bIcLY6hvMn5OG5JW.OZ9t8nUsutcWGUGhQwErZTRRYzZz4uSi', 3),
('Ben Said', 'Eya', 'eya@example.com', '$2y$10$qMY7bIcLY6hvMn5OG5JW.OZ9t8nUsutcWGUGhQwErZTRRYzZz4uSi', 2);

DROP TABLE IF EXISTS Reservation;
DROP TABLE IF EXISTS Trajet;

CREATE TABLE Trajet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conducteur_id INT NOT NULL,
    depart VARCHAR(100) NOT NULL,
    arrivee VARCHAR(100) NOT NULL,
    date_depart DATETIME NOT NULL,
    places TINYINT UNSIGNED NOT NULL,
    prix DECIMAL(6,2) NOT NULL DEFAULT 0,
    statut ENUM('actif','annule') NOT NULL DEFAULT 'actif',
    FOREIGN KEY (conducteur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE Reservation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trajet_id INT NOT NULL,
    passager_id INT NOT NULL,
    nb_places TINYINT UNSIGNED NOT NULL DEFAULT 1,
    statut ENUM('confirmee','annulee') NOT NULL DEFAULT 'confirmee',
    date_reservation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trajet_id) REFERENCES Trajet(id) ON DELETE CASCADE,
    FOREIGN KEY (passager_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

INSERT INTO Trajet (conducteur_id, depart, arrivee, date_depart, places, prix) VALUES
(1, 'Tunis', 'Ariana', '2027-01-10 08:00:00', 3, 2.50),
(2, 'Ariana', 'La Marsa', '2027-01-11 17:30:00', 2, 3.00),
(1, 'Tunis', 'Sousse', '2027-01-15 07:15:00', 4, 12.00);
