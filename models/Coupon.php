<?php
class Coupon {
    private $id;
    private $code;
    private $reduction;
    private $commerce_id;
    private $date_expiration;
    private $utilise;
    private $date_utilisation;
    private $lot;

    public function __construct($code, $reduction, $commerce_id, $date_expiration, $lot) {
        $this->code = $code;
        $this->reduction = $reduction;
        $this->commerce_id = $commerce_id;       // null = tous les commerces
        $this->date_expiration = $date_expiration;
        $this->utilise = 0;
        $this->date_utilisation = null;
        $this->lot = $lot;
    }

    public function getId() { return $this->id; }
    public function getCode() { return $this->code; }
    public function getReduction() { return $this->reduction; }
    public function getCommerceId() { return $this->commerce_id; }
    public function getDateExpiration() { return $this->date_expiration; }
    public function isUtilise() { return $this->utilise; }
    public function getDateUtilisation() { return $this->date_utilisation; }
    public function getLot() { return $this->lot; }
}
