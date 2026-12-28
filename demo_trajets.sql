-- Données de démonstration du module Trajets : à importer juste avant la validation.
-- N'efface rien. Les dates partent de l'heure de l'import.
USE villeconnect;
SET NAMES utf8mb4;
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
