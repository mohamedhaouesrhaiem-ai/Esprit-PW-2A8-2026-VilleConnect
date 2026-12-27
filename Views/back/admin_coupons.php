<?php
require_once __DIR__ . '/../../includes/back/admin_guard.php';
require_once __DIR__ . '/../../controllers/CouponC.php';
$controller = new CouponC();
if (empty($_SESSION['coupon_csrf'])) { $_SESSION['coupon_csrf'] = bin2hex(random_bytes(32)); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !hash_equals($_SESSION['coupon_csrf'], $csrf)) {
        $_SESSION['coupon_flash'] = "Action refusée : formulaire expiré. Réessayez.";
        header('Location: admin_coupons.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $id = filter_var($_POST['delete_id'], FILTER_VALIDATE_INT);
    if ($id) { $controller->deleteCoupon($id); $_SESSION['coupon_flash'] = "Coupon supprimé."; }
    header('Location: admin_coupons.php');
    exit;
}

$flash = $_SESSION['coupon_flash'] ?? '';
unset($_SESSION['coupon_flash']);

$statut = $_GET['statut'] ?? '';
if (!is_string($statut)) { $statut = ''; }
if (!in_array($statut, ['disponible', 'utilise', 'expire'], true)) { $statut = ''; }
$lots = $controller->getLots();
$lot = $_GET['lot'] ?? '';
if (!is_string($lot)) { $lot = ''; }
if (!in_array($lot, array_column($lots, 'lot'), true)) { $lot = ''; }

$coupons = $controller->getCoupons($statut, $lot);
$stats = $controller->getStats();
$badges = ['disponible' => ['success', 'Disponible'], 'utilise' => ['secondary', 'Utilisé'], 'expire' => ['danger', 'Expiré']];
$exportUrl = 'export_coupons.php?' . http_build_query(['statut' => $statut, 'lot' => $lot]);
$currentPage = 'coupons';
ob_start();
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Gestion des Coupons</h2>
    <a href="generer_coupons.php" class="btn btn-success">+ Générer des coupons</a>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

<div class="row g-3 mb-4 text-center">
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm"><div class="h3 mb-0"><?= $stats['total'] ?></div><small>Total</small></div></div>
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm"><div class="h3 mb-0 text-success"><?= $stats['disponibles'] ?></div><small>Disponibles</small></div></div>
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm"><div class="h3 mb-0 text-secondary"><?= $stats['utilises'] ?></div><small>Utilisés</small></div></div>
    <div class="col-md-3"><div class="p-3 bg-white rounded shadow-sm"><div class="h3 mb-0 text-danger"><?= $stats['expires'] ?></div><small>Expirés</small></div></div>
</div>

<form method="GET" class="row g-2 mb-3 p-3 bg-white rounded shadow-sm align-items-end">
    <div class="col-md-4">
        <label class="form-label mb-1">Statut</label>
        <select name="statut" class="form-control">
            <option value="">Tous</option>
            <?php foreach ($badges as $k => $b): ?>
                <option value="<?= $k ?>" <?= $statut === $k ? 'selected' : '' ?>><?= $b[1] ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label mb-1">Lot</label>
        <select name="lot" class="form-control">
            <option value="">Tous les lots</option>
            <?php foreach ($lots as $l): ?>
                <option value="<?= htmlspecialchars($l['lot']) ?>" <?= $lot === $l['lot'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($l['lot']) ?> (<?= (int)$l['total'] ?> coupons)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <a href="admin_coupons.php" class="btn btn-secondary">Réinitialiser</a>
        <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-outline-dark">Exporter CSV</a>
    </div>
</form>

<table class="table table-bordered bg-white">
    <thead class="table-dark"><tr><th>Code</th><th>Gain roulette</th><th>Commerce</th><th>Expiration</th><th>Statut</th><th>Utilisé le</th><th>Lot</th><th>Action</th></tr></thead>
    <tbody>
        <?php if (!$coupons): ?>
            <tr><td colspan="8" class="text-center text-muted">Aucun coupon.</td></tr>
        <?php endif; ?>
        <?php foreach ($coupons as $c): ?>
        <tr>
            <td><code class="fs-6"><?= htmlspecialchars($c['code']) ?></code></td>
            <td><?= $c['gain_dt'] !== null ? (int)$c['gain_dt'] . ' DT' : '—' ?></td>
            <td><?= $c['commerce_nom'] !== null ? htmlspecialchars($c['commerce_nom']) : 'Tous' ?></td>
            <td><?= date('d/m/Y', strtotime($c['date_expiration'])) ?></td>
            <td><span class="badge bg-<?= $badges[$c['statut']][0] ?>"><?= $badges[$c['statut']][1] ?></span></td>
            <td><?= $c['date_utilisation'] ? date('d/m/Y H:i', strtotime($c['date_utilisation'])) : '—' ?></td>
            <td><small><?= htmlspecialchars($c['lot']) ?></small></td>
            <td>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="delete_id" value="<?= (int)$c['id'] ?>">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['coupon_csrf']) ?>">
                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ce coupon ?')">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
