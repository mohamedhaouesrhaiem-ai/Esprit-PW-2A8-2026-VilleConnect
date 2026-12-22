<?php
require_once '../../Controllers/Controller.php';
require_once '../../Controllers/ReclamationC.php';
require_once '../../Controllers/NotificationC.php';
require_once '../../Models/ReponseReclamation.php';

class ReponseController extends Controller {
    protected $page = 'reclamations';
    protected $title = 'Modifier une réponse | VilleConnect Admin';

    public function index() {
        $reclamationC = new ReclamationC();
        $reponseC = new ReponseReclamationC();
        $notificationC = new NotificationC();
        $message = '';
        $erreurs = [];

        $id = '';
        if (isset($_GET['id'])) { $id = $_GET['id']; }

        $reponse = $reponseC->getReponse($id);
        $reclamation = false;
        if ($reponse) {
            $reclamation = $reclamationC->getReclamation($reponse['reclamation_id']);
        }

        if ($reponse && $reclamation && isset($_POST['enregistrer'])) {
            $erreurs = $reponseC->valider($reponse['reclamation_id'], $_POST['message']);
            if (empty($erreurs)) {
                $reponseC->updateReponse($id, new ReponseReclamation($reponse['reclamation_id'], $_POST['message']));
                $notificationC->addNotification(new Notification('utilisateur', $reclamation['utilisateur_id'], $reclamation['id'],
                    "L'administration a modifié sa réponse à votre réclamation : " . $reclamation['sujet']));
                $message = "La réponse a été modifiée.";
            }
            $reponse['message'] = $_POST['message'];
        }

        $this->render('reponse', [
            'reponse' => $reponse,
            'reclamation' => $reclamation,
            'erreurs' => $erreurs,
            'message' => $message
        ]);
    }
}
?>
