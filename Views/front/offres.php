<?php
require_once __DIR__ . '/../../Controllers/OffreC.php';
$controller = new OffreC();

$commerces = $controller->getCommerces();
$commerceIds = array_map('intval', array_column($commerces, 'id'));
$commerce_id = filter_var($_GET['commerce_id'] ?? '', FILTER_VALIDATE_INT);
$commerce_id = in_array($commerce_id, $commerceIds, true) ? $commerce_id : '';

$offres = $controller->getOffres($commerce_id, true);
$pageTitle = 'Offres Locales';
$currentPage = 'offres';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../includes/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container-fluid bg-primary py-5 mb-5 page-header">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-lg-10 text-center">
                    <h1 class="display-3 text-white animated slideInDown">Offres Locales</h1>
                </div>
            </div>
        </div>
    </div>

    <div class="container-xxl py-5">
        <div class="container">
            <div class="text-center mb-4">
                <button type="button" class="btn btn-primary btn-lg px-5" data-bs-toggle="modal" data-bs-target="#couponModal">
                    <i class="fa fa-ticket-alt me-2"></i>J'ai un coupon
                </button>
            </div>

            <form method="GET" class="row g-3 mb-5 p-4 bg-light rounded">
                <div class="col-md-9">
                    <select name="commerce_id" class="form-select">
                        <option value="">Tous les commerces</option>
                        <?php foreach ($commerces as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $commerce_id === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">Filtrer</button></div>
            </form>

            <div class="row g-4 justify-content-center">
                <?php if (empty($offres)): ?>
                    <div class="text-center"><p>Aucune offre en cours pour le moment.</p></div>
                <?php endif; ?>
                <?php foreach ($offres as $o): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="course-item bg-light">
                        <div class="text-center p-4 pb-0">
                            <h3 class="mb-2 text-primary">-<?= (int)$o['reduction'] ?>%</h3>
                            <h5 class="mb-2"><?= htmlspecialchars($o['titre']) ?></h5>
                            <p class="mb-3"><?= htmlspecialchars($o['description'] ?? '') ?></p>
                        </div>
                        <div class="d-flex border-top">
                            <small class="flex-fill text-center border-end py-2"><i class="fa fa-store text-primary me-2"></i><?= htmlspecialchars($o['commerce_nom']) ?></small>
                            <small class="flex-fill text-center py-2"><i class="fa fa-calendar text-primary me-2"></i>Jusqu'au <?= date('d/m/Y', strtotime($o['date_fin'])) ?></small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Pop-up coupon : le fond s'assombrit, on reste sur la même page -->
    <div class="modal fade" id="couponModal" tabindex="-1" aria-labelledby="couponModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="couponModalLabel"><i class="fa fa-ticket-alt text-primary me-2"></i>Utiliser un coupon</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <form id="couponForm" novalidate autocomplete="off">
                        <label for="couponCode" class="form-label">Code de votre coupon</label>
                        <input type="text" id="couponCode" name="code" class="form-control form-control-lg text-center text-uppercase"
                               placeholder="XXXX-XXXX" maxlength="12" required>
                        <div class="form-text">Le code est imprimé sur votre coupon. Un coupon n'est utilisable qu'une seule fois.</div>
                        <button type="submit" id="couponBtn" class="btn btn-primary w-100 mt-3">Vérifier</button>
                    </form>
                    <div id="couponResult" class="mt-3" role="alert" aria-live="polite"></div>
                </div>
            </div>
        </div>
    </div>

    <?php ob_start(); ?>
    <script>
    (function () {
        var modal = document.getElementById('couponModal');
        var form = document.getElementById('couponForm');
        var input = document.getElementById('couponCode');
        var btn = document.getElementById('couponBtn');
        var result = document.getElementById('couponResult');
        var validated = false; // une fois le coupon validé, on garde l'écran (preuve à montrer en boutique)
        var storageKey = 'villeconnectCouponSuccess';

        function esc(s) { var d = document.createElement('div'); d.textContent = String(s); return d.innerHTML; }
        function alertBox(type, text) { result.innerHTML = '<div class="alert alert-' + type + ' mb-0">' + esc(text) + '</div>'; }
        function reset() {
            validated = false;
            form.reset();
            form.classList.remove('d-none');
            result.innerHTML = '';
            btn.disabled = false;
            btn.textContent = 'Vérifier';
        }

        function restoreSuccess() {
            try {
                var saved = sessionStorage.getItem(storageKey);
                if (!saved) { return false; }
                var data = JSON.parse(saved);
                if (!data || data.ok !== true) { sessionStorage.removeItem(storageKey); return false; }
                showSuccess(data);
                return true;
            } catch (e) { return false; }
        }

        modal.addEventListener('shown.bs.modal', function () { if (!validated && !restoreSuccess()) { input.focus(); } });
        modal.addEventListener('hidden.bs.modal', function () { if (!validated) { reset(); } });

        function showSuccess(d) {
            validated = true;
            form.classList.add('d-none');
            var shop = d.commerce ? 'Valable chez ' + esc(d.commerce) : 'Valable dans tous les commerces partenaires';
            result.innerHTML =
                '<div class="border border-2 border-success rounded p-3 text-center" style="border-style:dashed !important;">' +
                '<div class="text-success fw-bold mb-1"><i class="fa fa-check-circle me-1"></i>Coupon valide</div>' +
                '<div class="display-3 fw-bold text-primary">-' + esc(d.reduction) + '%</div>' +
                '<div class="mb-2">sur la totalité de votre achat</div>' +
                '<div class="small">' + shop + '</div>' +
                '<div class="small text-muted">Code ' + esc(d.code) + ' · expire le ' + esc(d.expiration) + '</div>' +
                '<div class="small text-muted">Activé le ' + esc(d.date_utilisation) + '</div>' +
                (d.rejeu ? '<div class="small text-muted mt-1">Coupon déjà activé depuis cet appareil.</div>' : '') +
                '</div>' +
                '<p class="small text-muted mt-2 mb-2">Présentez cet écran en caisse. Ce coupon est maintenant utilisé : ne fermez pas cette fenêtre avant votre passage en caisse.</p>' +
                '<button type="button" class="btn btn-outline-primary w-100" id="couponAgain">Vérifier un autre coupon</button>';
            document.getElementById('couponAgain').addEventListener('click', function () {
                try { sessionStorage.removeItem(storageKey); } catch (e) {}
                reset();
                input.focus();
            });
        }

        restoreSuccess();

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var code = input.value.trim();
            if (code === '') { alertBox('warning', 'Veuillez saisir le code de votre coupon.'); input.focus(); return; }
            btn.disabled = true;
            btn.textContent = 'Vérification…';
            result.innerHTML = '';
            fetch('verifier_coupon.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'code=' + encodeURIComponent(code),
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.ok) {
                    try { sessionStorage.setItem(storageKey, JSON.stringify(d)); } catch (e) {}
                    showSuccess(d);
                    return;
                }
                alertBox(d.raison === 'utilise' || d.raison === 'expire' ? 'warning' : 'danger', d.message || 'Code invalide.');
                input.select();
            })
            .catch(function () { alertBox('danger', 'Impossible de contacter le serveur. Vérifiez votre connexion et réessayez.'); })
            .then(function () { if (!validated) { btn.disabled = false; btn.textContent = 'Vérifier'; } });
        });
    })();
    </script>
    <?php $extraScripts = ob_get_clean(); ?>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
