<?php
class Reclamation {
    private $id;
    private $utilisateur_id;
    private $type;
    private $sujet;
    private $description;
    private $fichier;
    private $statut;
    private $date_creation;

    public function __construct($utilisateur_id, $type, $sujet, $description, $fichier) {
        $this->utilisateur_id = $utilisateur_id;
        $this->type = $type;
        $this->sujet = $sujet;
        $this->description = $description;
        $this->fichier = $fichier;
    }

    public function getId() { return $this->id; }
    public function getUtilisateurId() { return $this->utilisateur_id; }
    public function getType() { return $this->type; }
    public function getSujet() { return $this->sujet; }
    public function getDescription() { return $this->description; }
    public function getFichier() { return $this->fichier; }
    public function getStatut() { return $this->statut; }
    public function getDateCreation() { return $this->date_creation; }

    public function setType($type) { $this->type = $type; }
    public function setSujet($sujet) { $this->sujet = $sujet; }
    public function setDescription($description) { $this->description = $description; }
    public function setFichier($fichier) { $this->fichier = $fichier; }
    public function setStatut($statut) { $this->statut = $statut; }
}
?>
