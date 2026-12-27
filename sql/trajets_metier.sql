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
