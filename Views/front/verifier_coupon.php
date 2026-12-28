<?php
// Point d'entrée AJAX du pop-up "J'ai un coupon" : répond uniquement en JSON.
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
ob_start(function ($output) {
    if (strpos($output, 'Une erreur de connexion à la base de données est survenue.') !== false) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        return json_encode(['ok' => false, 'raison' => 'erreur',
            'message' => 'Une erreur est survenue. Veuillez réessayer plus tard.'], JSON_UNESCAPED_UNICODE);
    }
    return $output;
});
require_once __DIR__ . '/../../controllers/CouponC.php';
require_once __DIR__ . '/../../config/session.php';
demarrerSession('VC_FRONT');
require_once __DIR__ . '/../../includes/csrf.php';
if (!csrfValide()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'raison' => 'erreur', 'message' => 'Page expirée : actualisez-la et réessayez.'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'raison' => 'methode', 'message' => 'Méthode non autorisée.']);
    exit;
}

try {
    $res = (new CouponC())->verifier($_POST['code'] ?? '');
} catch (Throwable $e) {
    http_response_code(500);
    $res = ['ok' => false, 'raison' => 'erreur', 'message' => 'Une erreur est survenue. Veuillez réessayer plus tard.'];
}
echo json_encode($res, JSON_UNESCAPED_UNICODE);
