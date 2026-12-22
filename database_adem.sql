-- ============================================================
-- Module Signalements urbains (Adem Touatti)
-- Tables : CategorieSignalement, Statut, Signalement,
--          HistoriqueStatut, Soutien, NotificationSignalement
-- Prérequis : la base villeconnect et la table utilisateur (module Utilisateurs) existent déjà.
-- Ce script remplace la section "Signalements" de database_complet.sql
-- (il ne touche pas aux tables des autres modules).
-- ============================================================
USE villeconnect;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS NotificationSignalement, Soutien, HistoriqueStatut, Signalement, Statut, CategorieSignalement;

CREATE TABLE CategorieSignalement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE Statut (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL
);

CREATE TABLE Signalement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    adresse VARCHAR(255) DEFAULT NULL,
    latitude DECIMAL(10, 7) DEFAULT NULL,
    longitude DECIMAL(10, 7) DEFAULT NULL,
    priorite ENUM('Faible', 'Normale', 'Urgente') NOT NULL DEFAULT 'Normale',
    photo VARCHAR(255) DEFAULT NULL,
    reponse_admin TEXT DEFAULT NULL,
    date_reponse DATETIME DEFAULT NULL,
    categorie_id INT NOT NULL,
    statut_id INT NOT NULL,
    utilisateur_id INT NULL,
    date_signalement TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_resolution DATETIME DEFAULT NULL,
    FOREIGN KEY (categorie_id) REFERENCES CategorieSignalement(id),
    FOREIGN KEY (statut_id) REFERENCES Statut(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE HistoriqueStatut (
    id INT AUTO_INCREMENT PRIMARY KEY,
    signalement_id INT NOT NULL,
    ancien_statut_id INT NULL,
    nouveau_statut_id INT NOT NULL,
    modifie_par INT NULL,
    commentaire VARCHAR(255) DEFAULT NULL,
    date_changement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (signalement_id) REFERENCES Signalement(id) ON DELETE CASCADE,
    FOREIGN KEY (ancien_statut_id) REFERENCES Statut(id) ON DELETE SET NULL,
    FOREIGN KEY (nouveau_statut_id) REFERENCES Statut(id),
    FOREIGN KEY (modifie_par) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE TABLE Soutien (
    id INT AUTO_INCREMENT PRIMARY KEY,
    signalement_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    date_soutien TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_soutien (signalement_id, utilisateur_id),
    FOREIGN KEY (signalement_id) REFERENCES Signalement(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE NotificationSignalement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    signalement_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    est_lu TINYINT(1) NOT NULL DEFAULT 0,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    FOREIGN KEY (signalement_id) REFERENCES Signalement(id) ON DELETE CASCADE
);

INSERT INTO CategorieSignalement (nom) VALUES
('Voirie'),
('Éclairage'),
('Propreté'),
('Espaces verts');

INSERT INTO Statut (nom) VALUES
('En attente'),
('En cours'),
('Résolu');

-- Données d'exemple (compatibles même si aucun citoyen n'est encore inscrit)
INSERT INTO Signalement (titre, description, adresse, latitude, longitude, priorite, reponse_admin, date_reponse, categorie_id, statut_id, date_signalement, date_resolution) VALUES
('Lampadaire cassé', 'Le lampadaire face au lycée ne fonctionne plus depuis une semaine, la rue est très sombre le soir.', 'Rue de la Liberté, Tunis', 36.8002000, 10.1860000, 'Urgente', 'Équipe technique dépêchée sur place pour remplacer le câble.', DATE_SUB(NOW(), INTERVAL 10 DAY), 2, 2, DATE_SUB(NOW(), INTERVAL 12 DAY), NULL),
('Nid-de-poule dangereux', 'Trou profond sur la chaussée, risque important pour les cyclistes et deux-roues.', 'Avenue de Carthage, Tunis', 36.7949000, 10.1815000, 'Urgente', NULL, NULL, 1, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), NULL),
('Poubelles débordantes', 'Les bacs de collecte ne sont plus vidés régulièrement près du marché.', 'Place du marché, Ariana', 36.8625000, 10.1956000, 'Normale', 'Collecte effectuée et fréquence de passage renforcée.', DATE_SUB(NOW(), INTERVAL 20 DAY), 3, 3, DATE_SUB(NOW(), INTERVAL 23 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
('Arbre menaçant de tomber', 'Une grande branche est fissurée au-dessus du trottoir suite au vent.', 'Avenue Habib Bourguiba, Tunis', 36.7992000, 10.1803000, 'Faible', 'Élagage terminé par le service des espaces verts.', DATE_SUB(NOW(), INTERVAL 35 DAY), 4, 3, DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_SUB(NOW(), INTERVAL 35 DAY)),
('Éclairage public clignotant', 'Trois poteaux clignotent toute la nuit dans le quartier.', 'Cité Ennasr 2, Ariana', 36.8548000, 10.1632000, 'Normale', NULL, NULL, 2, 1, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL);

INSERT INTO HistoriqueStatut (signalement_id, ancien_statut_id, nouveau_statut_id, commentaire, date_changement) VALUES
(1, NULL, 1, 'Signalement créé', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(1, 1, 2, 'Prise en charge par le service éclairage', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(2, NULL, 1, 'Signalement créé', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, NULL, 1, 'Signalement créé', DATE_SUB(NOW(), INTERVAL 23 DAY)),
(3, 1, 2, 'Intervention planifiée', DATE_SUB(NOW(), INTERVAL 21 DAY)),
(3, 2, 3, 'Problème résolu', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(4, NULL, 1, 'Signalement créé', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(4, 1, 3, 'Élagage effectué', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(5, NULL, 1, 'Signalement créé', DATE_SUB(NOW(), INTERVAL 1 DAY));
