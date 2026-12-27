-- ============================================================
-- VilleConnect : base complète (tous les modules), à importer en une seule fois.
-- Ordre : Événements, Utilisateurs, Signalements, Commerces, Trajets, Réclamations, Réservations.
-- ============================================================

-- ------------------------------------------------------------
-- database.sql
-- ------------------------------------------------------------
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


-- ------------------------------------------------------------
-- utilisateurs/database/villeconnect.sql
-- ------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS villeconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE villeconnect;

CREATE TABLE IF NOT EXISTS role (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    statut ENUM('actif', 'bloque') NOT NULL DEFAULT 'actif',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES role(id)
);

CREATE TABLE IF NOT EXISTS profil (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    telephone VARCHAR(20) DEFAULT NULL,
    adresse VARCHAR(255) DEFAULT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

-- Mot de passe oublié : liens de réinitialisation (valables 1 heure, usage unique)
CREATE TABLE IF NOT EXISTS reinitialisation_mdp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

INSERT IGNORE INTO role (id, nom) VALUES (1, 'Administrateur'), (2, 'Commerçant'), (3, 'Citoyen');

INSERT IGNORE INTO utilisateur (id, nom, prenom, email, mot_de_passe, role_id)
VALUES (1, 'Admin', 'VilleConnect', 'admin@villeconnect.tn', '$2y$10$qMY7bIcLY6hvMn5OG5JW.OZ9t8nUsutcWGUGhQwErZTRRYzZz4uSi', 1);

INSERT IGNORE INTO profil (user_id) VALUES (1);


-- ------------------------------------------------------------
-- database_adem.sql
-- ------------------------------------------------------------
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


-- ------------------------------------------------------------
-- database_eya.sql
-- ------------------------------------------------------------
-- Module Commerces & offres locales (Eya Ben Said)
-- A importer APRES database.sql (qui cree la base villeconnect).
USE villeconnect;

DROP TABLE IF EXISTS Offre, Commerce, CategorieCommerce;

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


-- ------------------------------------------------------------
-- database_ines.sql
-- ------------------------------------------------------------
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


-- ------------------------------------------------------------
-- database_reclamation.sql
-- ------------------------------------------------------------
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


-- ---------- database_reservations.sql ----------
-- Module Réservations (lieux : sport, restaurants, loisirs) intégré dans la base villeconnect
-- Version finale : statuts (en attente / confirmée / refusée / annulée), horaires par établissement,
-- fermetures exceptionnelles. Les comptes sont ceux du module Utilisateurs (table utilisateur).
-- ATTENTION : supprime puis recrée les tables du module (données de démonstration).
USE villeconnect;
SET NAMES utf8mb4;

DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS venue_closures;
DROP TABLE IF EXISTS venue_schedules;
DROP TABLE IF EXISTS venues;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE
);

