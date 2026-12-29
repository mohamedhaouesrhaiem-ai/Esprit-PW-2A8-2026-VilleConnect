<?php
class AvisTrajet {
    private $reservation_id;
    private $note;
    private $commentaire;

    public function __construct($reservation_id, $note, $commentaire) {
        $this->reservation_id = $reservation_id;
        $this->note = $note;
        $this->commentaire = $commentaire;
    }
    public function getReservationId() { return $this->reservation_id; }
    public function getNote() { return $this->note; }
    public function getCommentaire() { return $this->commentaire; }
}
