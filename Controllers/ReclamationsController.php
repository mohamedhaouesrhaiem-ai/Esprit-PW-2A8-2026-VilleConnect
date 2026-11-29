<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/ReclamationC.php';

// Back Office : liste de toutes les réclamations
class ReclamationsController extends Controller {
    protected $page = 'reclamations';
    protected $title = 'Réclamations | VilleConnect Admin';

    public function index() {
        $reclamationC = new ReclamationC();
        $message = '';

        // Supprimer une réclamation
        if (isset($_POST['supprimer_id'])) {
            $reclamationC->deleteReclamation($_POST['supprimer_id']);
            $message = "La réclamation a été supprimée.";
        }

        // Filtres
        $statut = '';
        $type = '';
        if (isset($_GET['statut'])) { $statut = $_GET['statut']; }
        if (isset($_GET['type'])) { $type = $_GET['type']; }

        $toutes = $reclamationC->getReclamations();

        $this->render('reclamations', [
            'reclamations' => $reclamationC->filtrer($toutes, $statut, $type),
            'stats' => $reclamationC->compterParStatut($toutes),
            'total' => count($toutes),
            'statuts' => $reclamationC->getStatuts(),
            'types' => $reclamationC->getTypes(),
            'statut' => $statut,
            'type' => $type,
            'message' => $message
        ]);
    }
}
?>
