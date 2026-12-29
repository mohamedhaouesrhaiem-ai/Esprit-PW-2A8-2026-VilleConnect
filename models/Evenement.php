<?php
class Evenement {
    private $id;
    private $titre;
    private $description;
    private $date_evenement;
    private $lieu_id;
    private $capacite;
    private $prix;
    private $image;

    public function __construct($titre, $description, $date_evenement, $lieu_id, $capacite, $prix, $image = '') {
        $this->titre = $titre;
        $this->description = $description;
        $this->date_evenement = $date_evenement;
        $this->lieu_id = $lieu_id;
        $this->capacite = $capacite;
        $this->prix = $prix;
        $this->image = $image;
    }

    public function getId() { return $this->id; }
    public function getTitre() { return $this->titre; }
    public function getDescription() { return $this->description; }
    public function getDateEvenement() { return $this->date_evenement; }
    public function getLieuId() { return $this->lieu_id; }
    public function getCapacite() { return $this->capacite; }
    public function getPrix() { return $this->prix; }
    public function getImage() { return $this->image; }
}
?>
