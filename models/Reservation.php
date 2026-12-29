<?php
class Reservation {
    private $id;
    private $trajet_id;
    private $passager_id;
    private $nb_places;
    private $statut;
    private $date_reservation;

    public function __construct($trajet_id, $passager_id, $nb_places) {
        $this->trajet_id = $trajet_id;
        $this->passager_id = $passager_id;
        $this->nb_places = $nb_places;
    }

    public function getId() { return $this->id; }
    public function getTrajetId() { return $this->trajet_id; }
    public function getPassagerId() { return $this->passager_id; }
    public function getNbPlaces() { return $this->nb_places; }
    public function getStatut() { return $this->statut; }
    public function getDateReservation() { return $this->date_reservation; }
}
?>