-- slot_capacity est conservée pour la compatibilité mais N'EST PLUS utilisée (capacité illimitée).
CREATE TABLE venues (
 id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NOT NULL, name VARCHAR(150) NOT NULL,
 description TEXT, address VARCHAR(255) NOT NULL, city VARCHAR(80) NOT NULL,
 icon VARCHAR(12) DEFAULT '✦', price_label VARCHAR(60) DEFAULT 'Prix sur demande',
 opening_hours VARCHAR(120) DEFAULT 'Horaires à confirmer', opening_slots VARCHAR(255) DEFAULT '09:00,10:00,11:00,12:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00',
 slot_capacity INT NOT NULL DEFAULT 8, is_featured TINYINT(1) NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Horaires de la semaine : 1 ligne par jour (1 = lundi ... 7 = dimanche). is_open = 0 -> jour de repos.
CREATE TABLE venue_schedules (
 id INT AUTO_INCREMENT PRIMARY KEY, venue_id INT NOT NULL, day_of_week TINYINT NOT NULL,
 is_open TINYINT(1) NOT NULL DEFAULT 1, open_time TIME NOT NULL, close_time TIME NOT NULL,
 UNIQUE KEY uniq_venue_day (venue_id, day_of_week),
 FOREIGN KEY (venue_id) REFERENCES venues(id)
);

-- Fermetures exceptionnelles (jours fériés, travaux...).
CREATE TABLE venue_closures (
 id INT AUTO_INCREMENT PRIMARY KEY, venue_id INT NOT NULL, closure_date DATE NOT NULL,
 reason VARCHAR(150) DEFAULT '',
 UNIQUE KEY uniq_venue_date (venue_id, closure_date),
 FOREIGN KEY (venue_id) REFERENCES venues(id)
);

-- Statuts : pending (en attente), confirmed (confirmée), rejected (refusée), cancelled (annulée par l'utilisateur).
-- user_id = le citoyen connecté (table utilisateur du module Utilisateurs).
CREATE TABLE bookings (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, venue_id INT NOT NULL, customer_name VARCHAR(120) NOT NULL,
 customer_email VARCHAR(160) NOT NULL, customer_phone VARCHAR(30), booking_date DATETIME NOT NULL,
 people INT NOT NULL DEFAULT 1, notes TEXT, status ENUM('pending','confirmed','rejected','cancelled') NOT NULL DEFAULT 'pending',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE, FOREIGN KEY (venue_id) REFERENCES venues(id),
 INDEX idx_venue_slot(venue_id,booking_date,status), INDEX idx_email(customer_email), INDEX idx_user(user_id)
);

-- Validation automatique par la base : refuse une réservation si l'établissement est fermé
-- (fermeture exceptionnelle, jour de repos ou heure hors ouverture). Aucune limite de capacité.
DELIMITER $$
CREATE TRIGGER check_booking_schedule BEFORE INSERT ON bookings
FOR EACH ROW
BEGIN
 DECLARE nb INT;

 SELECT COUNT(*) INTO nb FROM venue_closures
 WHERE venue_id = NEW.venue_id AND closure_date = DATE(NEW.booking_date);
 IF nb > 0 THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Etablissement ferme a cette date';
 END IF;

 SELECT COUNT(*) INTO nb FROM venue_schedules
 WHERE venue_id = NEW.venue_id AND day_of_week = WEEKDAY(NEW.booking_date) + 1 AND is_open = 1
 AND TIME(NEW.booking_date) >= open_time AND TIME(NEW.booking_date) < close_time;
 IF nb = 0 THEN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Etablissement ferme a ce jour ou a cette heure';
 END IF;
END$$
DELIMITER ;

INSERT INTO categories(name) VALUES ('Sport'),('Restaurant'),('Loisir'),('Bien-être');

INSERT INTO venues(category_id,name,description,address,city,icon,price_label,opening_hours,opening_slots,slot_capacity,is_featured) SELECT id,'Arena Five','Terrain de football à 5 : réservez votre session entre amis.','Zone sportive, avenue principale','Hammam Lif','⚽','À partir de 60 DT / heure','Tous les jours · 09:00–23:00','09:00,10:00,11:00,12:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00,21:00,22:00',2,1 FROM categories WHERE name='Sport';
INSERT INTO venues(category_id,name,description,address,city,icon,price_label,opening_hours,opening_slots,slot_capacity,is_featured) SELECT id,'Fit House Gym','Salle de sport pour vos séances, avec équipements cardio et musculation.','Rue des Sports','Hammam Lif','🏋️','Séance à partir de 10 DT','Tous les jours · 07:00–22:00','07:00,08:00,09:00,10:00,11:00,12:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00,21:00',10,1 FROM categories WHERE name='Sport';
INSERT INTO venues(category_id,name,description,address,city,icon,price_label,opening_hours,opening_slots,slot_capacity,is_featured) SELECT id,'Le Jasmin','Cuisine locale et tables accueillantes : réservez votre table.','Centre-ville','Hammam Lif','🍽️','Menu à partir de 25 DT','Tous les jours · 12:00–23:00','12:00,12:30,13:00,13:30,14:00,19:00,19:30,20:00,20:30,21:00,21:30',12,1 FROM categories WHERE name='Restaurant';
INSERT INTO venues(category_id,name,description,address,city,icon,price_label,opening_hours,opening_slots,slot_capacity,is_featured) SELECT id,'Padel Club','Réservez un court et profitez d’une partie de padel.','Complexe sportif','Hammam Lif','🎾','Court à partir de 40 DT','Tous les jours · 08:00–22:00','08:00,09:00,10:00,11:00,12:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00,21:00',2,0 FROM categories WHERE name='Sport';
INSERT INTO venues(category_id,name,description,address,city,icon,price_label,opening_hours,opening_slots,slot_capacity,is_featured) SELECT id,'Bowling City','Une sortie loisirs à réserver pour vos amis ou votre famille.','Centre de loisirs','Ben Arous','🎳','À partir de 15 DT','Mardi–Dimanche · 10:00–22:00','10:00,11:00,12:00,13:00,14:00,15:00,16:00,17:00,18:00,19:00,20:00,21:00',6,0 FROM categories WHERE name='Loisir';

-- Horaires de démonstration : tous les jours, 7 lignes par établissement.
INSERT INTO venue_schedules(venue_id,day_of_week,is_open,open_time,close_time) SELECT v.id,d.n,1,'09:00:00','23:00:00' FROM venues v JOIN (SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d WHERE v.name='Arena Five';
INSERT INTO venue_schedules(venue_id,day_of_week,is_open,open_time,close_time) SELECT v.id,d.n,1,'07:00:00','22:00:00' FROM venues v JOIN (SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d WHERE v.name='Fit House Gym';
INSERT INTO venue_schedules(venue_id,day_of_week,is_open,open_time,close_time) SELECT v.id,d.n,1,'12:00:00','23:00:00' FROM venues v JOIN (SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d WHERE v.name='Le Jasmin';
INSERT INTO venue_schedules(venue_id,day_of_week,is_open,open_time,close_time) SELECT v.id,d.n,1,'08:00:00','22:00:00' FROM venues v JOIN (SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d WHERE v.name='Padel Club';
INSERT INTO venue_schedules(venue_id,day_of_week,is_open,open_time,close_time) SELECT v.id,d.n,1,'10:00:00','22:00:00' FROM venues v JOIN (SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d WHERE v.name='Bowling City';

-- Démo : Bowling City est fermé le lundi, Le Jasmin fermé le 25/12/2026.
UPDATE venue_schedules s JOIN venues v ON v.id = s.venue_id SET s.is_open = 0 WHERE v.name = 'Bowling City' AND s.day_of_week = 1;
INSERT INTO venue_closures(venue_id,closure_date,reason) SELECT id,'2026-12-25','Fermeture exceptionnelle' FROM venues WHERE name='Le Jasmin';

-- Démo : deux réservations d'un citoyen de test (une en attente, une confirmée).
INSERT INTO bookings(user_id,venue_id,customer_name,customer_email,customer_phone,booking_date,people,notes,status)
SELECT u.id, v.id, CONCAT(u.prenom,' ',u.nom), u.email, '+216 22 000 111', '2027-01-10 10:00:00', 6, 'Match entre amis', 'pending'
FROM utilisateur u, venues v WHERE u.email = 'ines@example.com' AND v.name = 'Arena Five';
INSERT INTO bookings(user_id,venue_id,customer_name,customer_email,customer_phone,booking_date,people,notes,status)
SELECT u.id, v.id, CONCAT(u.prenom,' ',u.nom), u.email, '', '2027-01-15 20:00:00', 4, '', 'confirmed'
FROM utilisateur u, venues v WHERE u.email = 'ines@example.com' AND v.name = 'Le Jasmin';


-- ------------------------------------------------------------
-- mise_a_jour.sql (coupons + conducteur Ezzeddine)
-- ------------------------------------------------------------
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

-- Métiers avancés du module Trajets.
-- Ces tables se créent toutes seules à la première visite (includes/mobilite_metier.php).

-- Carte d'embarquement : un code par réservation, validé par le conducteur au départ
CREATE TABLE IF NOT EXISTS Embarquement (
    reservation_id INT PRIMARY KEY,
    code CHAR(6) NOT NULL UNIQUE,
    valide TINYINT(1) NOT NULL DEFAULT 0,
    date_validation DATETIME NULL,
    FOREIGN KEY (reservation_id) REFERENCES Reservation(id) ON DELETE CASCADE
);

-- Avis du passager sur le conducteur : un seul par réservation
CREATE TABLE IF NOT EXISTS AvisTrajet (
    reservation_id INT PRIMARY KEY,
    note TINYINT UNSIGNED NOT NULL,
    commentaire VARCHAR(300) NOT NULL DEFAULT '',
    date_avis DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES Reservation(id) ON DELETE CASCADE
);

-- Liste d'attente d'un trajet complet
CREATE TABLE IF NOT EXISTS AttenteTrajet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trajet_id INT NOT NULL,
    passager_id INT NOT NULL,
    nb_places TINYINT UNSIGNED NOT NULL DEFAULT 1,
    date_demande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (trajet_id, passager_id),
    FOREIGN KEY (trajet_id) REFERENCES Trajet(id) ON DELETE CASCADE,
    FOREIGN KEY (passager_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

-- Alerte : prévenir l'utilisateur quand un trajet est publié sur cet itinéraire
CREATE TABLE IF NOT EXISTS AlerteTrajet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    depart VARCHAR(100) NOT NULL,
    arrivee VARCHAR(100) NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (utilisateur_id, depart, arrivee),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS NotificationTrajet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    lien VARCHAR(150) NOT NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    date_notification DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);

SET time_zone = '+01:00';

SET @ines = (SELECT id FROM utilisateur WHERE email = 'ines@example.com');
SET @adem = (SELECT id FROM utilisateur WHERE email = 'adem@example.com');
SET @mohamed = (SELECT id FROM utilisateur WHERE email = 'mohamed@example.com');
SET @eya = (SELECT id FROM utilisateur WHERE email = 'eya@example.com');

-- 1) Trajet d'Ines dans 1 heure : Adem présente sa carte d'embarquement (code DEMO22)
INSERT INTO Trajet (conducteur_id, depart, arrivee, date_depart, places, prix) VALUES (@ines, 'Lac 1', 'La Marsa', DATE_ADD(NOW(), INTERVAL 1 HOUR), 3, 1.50);
SET @t = LAST_INSERT_ID();
INSERT INTO Reservation (trajet_id, passager_id, nb_places) VALUES (@t, @adem, 1);
INSERT IGNORE INTO Embarquement (reservation_id, code) VALUES (LAST_INSERT_ID(), 'DEMO22');

-- 2) Trajet complet : Eya peut entrer dans la liste d'attente
INSERT INTO Trajet (conducteur_id, depart, arrivee, date_depart, places, prix) VALUES (@ines, 'Ariana', 'Sidi Bou Saïd', DATE_ADD(NOW(), INTERVAL 3 DAY), 1, 2.00);
SET @t = LAST_INSERT_ID();
INSERT INTO Reservation (trajet_id, passager_id, nb_places) VALUES (@t, @adem, 1);

-- 3) Trajet terminé : Mohamed a donné un avis, Adem peut donner le sien
INSERT INTO Trajet (conducteur_id, depart, arrivee, date_depart, places, prix) VALUES (@ines, 'Tunis', 'Sousse', DATE_SUB(NOW(), INTERVAL 2 DAY), 3, 12.00);
SET @t = LAST_INSERT_ID();
INSERT INTO Reservation (trajet_id, passager_id, nb_places) VALUES (@t, @mohamed, 1);
SET @r = LAST_INSERT_ID();
INSERT INTO Embarquement (reservation_id, code, valide, date_validation) VALUES (@r, UPPER(SUBSTRING(MD5(RAND()), 1, 6)), 1, DATE_SUB(NOW(), INTERVAL 2 DAY));
INSERT INTO AvisTrajet (reservation_id, note, commentaire) VALUES (@r, 5, 'Conductrice ponctuelle, trajet agréable.');
INSERT INTO Reservation (trajet_id, passager_id, nb_places) VALUES (@t, @adem, 1);
INSERT INTO Embarquement (reservation_id, code, valide, date_validation) VALUES (LAST_INSERT_ID(), UPPER(SUBSTRING(MD5(RAND()), 1, 6)), 1, DATE_SUB(NOW(), INTERVAL 2 DAY));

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
