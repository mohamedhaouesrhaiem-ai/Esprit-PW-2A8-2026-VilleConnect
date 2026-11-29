<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/ReclamationC.php';
require_once __DIR__ . '/../Models/ReponseReclamation.php';

// Back Office : détail d'une réclamation, réponse et changement de statut
class ReclamationDetailController extends Controller {
    protected $page = 'reclamations';
    protected $title = 'Traiter une réclamation | VilleConnect Admin';

    public function index() {
        $reclamationC = new ReclamationC();
        $reponseC = new ReponseReclamationC();
        $message = '';
        $erreur = '';

        $id = '';
        if (isset($_GET['id'])) { $id = $_GET['id']; }

        if (isset($_POST['traiter'])) {
            // Ajouter une réponse (facultative)
            $texte = trim($_POST['message']);
            if (!empty($texte) && strlen($texte) < 10) {
                $erreur = "La réponse doit contenir au moins 10 caractères.";
            } else {
                if (!empty($texte)) {
                    $reponseC->addReponse(new ReponseReclamation($id, $texte));
                }
                // Changer le statut
                $reclamationC->updateStatut($id, $_POST['statut']);
                $message = "La réclamation a été mise à jour.";
            }
        }

        $reclamation = $reclamationC->getReclamation($id);
        $reponses = [];
        if ($reclamation) {
            $reponses = $reponseC->getReponses($id);
        }

        $this->render('reclamation', [
            'reclamation' => $reclamation,
            'reponses' => $reponses,
            'statuts' => $reclamationC->getStatuts(),
            'message' => $message,
            'erreur' => $erreur
        ]);
    }
}
?>
