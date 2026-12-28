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
