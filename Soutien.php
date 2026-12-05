<?php
class Soutien
{
    private $id;
    private $signalement_id;
    private $utilisateur_id;

    public function __construct($signalement_id, $utilisateur_id)
    {
        $this->signalement_id = $signalement_id;
        $this->utilisateur_id = $utilisateur_id;
    }

    public function getId() { return $this->id; }
    public function getSignalementId() { return $this->signalement_id; }
    public function getUtilisateurId() { return $this->utilisateur_id; }
}
