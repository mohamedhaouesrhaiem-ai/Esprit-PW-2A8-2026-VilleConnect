-- A importer UNE FOIS si la base villeconnect existe deja (ajoute la fonctionnalite "Mot de passe oublie").
USE villeconnect;

-- Mot de passe oublié : liens de réinitialisation (valables 1 heure, usage unique)
CREATE TABLE IF NOT EXISTS reinitialisation_mdp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
);
