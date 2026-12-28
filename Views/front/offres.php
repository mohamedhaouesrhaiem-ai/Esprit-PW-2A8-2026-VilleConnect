<?php
require_once __DIR__ . '/../../includes/front/session.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../controllers/OffreC.php';
$controller = new OffreC();
require_once __DIR__ . '/../../includes/front/fidelite.php';

$commerces = $controller->getCommerces();
$commerceIds = array_map('intval', array_column($commerces, 'id'));
$commerce_id = filter_var($_GET['commerce_id'] ?? '', FILTER_VALIDATE_INT);
$commerce_id = in_array($commerce_id, $commerceIds, true) ? $commerce_id : '';

$offres = $controller->getOffres($commerce_id, true);
$nomCommerce = '';
foreach ($commerces as $c) {
    if ($commerce_id === (int) $c['id']) { $nomCommerce = $c['nom']; }
}
$pageTitle = 'Offres Locales';
$currentPage = 'offres';
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require_once __DIR__ . '/../../includes/front/head.php'; ?></head>
<body>
    <?php require_once __DIR__ . '/../../includes/front/spinner.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/navbar.php'; ?>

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
            <?php require __DIR__ . '/../../includes/front/fidelite_bandeau.php'; ?>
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

            <h2 class="vc-offre-titre mb-4" id="offres" style="scroll-margin-top: 90px;"><?= $nomCommerce != '' ? htmlspecialchars($nomCommerce) : 'Toutes les offres' ?></h2>
            <div class="row g-4">
                <?php if (empty($offres)): ?>
                    <div class="col-12">
                        <p>Aucune offre en cours pour le moment.</p>
                        <?php if ($nomCommerce != '') { ?><a href="offres.php#offres" class="btn btn-secondary">Voir toutes les offres</a><?php } ?>
                    </div>
                <?php endif; ?>
                <?php foreach ($offres as $o): ?>
                <?php $jours = (int) $o['jours_restants']; ?>
                <div class="col-lg-4 col-md-6">
                    <button type="button" class="course-item vc-offre" data-bs-toggle="modal" data-bs-target="#offre<?= (int)$o['id'] ?>">
                        <span class="position-relative overflow-hidden d-block">
                            <img class="img-fluid" src="<?= $controller->getPhoto($o['categorie_id']) ?>" alt="">
                            <span class="vc-reduc">-<?= (int)$o['reduction'] ?>%</span>
                        </span>
                        <span class="d-block p-4 pb-3">
                            <strong class="d-block h5 mb-2"><?= htmlspecialchars($o['titre']) ?></strong>
                            <span class="d-block mb-3"><?= htmlspecialchars($o['description'] ?? '') ?></span>
                            <span class="d-block text-primary fw-bold">Voir les détails</span>
                        </span>
                        <span class="d-flex border-top">
                            <small class="flex-fill text-center border-end py-2 px-2"><i class="fa fa-store text-primary me-2"></i><?= htmlspecialchars($o['commerce_nom']) ?></small>
                            <small class="flex-fill text-center py-2 px-2"><i class="fa fa-calendar text-primary me-2"></i><span>Jusqu'au <?= date('d/m/Y', strtotime($o['date_fin'])) ?></span></small>
                        </span>
                    </button>
                </div>

                <!-- Détails de l'offre -->
                <div class="modal fade vc-detail" id="offre<?= (int)$o['id'] ?>" tabindex="-1" aria-labelledby="offreTitre<?= (int)$o['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg">
                        <div class="modal-content">
                            <div class="row g-0">
                                <div class="col-md-5"><img src="<?= $controller->getPhoto($o['categorie_id']) ?>" alt=""></div>
                                <div class="col-md-7 p-4">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="vc-pourcent">-<?= (int)$o['reduction'] ?>%</div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                    </div>
                                    <h3 class="mt-3" id="offreTitre<?= (int)$o['id'] ?>"><?= htmlspecialchars($o['titre']) ?></h3>
                                    <p class="mb-0"><?= htmlspecialchars($o['description'] ?? '') ?></p>
                                    <dl>
                                        <dt><i class="fa fa-store"></i></dt>
                                        <dd><strong><?= htmlspecialchars($o['commerce_nom']) ?></strong><br><span class="text-muted"><?= htmlspecialchars($o['commerce_description'] ?? '') ?></span></dd>
                                        <dt><i class="fa fa-map-marker-alt"></i></dt><dd><?= htmlspecialchars($o['adresse']) ?></dd>
                                        <dt><i class="fa fa-phone"></i></dt><dd><a href="tel:<?= htmlspecialchars($o['telephone']) ?>"><?= htmlspecialchars($o['telephone']) ?></a></dd>
                                        <dt><i class="fa fa-calendar"></i></dt>
                                        <dd><span>Du <?= date('d/m/Y', strtotime($o['date_debut'])) ?> au <?= date('d/m/Y', strtotime($o['date_fin'])) ?></span><br>
                                            <span class="text-muted"><?= $jours > 0 ? 'Encore ' . $jours . ' jour(s)' : "Dernier jour aujourd'hui" ?></span></dd>
                                    </dl>
                                    <a href="offres.php?commerce_id=<?= (int)$o['commerce_id'] ?>#offres" class="btn btn-success">Les offres de ce commerce</a>
                                </div>
                            </div>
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
                    <h5 class="modal-title" id="couponModalLabel"><i class="fa fa-ticket-alt text-primary me-2"></i>Faire tourner la roulette</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <form id="couponForm" novalidate autocomplete="off"><?= champCsrf() ?>
                        <label for="couponCode" class="form-label">Code de votre coupon</label>
                        <input type="text" id="couponCode" name="code" class="form-control form-control-lg text-center text-uppercase"
                               placeholder="XXXX-XXXX" maxlength="12" required>
                        <div class="form-text">Votre code débloque une roulette et un gain aléatoire de 10 à 100 DT. Utilisable une seule fois.</div>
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
                showSuccess(data, false);
                return true;
            } catch (e) { return false; }
        }

        modal.addEventListener('shown.bs.modal', function () { if (!validated && !restoreSuccess()) { input.focus(); } });
        modal.addEventListener('hidden.bs.modal', function () { if (!validated) { reset(); } });

        function showSuccess(d, animate) {
            validated = true;
            form.classList.add('d-none');
            var shop = d.commerce ? 'Valable chez ' + esc(d.commerce) : 'Valable dans tous les commerces partenaires';
            var gain = Math.max(10, Math.min(100, parseInt(d.gain_dt, 10) || 10));
            result.innerHTML =
                '<div class="border border-2 border-success rounded p-3 text-center" style="border-style:dashed !important;">' +
                '<div class="text-success fw-bold mb-2"><i class="fa fa-check-circle me-1"></i>Code accepté — la roulette tourne !</div>' +
                '<div class="position-relative mx-auto mb-3" style="width:180px;height:180px;">' +
                '<div id="couponWheel" style="width:180px;height:180px;border-radius:50%;padding:12px;background:conic-gradient(#2ECC71 0deg 45deg,#145a86 45deg 90deg,#fff 90deg 135deg,#0B3C5D 135deg 180deg,#2ECC71 180deg 225deg,#145a86 225deg 270deg,#fff 270deg 315deg,#0B3C5D 315deg 360deg);transition:transform 3s cubic-bezier(.12,.72,.14,1);">' +
                '<div style="height:100%;width:100%;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;box-shadow:inset 0 0 0 2px #0B3C5D;">' +
                '<span id="rouletteAmount" class="fw-bold text-primary" style="font-size:2.3rem;" aria-live="polite">--</span><span class="fw-bold text-primary ms-1">DT</span>' +
                '</div></div>' +
                '<div style="position:absolute;top:-5px;left:calc(50% - 10px);width:0;height:0;border-left:10px solid transparent;border-right:10px solid transparent;border-top:22px solid #2ECC71;"></div>' +
                '</div>' +
                '<div class="mb-2 fw-bold">Votre gain</div>' +
                '<div class="small">' + shop + '</div>' +
                '<div class="small text-muted">Code ' + esc(d.code) + ' · expire le ' + esc(d.expiration) + '</div>' +
                '<div class="small text-muted">Activé le ' + esc(d.date_utilisation) + '</div>' +
                (d.rejeu ? '<div class="small text-muted mt-1">Coupon déjà activé depuis cet appareil.</div>' : '') +
                '</div>' +
                '<p class="small text-muted mt-2 mb-2">Vous avez gagné <strong id="couponPrizeText">' + (animate ? '…' : gain + ' DT') + '</strong>. Présentez cet écran en caisse.</p>' +
                '<button type="button" class="btn btn-outline-primary w-100" id="couponAgain">Vérifier un autre coupon</button>';
            var wheel = document.getElementById('couponWheel');
            var amount = document.getElementById('rouletteAmount');
            var prizeText = document.getElementById('couponPrizeText');
            if (animate) {
                var spin = 1440 + 360 * Math.floor(Math.random() * 3);
                window.setTimeout(function () { wheel.style.transform = 'rotate(' + spin + 'deg)'; }, 30);
                var ticker = window.setInterval(function () {
                    amount.textContent = String(10 + Math.floor(Math.random() * 91));
                }, 70);
                window.setTimeout(function () {
                    window.clearInterval(ticker);
                    amount.textContent = String(gain);
                    prizeText.textContent = gain + ' DT';
                }, 3000);
            } else {
                amount.textContent = String(gain);
            }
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
                body: 'code=' + encodeURIComponent(code) + '&csrf=' + encodeURIComponent(form.elements['csrf'].value),
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.ok) {
                    try { sessionStorage.setItem(storageKey, JSON.stringify(d)); } catch (e) {}
                    showSuccess(d, !d.rejeu);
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

    <?php require_once __DIR__ . '/../../includes/front/footer.php'; ?>
    <?php require_once __DIR__ . '/../../includes/front/scripts.php'; ?>
