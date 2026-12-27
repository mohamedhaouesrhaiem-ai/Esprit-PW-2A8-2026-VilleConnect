-- Migration du module Événements (à lancer UNE SEULE FOIS si vous avez déjà importé l'ancienne base).
-- Sinon, réimportez simplement database_complet.sql (nouvelle base complète).
USE villeconnect;

ALTER TABLE Lieu ADD COLUMN latitude DECIMAL(9,6) NOT NULL DEFAULT 36.806500;
ALTER TABLE Lieu ADD COLUMN longitude DECIMAL(9,6) NOT NULL DEFAULT 10.181500;
ALTER TABLE Evenement ADD COLUMN prix DECIMAL(8,2) NOT NULL DEFAULT 0;
