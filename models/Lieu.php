<?php
class Lieu {
    private $id;
    private $nom;
    private $adresse;
    private $ville;
    private $capacite;
    private $latitude;
    private $longitude;

    public function __construct($nom, $adresse, $ville, $capacite, $latitude, $longitude) {
        $this->nom = $nom;
        $this->adresse = $adresse;
        $this->ville = $ville;
        $this->capacite = $capacite;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getAdresse() { return $this->adresse; }
    public function getVille() { return $this->ville; }
    public function getCapacite() { return $this->capacite; }
    public function getLatitude() { return $this->latitude; }
    public function getLongitude() { return $this->longitude; }
}
?>
