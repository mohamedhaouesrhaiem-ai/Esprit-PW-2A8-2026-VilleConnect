<?php
class HistoriqueStatut
{
    private $id;
    private $signalement_id;
    private $ancien_statut_id;
    private $nouveau_statut_id;
    private $modifie_par;
    private $commentaire;

    public function __construct($signalement_id, $ancien_statut_id, $nouveau_statut_id, $modifie_par = null, $commentaire = null)
    {
        $this->signalement_id = $signalement_id;
        $this->ancien_statut_id = $ancien_statut_id;
        $this->nouveau_statut_id = $nouveau_statut_id;
        $this->modifie_par = $modifie_par;
        $this->commentaire = $commentaire;
    }

    public function getId() { return $this->id; }
    public function getSignalementId() { return $this->signalement_id; }
    public function getAncienStatutId() { return $this->ancien_statut_id; }
    public function getNouveauStatutId() { return $this->nouveau_statut_id; }
    public function getModifiePar() { return $this->modifie_par; }
    public function getCommentaire() { return $this->commentaire; }
}
