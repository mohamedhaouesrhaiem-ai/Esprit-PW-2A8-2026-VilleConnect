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
