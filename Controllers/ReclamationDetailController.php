<?php
require_once '../../Controllers/Controller.php';
require_once '../../Controllers/ReclamationC.php';
require_once '../../Controllers/NotificationC.php';
require_once '../../Models/ReponseReclamation.php';

class ReclamationDetailController extends Controller {
    protected $page = 'reclamations';
    protected $title = 'Traiter une réclamation | VilleConnect Admin';

    public function index() {
        $reclamationC = new ReclamationC();
        $reponseC = new ReponseReclamationC();
        $notificationC = new NotificationC();
        $message = '';
        $erreur = '';

        $id = '';
        if (isset($_GET['id'])) { $id = $_GET['id']; }

        $avant = $reclamationC->getReclamation($id);

        if ($avant && isset($_POST['traiter'])) {
            $texte = $_POST['message'];
            if (!empty($texte)) {
                $reponseC->addReponse(new ReponseReclamation($id, $texte));
                $notificationC->addNotification(new Notification('utilisateur', $avant['utilisateur_id'], $id,
                    "Nouvelle réponse de l'administration à votre réclamation : " . $avant['sujet']));
            }
            $statut = $_POST['statut'];
            if ($statut != $avant['statut'] && in_array($statut, $reclamationC->getStatuts())) {
                $reclamationC->updateStatut($id, $statut);
                $notificationC->addNotification(new Notification('utilisateur', $avant['utilisateur_id'], $id,
                    "Votre réclamation « " . $avant['sujet'] . " » est maintenant : " . $statut));
            }
            $message = "La réclamation a été mise à jour.";
        }

        if ($avant && isset($_POST['supprimer_reponse_id'])) {
            $rep = $reponseC->getReponse($_POST['supprimer_reponse_id']);
            if ($rep && $rep['reclamation_id'] == $id) {
                $reponseC->deleteReponse($rep['id']);
                $message = "La réponse a été supprimée.";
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
