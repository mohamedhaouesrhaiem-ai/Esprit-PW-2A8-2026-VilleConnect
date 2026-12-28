<?php
// Protection CSRF : un autre site ne peut pas envoyer un formulaire à la place de l'utilisateur.
// Le jeton est secret : il est dans la session et dans le formulaire, et les deux doivent être égaux.

// Champ caché à mettre dans chaque formulaire POST
function champCsrf() {
    $cle = isset($_SESSION['admin_csrf']) ? 'admin_csrf' : 'csrf'; // Back Office ou Front Office
    if (empty($_SESSION[$cle])) { $_SESSION[$cle] = bin2hex(random_bytes(16)); }
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars($_SESSION[$cle]) . '">';
}

// À appeler en haut de la page, avant de traiter le formulaire
function csrfValide() {
    if ($_SERVER['REQUEST_METHOD'] != 'POST') { return true; }
    $attendu = $_SESSION['admin_csrf'] ?? $_SESSION['csrf'] ?? '';
    $envoye = $_POST['csrf'] ?? '';
    return $attendu != '' && is_string($envoye) && hash_equals($attendu, $envoye);
}

function exigerCsrf() {
    if (!csrfValide()) {
        http_response_code(403);
        exit('Formulaire expiré. Revenez à la page précédente, actualisez-la et réessayez.');
    }
}
