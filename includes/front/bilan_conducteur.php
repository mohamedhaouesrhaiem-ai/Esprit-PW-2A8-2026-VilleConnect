<?php /* $bilan vient de AvisTrajetC::getBilan() */ ?>
<div class="tr-bilan bg-light rounded">
    <div><i class="fa fa-award"></i><strong><?= htmlspecialchars($bilan['niveau']) ?></strong><small>Niveau</small></div>
    <div><i class="fa fa-users"></i><strong><?= (int) $bilan['passagers'] ?></strong><small>Passagers transportés</small></div>
    <div><i class="fa fa-road"></i><strong><?= nombreFr($bilan['km'], 0) ?> km</strong><small>Kilomètres partagés</small></div>
    <div><i class="fa fa-leaf"></i><strong><?= nombreFr($bilan['co2']) ?> kg</strong><small>CO₂ économisé (estimation)</small></div>
</div>
