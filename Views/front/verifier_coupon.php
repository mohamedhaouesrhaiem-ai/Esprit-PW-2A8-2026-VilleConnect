<?php
// Point d'entrée AJAX du pop-up "J'ai un coupon" : répond uniquement en JSON.
require_once __DIR__ . '/../../Controllers/CouponC.php';
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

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
