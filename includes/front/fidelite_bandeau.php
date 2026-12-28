<?php if ($fidelite !== null) { ?>
    <?php if ($fidelite['code'] === null) { ?>
    <div class="vc-fete bg-light rounded text-center p-4 p-md-5 mb-5" role="status">
        <div class="vc-confetti" aria-hidden="true">
            <?php for ($i = 0; $i < 40; $i++) { ?>
            <i style="left:<?= ($i * 37) % 100 ?>%;background:<?= ['#2ECC71', '#7DEBA9', '#3d94c4', '#ffffff'][$i % 4] ?>;animation-delay:<?= ($i % 10) / 8 ?>s"></i>
            <?php } ?>
        </div>
        <i class="fa fa-gift vc-fete-icone" aria-hidden="true"></i>
        <h2 class="mb-2">Félicitations, c'est votre <?= FideliteC::SEUIL ?>e visite !</h2>
        <p>Choisissez votre produit gratuit chez un commerçant partenaire.</p>
        <?php if (empty($fideliteProduits)) { ?>
        <p class="mb-0">Aucun produit disponible pour le moment. Revenez bientôt.</p>
        <?php } else { ?>
        <form method="POST" class="row g-2 justify-content-center">
            <?= champCsrf() ?>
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
    </div>
    <?php } else { ?>
    <div class="vc-billet vc-cadeau mb-5" role="status">
        <div class="corps">
            <span class="vc-logo"><i>VC</i>VilleConnect</span>
            <h2 class="mt-3">Votre cadeau</h2>
            <p class="mb-0"><?= $fidelite['produit'] !== null
                ? htmlspecialchars($fidelite['produit'] . ' chez ' . $fidelite['commerce'])
                : "Ce produit n'est plus proposé." ?></p>
        </div>
        <div class="souche">
            <strong class="vc-cadeau-code" data-vc-fixe><?= htmlspecialchars($fidelite['code']) ?></strong>
            <span>Présentez ce code en caisse.</span>
        </div>
    </div>
    <?php } ?>
<?php } ?>
