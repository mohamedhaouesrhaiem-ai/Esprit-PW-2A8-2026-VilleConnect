<?php
class ReponseReclamation {
    private $id;
    private $reclamation_id;
    private $message;
    private $date_reponse;

    public function __construct($reclamation_id, $message) {
        $this->reclamation_id = $reclamation_id;
        $this->message = $message;
    }

    public function getId() { return $this->id; }
    public function getReclamationId() { return $this->reclamation_id; }
    public function getMessage() { return $this->message; }
    public function getDateReponse() { return $this->date_reponse; }

    public function setMessage($message) { $this->message = $message; }
}
?>
