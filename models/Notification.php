<?php
class Notification {
    private $id;
    private $destinataire;
    private $utilisateur_id;
    private $reclamation_id;
    private $message;
    private $lu;
    private $date_notification;

    public function __construct($destinataire, $utilisateur_id, $reclamation_id, $message) {
        $this->destinataire = $destinataire;
        $this->utilisateur_id = $utilisateur_id;
        $this->reclamation_id = $reclamation_id;
        $this->message = $message;
        $this->lu = 0;
    }

    public function getId() { return $this->id; }
    public function getDestinataire() { return $this->destinataire; }
    public function getUtilisateurId() { return $this->utilisateur_id; }
    public function getReclamationId() { return $this->reclamation_id; }
    public function getMessage() { return $this->message; }
    public function getLu() { return $this->lu; }
    public function getDateNotification() { return $this->date_notification; }

    public function setMessage($message) { $this->message = $message; }
    public function setLu($lu) { $this->lu = $lu; }
}
?>
