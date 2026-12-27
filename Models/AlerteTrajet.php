<?php
class AlerteTrajet {
    private $utilisateur_id;
    private $depart;
    private $arrivee;

    public function __construct($utilisateur_id, $depart, $arrivee) {
        $this->utilisateur_id = $utilisateur_id;
        $this->depart = $depart;
        $this->arrivee = $arrivee;
    }
    public function getUtilisateurId() { return $this->utilisateur_id; }
    public function getDepart() { return $this->depart; }
    public function getArrivee() { return $this->arrivee; }
}
