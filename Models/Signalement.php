<?php
class Signalement
{
    private $id;
    private $titre;
    private $description;
    private $adresse;
    private $latitude;
    private $longitude;
    private $priorite;
    private $photo;
    private $categorie_id;
    private $statut_id;
    private $utilisateur_id;

    public function __construct(
        $titre,
        $description,
        $adresse,
        $categorie_id,
        $statut_id,
        $utilisateur_id = null,
        $priorite = 'Normale',
        $photo = null,
        $latitude = null,
        $longitude = null
    ) {
        $this->titre = $titre;
        $this->description = $description;
        $this->adresse = $adresse;
        $this->categorie_id = $categorie_id;
        $this->statut_id = $statut_id;
        $this->utilisateur_id = $utilisateur_id;
        $this->priorite = $priorite;
        $this->photo = $photo;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getId() { return $this->id; }
    public function getTitre() { return $this->titre; }
    public function getDescription() { return $this->description; }
    public function getAdresse() { return $this->adresse; }
    public function getLatitude() { return $this->latitude; }
    public function getLongitude() { return $this->longitude; }
    public function getPriorite() { return $this->priorite; }
    public function getPhoto() { return $this->photo; }
    public function getCategorieId() { return $this->categorie_id; }
    public function getStatutId() { return $this->statut_id; }
    public function getUtilisateurId() { return $this->utilisateur_id; }
}
