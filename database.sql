DROP DATABASE IF EXISTS villeconnect;
CREATE DATABASE villeconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE villeconnect;

CREATE TABLE Lieu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    ville VARCHAR(100) NOT NULL,
    capacite INT NOT NULL DEFAULT 100,
    latitude DECIMAL(9,6) NOT NULL,
    longitude DECIMAL(9,6) NOT NULL
);

CREATE TABLE Evenement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    description TEXT,
    date_evenement DATETIME NOT NULL,
    capacite INT NOT NULL DEFAULT 50,
    prix DECIMAL(8,2) NOT NULL DEFAULT 0,
    lieu_id INT NOT NULL,
    image VARCHAR(255) NULL,
    FOREIGN KEY (lieu_id) REFERENCES Lieu(id) ON DELETE RESTRICT
);

CREATE TABLE Inscription (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evenement_id INT NOT NULL,
    nom_participant VARCHAR(255) NOT NULL,
    email_participant VARCHAR(255) NOT NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'confirme',
    date_inscription TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_participant (evenement_id, email_participant),
    FOREIGN KEY (evenement_id) REFERENCES Evenement(id) ON DELETE CASCADE
);

INSERT INTO Lieu (nom, adresse, ville, capacite, latitude, longitude) VALUES
('Salle des Fêtes', 'Avenue Habib Bourguiba', 'Sousse', 200, 35.825600, 10.636900),
('Théâtre Municipal', 'Avenue Habib Bourguiba', 'Tunis', 400, 36.799500, 10.180700),
('Espace Culturel', 'Centre Ville', 'Ariana', 80, 36.862500, 10.195600);

INSERT INTO Evenement (titre, description, date_evenement, capacite, prix, lieu_id) VALUES
('Journée du patrimoine', 'Visite guidée des monuments historiques de la ville.', '2026-11-01 10:00:00', 100, 0, 1),
('Atelier recyclage et environnement', 'Apprenez à trier et à réutiliser vos déchets du quotidien.', '2027-01-15 10:00:00', 30, 0, 3),
('Atelier photo urbaine', 'Sortie photo dans les rues du centre-ville avec un photographe.', '2027-01-22 15:00:00', 3, 25, 3),
('Festival de musique de la ville', 'Concerts de groupes locaux.', '2027-02-05 19:00:00', 300, 15.5, 2),
('Marché de Noël solidaire', 'Stands d''associations et d''artisans locaux.', '2027-02-12 14:00:00', 150, 5, 1);

INSERT INTO Inscription (evenement_id, nom_participant, email_participant) VALUES
(1, 'Sana Trabelsi', 'sana@example.com'),
(1, 'Karim Ben Ali', 'karim@example.com'),
(2, 'Sana Trabelsi', 'sana@example.com'),
(3, 'Sana Trabelsi', 'sana@example.com'),
(3, 'Karim Ben Ali', 'karim@example.com'),
(3, 'Ines Missaoui', 'ines@example.com'),
(4, 'Karim Ben Ali', 'karim@example.com');

INSERT INTO Inscription (evenement_id, nom_participant, email_participant, statut) VALUES
(3, 'Amine Gharbi', 'amine@example.com', 'attente');
