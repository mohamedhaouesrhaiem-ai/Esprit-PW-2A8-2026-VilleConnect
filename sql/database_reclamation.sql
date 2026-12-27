USE villeconnect;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS Notification, ReponseReclamation, Reclamation;

CREATE TABLE Reclamation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    type VARCHAR(30) NOT NULL,
    sujet VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    fichier VARCHAR(255) NULL,
    statut VARCHAR(20) NOT NULL DEFAULT 'En attente',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE ReponseReclamation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reclamation_id INT NOT NULL,
    message TEXT NOT NULL,
    date_reponse TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reclamation_id) REFERENCES Reclamation(id) ON DELETE CASCADE
);

CREATE TABLE Notification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    destinataire VARCHAR(20) NOT NULL,
    utilisateur_id INT NOT NULL,
    reclamation_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    date_notification TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (reclamation_id) REFERENCES Reclamation(id) ON DELETE CASCADE
);

INSERT INTO Reclamation (utilisateur_id, type, sujet, description, statut) VALUES
(1, 'Commerce', 'Remise non appliquée', 'Le commerce affichait -30% mais la remise ne m''a pas été appliquée en caisse.', 'Traitée');

INSERT INTO ReponseReclamation (reclamation_id, message) VALUES
(1, 'Nous avons contacté le commerce : la remise vous sera appliquée lors de votre prochain passage.');

INSERT INTO Reclamation (utilisateur_id, type, sujet, description)
SELECT id, 'Trajet', 'Conducteur absent', 'J''ai réservé un trajet Tunis - Ariana et le conducteur ne s''est jamais présenté.'
FROM utilisateur WHERE email = 'ines@example.com';

INSERT INTO Notification (destinataire, utilisateur_id, reclamation_id, message)
SELECT 'admin', utilisateur_id, id, 'Nouvelle réclamation de Ines Missaoui : Conducteur absent'
FROM Reclamation WHERE sujet = 'Conducteur absent';
