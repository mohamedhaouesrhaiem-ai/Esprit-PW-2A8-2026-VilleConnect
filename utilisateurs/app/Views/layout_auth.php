<?php require_once __DIR__ . '/partials/head.php'; ?>
    <div class="relative z-1 bg-white p-6 sm:p-0 dark:bg-gray-900">
      <div class="relative flex min-h-screen w-full flex-col justify-center sm:p-0 lg:flex-row dark:bg-gray-900">
        <div class="flex w-full flex-1 flex-col lg:w-1/2">
          <?= $content ?>
        </div>

        <div class="relative hidden w-full items-center justify-center bg-brand-950 lg:grid lg:w-1/2 dark:bg-white/5">
          <div class="z-1 flex h-full items-center justify-center">
            <div class="absolute top-0 right-0 -z-1 w-full max-w-62.5 xl:max-w-112.5">
              <img src="<?= $base ?>images/shape/grid-01.svg" alt="" />
            </div>
            <div class="absolute bottom-0 left-0 -z-1 w-full max-w-62.5 rotate-180 xl:max-w-112.5">
              <img src="<?= $base ?>images/shape/grid-01.svg" alt="" />
            </div>
            <div class="flex max-w-xs flex-col items-center">
              <a href="<?= $base ?>index.php?page=home" class="mb-4 block">
                <img width="231" height="48" src="<?= $base ?>images/logo/auth-logo.svg" alt="VilleConnect" />
              </a>
              <p class="text-center text-gray-400 dark:text-white/60">
                Plateforme intelligente de services urbains et de commerce local
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
