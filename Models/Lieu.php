<?php
class Lieu {
    private $id;
    private $nom;
    private $adresse;
    private $ville;
    private $capacite;

    public function __construct($nom, $adresse, $ville, $capacite = 100) {
        $this->nom = $nom;
        $this->adresse = $adresse;
        $this->ville = $ville;
        $this->capacite = $capacite;
    }

    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getAdresse() { return $this->adresse; }
    public function getVille() { return $this->ville; }
    public function getCapacite() { return $this->capacite; }
}
?>