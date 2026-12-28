<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($title) ?> | VilleConnect</title>
    <link rel="icon" href="<?= $base ?>assets/img/favicon.ico" />
    <link href="<?= $base ?>assets/css/compte.css" rel="stylesheet" />
    <link href="<?= $base ?>assets/css/compte-extra.css" rel="stylesheet" />
<!-- Thème VilleConnect : vidéo 3D, boutons, FR/EN -->
<link href="<?= SITE_URL ?>assets/css/vc.css" rel="stylesheet">
<script src="<?= SITE_URL ?>assets/js/vc-lang.js"></script>
<script src="<?= SITE_URL ?>assets/js/vc.js"></script>
  </head>
  <body
    x-data="{ page: '<?= e($currentPage) ?>', 'loaded': true, 'darkMode': false, 'stickyMenu': false, 'sidebarToggle': false, 'scrollTop': false }"
    x-init="
         darkMode = localStorage.getItem('vc_mode') !== 'jour';
         $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)))"
    @vc-mode.window="darkMode = $event.detail !== 'jour'"
    :class="{'dark bg-gray-900': darkMode === true}"
  >
    <div
      id="vc-chargement" x-show="loaded"
      x-init="window.addEventListener('DOMContentLoaded', () => {setTimeout(() => loaded = false, 500)})"
      class="fixed top-0 left-0 z-999999 flex h-screen w-screen items-center justify-center bg-white dark:bg-black"
    >
      <div class="h-16 w-16 animate-spin rounded-full border-4 border-solid border-brand-500 border-t-transparent"></div>
    </div>
<noscript><style>#vc-chargement { display: none !important; }</style></noscript><!-- sans JavaScript, la page reste utilisable -->
