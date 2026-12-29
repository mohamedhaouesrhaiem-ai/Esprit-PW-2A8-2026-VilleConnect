<?php
// Export CSV (séparateur ";", lisible directement par Excel) pour l'impression des coupons.
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/CouponC.php';
$controller = new CouponC();

$statut = $_GET['statut'] ?? '';
if (!is_string($statut)) { $statut = ''; }
if (!in_array($statut, ['disponible', 'utilise', 'expire'], true)) { $statut = ''; }
$lot = $_GET['lot'] ?? '';
if (!is_string($lot)) { $lot = ''; }
if (!preg_match('/^\d{14}$/', $lot)) { $lot = ''; }

$libelles = ['disponible' => 'Disponible', 'utilise' => 'Utilisé', 'expire' => 'Expiré'];
function couponCsvText($value) {
    $value = (string)$value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="coupons_' . date('Ymd_His') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
fputcsv($out, ['Code', 'Gain roulette (DT)', 'Commerce', 'Expiration', 'Statut'], ';', '"', '');
foreach ($controller->getCoupons($statut, $lot) as $c) {
    fputcsv($out, [
        $c['code'],
        $c['gain_dt'] !== null ? (int)$c['gain_dt'] : '',
        couponCsvText($c['commerce_nom'] ?? 'Tous'),
        date('d/m/Y', strtotime($c['date_expiration'])),
        $libelles[$c['statut']],
    ], ';', '"', '');
}
fclose($out);
