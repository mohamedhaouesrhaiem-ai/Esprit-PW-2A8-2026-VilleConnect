<?php
class CategorieSignalement
{
    private $id;
    private $nom;

    public function __construct($nom)
    {
        $this->nom = $nom;
    }

    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
}
