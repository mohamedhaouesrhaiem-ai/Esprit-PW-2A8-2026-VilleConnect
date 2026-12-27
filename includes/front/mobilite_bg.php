<?php
// La session doit démarrer AVANT d'envoyer du HTML (sinon : « session_start() after headers have been sent »).
require_once __DIR__ . '/session.php';
// Arrière-plan animé du module Trajets : une route avec des voitures de covoiturage
// (conducteur + passagers) qui roulent, des nuages, la silhouette de la ville.
// À inclure juste après le spinner dans les pages du module.
if (!function_exists('mobiliteVoiture')) {
    function mobiliteVoiture($couleur, $classe) {
        return '<svg class="tb-car ' . $classe . '" viewBox="0 0 160 70" aria-hidden="true">'
            . '<path d="M8 48 Q8 36 22 34 L44 32 Q56 12 82 12 L110 12 Q128 14 138 32 L148 36 Q154 40 154 48 L154 52 L8 52 Z" fill="' . $couleur . '"/>'
            . '<path d="M52 32 Q60 18 80 18 L92 18 L92 32 Z" fill="#dff3ff"/>'
            . '<path d="M98 18 L110 18 Q122 20 130 32 L98 32 Z" fill="#dff3ff"/>'
            . '<circle class="tb-head" cx="70" cy="27" r="5" fill="#0B3C5D"/>'
            . '<circle class="tb-head" cx="106" cy="27" r="5" fill="#0B3C5D"/>'
            . '<circle class="tb-head" cx="118" cy="28" r="4.5" fill="#0B3C5D"/>'
            . '<rect x="148" y="40" width="7" height="5" rx="2" fill="#ffd54a"/>'
            . '<g class="tb-wheel" style="transform-origin:38px 54px"><circle cx="38" cy="54" r="11" fill="#222"/><circle cx="38" cy="54" r="5" fill="#aaa"/><path d="M38 47v14M31 54h14" stroke="#555" stroke-width="2"/></g>'
            . '<g class="tb-wheel" style="transform-origin:122px 54px"><circle cx="122" cy="54" r="11" fill="#222"/><circle cx="122" cy="54" r="5" fill="#aaa"/><path d="M122 47v14M115 54h14" stroke="#555" stroke-width="2"/></g>'
            . '</svg>';
    }
}
?>
<link href="../../assets/css/trajets-bg.css" rel="stylesheet">
<div class="trajet-bg" aria-hidden="true">
    <div class="tb-sun"></div>
    <div class="tb-cloud tb-cloud1"></div>
    <div class="tb-cloud tb-cloud2"></div>
    <div class="tb-cloud tb-cloud3"></div>
    <svg class="tb-city" viewBox="0 0 1200 200" preserveAspectRatio="none">
        <path fill="#bcd3e6" d="M0 200V120h50V80h40v40h40V60h50v60h30V90h60v30h50V50h45v70h40V100h60v20h50V70h40v50h60V90h50v30h40V40h50v80h40V95h60v25h50V75h40v45h60V200z"/><rect x="1100" y="120" width="100" height="80" fill="#bcd3e6"/>
        <path fill="#a6c3dc" d="M0 200V150h70V120h50v30h60V130h40v20h70V110h50v40h60V135h50v15h70V120h60v30h60V140h60v10h70V115h50v35h60V130h60v20h60V125h50v25h70V200z"/><rect x="1100" y="150" width="100" height="50" fill="#a6c3dc"/>
    </svg>
    <div class="tb-road">
        <div class="tb-lane"></div>
        <?php echo mobiliteVoiture('#2e9e5b', 'tb-car1'); ?>
        <?php echo mobiliteVoiture('#f28c28', 'tb-car2'); ?>
        <?php echo mobiliteVoiture('#0B3C5D', 'tb-car3'); ?>
        <?php echo mobiliteVoiture('#d94f6b', 'tb-car4'); ?>
    </div>
</div>
