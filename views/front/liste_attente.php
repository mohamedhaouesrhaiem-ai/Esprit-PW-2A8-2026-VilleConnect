<?php
// Reçoit les formulaires « Liste d'attente » : inscription ou départ de la liste.
require_once __DIR__ . '/../../includes/front/front_guard.php';
require_once __DIR__ . '/../../controllers/AttenteTrajetC.php';
require_once __DIR__ . '/../../includes/mobilite_helpers.php';

$trajetId = (int) mobiliteChamp('trajet_id');
if ($_SERVER['REQUEST_METHOD'] != 'POST' || $trajetId == 0) {
    header('Location: trajets.php');
    exit;
}
if (!mobiliteCsrfValide()) {
    header('Location: mes_reservations.php?msg=expire');
    exit;
}
$attenteC = new AttenteTrajetC();
if (isset($_POST['quitter'])) {
    $ok = $attenteC->quitter($trajetId, $uid);
    header('Location: mes_reservations.php?msg=' . ($ok ? 'attente_quittee' : 'refuse'));
    exit;
}
$resultat = $attenteC->inscrire(new AttenteTrajet($trajetId, $uid, (int) mobiliteChamp('nb_places')));
if ($resultat[0]) {
    header('Location: mes_reservations.php?msg=attente');
} else {
    $_SESSION['attente_erreur'] = $resultat[1];
    header('Location: reserver.php?id=' . $trajetId);
}
exit;
