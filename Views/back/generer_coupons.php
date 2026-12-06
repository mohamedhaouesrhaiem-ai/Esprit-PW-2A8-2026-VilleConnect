<?php
require_once __DIR__ . '/admin_guard.php';
require_once __DIR__ . '/../../Controllers/CouponC.php';
$controller = new CouponC();
if (empty($_SESSION['coupon_csrf'])) { $_SESSION['coupon_csrf'] = bin2hex(random_bytes(32)); }
$commerces = $controller->getCommerces();
$errors = [];
$d = ['quantite' => 50, 'reduction' => '', 'date_expiration' => '', 'commerce_id' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !hash_equals($_SESSION['coupon_csrf'], $csrf)) {
        $_SESSION['coupon_flash'] = "Action refusée : formulaire expiré. Réessayez.";
        header('Location: admin_coupons.php');
        exit;
    }
    [$errors, $d] = $controller->validateGeneration($_POST);
    if (!$errors) {
        try {
            $lot = $controller->generateBatch($d);
            $_SESSION['coupon_flash'] = $d['quantite'] . " coupon(s) généré(s) (lot $lot). Filtrez par ce lot puis exportez en CSV pour votre impression.";
            header('Location: admin_coupons.php?lot=' . urlencode($lot));
            exit;
        } catch (Throwable $e) {
            $errors[] = "Erreur lors de la génération des coupons. Aucun coupon n'a été créé.";
        }
    }
}
$currentPage = 'coupons';
ob_start();
?>
<h3>Générer des coupons</h3>
<?php if ($errors): ?>
    <div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
<?php endif; ?>
<form method="POST" class="p-4 bg-white rounded shadow-sm">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['coupon_csrf']) ?>">
    <div class="mb-3">
        <label>Nombre de coupons (1 à <?= CouponC::MAX_PAR_LOT ?>)</label>
        <input type="number" name="quantite" class="form-control" min="1" max="<?= CouponC::MAX_PAR_LOT ?>" value="<?= htmlspecialchars((string)$d['quantite']) ?>" required>
    </div>
    <div class="mb-3">
        <label>Réduction sur la totalité de l'achat (%)</label>
        <input type="number" name="reduction" class="form-control" min="1" max="100" value="<?= htmlspecialchars((string)$d['reduction']) ?>" required>
    </div>
    <div class="mb-3">
        <label>Date d'expiration (incluse)</label>
        <input type="date" name="date_expiration" class="form-control" min="<?= htmlspecialchars($controller->today()) ?>" value="<?= htmlspecialchars($d['date_expiration']) ?>" required>
    </div>
    <div class="mb-3">
        <label>Commerce</label>
        <select name="commerce_id" class="form-control">
            <option value="">Tous les commerces</option>
            <?php foreach ($commerces as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$d['commerce_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-success">Générer</button>
    <a href="admin_coupons.php" class="btn btn-secondary">Annuler</a>
</form>
<?php
$content = ob_get_clean();
require_once __DIR__ . '/layout.php';
