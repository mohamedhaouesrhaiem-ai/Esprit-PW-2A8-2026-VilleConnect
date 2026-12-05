<?php
class NotificationSignalement
{
    private $id;
    private $utilisateur_id;
    private $signalement_id;
    private $message;
    private $est_lu;

    public function __construct($utilisateur_id, $signalement_id, $message, $est_lu = 0)
    {
        $this->utilisateur_id = $utilisateur_id;
        $this->signalement_id = $signalement_id;
        $this->message = $message;
        $this->est_lu = $est_lu;
    }

    public function getId() { return $this->id; }
    public function getUtilisateurId() { return $this->utilisateur_id; }
    public function getSignalementId() { return $this->signalement_id; }
    public function getMessage() { return $this->message; }
    public function getEstLu() { return $this->est_lu; }
}
