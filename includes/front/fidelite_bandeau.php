<?php if ($fidelite !== null) { ?>
<style>
.vc-fete{position:relative;overflow:hidden;background:#0B3C5D;color:#fff;border:3px solid #2ECC71;border-radius:18px}
.vc-fete h2,.vc-fete p{color:#fff}
.vc-fete-code{display:inline-block;background:#fff;color:#0B3C5D;border:2px dashed #2ECC71;border-radius:8px;font-size:1.8rem;font-weight:800;letter-spacing:.15em;padding:.3rem 1rem}
.vc-confetti i{position:absolute;top:-16px;width:9px;height:15px;opacity:0;pointer-events:none;animation:vc-chute 3.2s ease-in 2}
@keyframes vc-chute{0%{opacity:1;transform:translateY(0) rotate(0)}100%{opacity:0;transform:translateY(340px) rotate(620deg)}}
@media (prefers-reduced-motion:reduce){.vc-confetti{display:none}}
</style>
<div class="vc-fete text-center p-4 mb-5" role="status">
    <?php if ($fidelite['code'] === null) { ?>
    <div class="vc-confetti" aria-hidden="true">
        <?php for ($i = 0; $i < 40; $i++) { ?>
        <i style="left:<?= ($i * 37) % 100 ?>%;background:<?= ['#2ECC71', '#FFD166', '#EF476F', '#7FD3FF'][$i % 4] ?>;animation-delay:<?= ($i % 10) / 8 ?>s"></i>
        <?php } ?>
    </div>
    <h2 class="mb-2">🎉 Félicitations, c'est votre <?= FideliteC::SEUIL ?>e visite !</h2>
    <p>Choisissez votre produit gratuit chez un commerçant partenaire.</p>
    <?php if (empty($fideliteProduits)) { ?>
    <p class="mb-0">Aucun produit disponible pour le moment. Revenez bientôt.</p>
    <?php } else { ?>
    <form method="POST" class="row g-2 justify-content-center">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <div class="col-md-6">
            <select name="cadeau_id" class="form-select" aria-label="Produit gratuit" required>
                <?php foreach ($fideliteProduits as $p) { ?>
                <option value="<?= (int) $p['id'] ?>"><?= htmlspecialchars($p['nom'] . ' chez ' . $p['commerce']) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-auto"><button type="submit" class="btn btn-success w-100">Obtenir mon cadeau</button></div>
    </form>
    <?php } ?>
    <?php } else { ?>
    <h2 class="mb-2">🎁 Votre cadeau</h2>
    <p><?= $fidelite['produit'] !== null
            ? htmlspecialchars($fidelite['produit'] . ' chez ' . $fidelite['commerce'])
            : 'Ce produit n\'est plus proposé.' ?></p>
    <div class="vc-fete-code"><?= htmlspecialchars($fidelite['code']) ?></div>
    <p class="mb-0 mt-2">Présentez ce code en caisse.</p>
    <?php } ?>
</div>
<?php } ?>
