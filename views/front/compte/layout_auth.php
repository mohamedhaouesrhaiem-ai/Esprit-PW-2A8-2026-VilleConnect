<?php require_once __DIR__ . '/../../../includes/front/compte/head.php'; ?>
    <?php $pageLongue = in_array($_GET['page'] ?? '', ['terms', 'privacy']); ?>
    <div class="vc-acces <?= $pageLongue ? 'large' : '' ?>">
      <?php if (!$pageLongue): ?>
      <div class="vc-acces-texte">
        <a href="<?= $base ?>index.php?page=home" class="vc-logo"><i>VC</i>VilleConnect</a>
        <h2>La ville est à vous.</h2>
        <p>Événements, trajets, commerces, signalements : tout passe par un seul compte.</p>
      </div>
      <?php endif; ?>
      <div class="vc-acces-form">
        <?= $content ?>
      </div>
    </div>
<?php require_once __DIR__ . '/../../../includes/front/compte/scripts.php'; ?>
