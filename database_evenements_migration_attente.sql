USE villeconnect;

ALTER TABLE Inscription ADD COLUMN statut VARCHAR(20) NOT NULL DEFAULT 'confirme';
