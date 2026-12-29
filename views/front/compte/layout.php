<?php require_once __DIR__ . '/../../../includes/front/compte/head.php'; ?>
    <div class="flex h-screen overflow-hidden">
      <?php require_once __DIR__ . '/../../../includes/front/compte/sidebar.php'; ?>

      <div class="relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto">
        <?php require_once __DIR__ . '/../../../includes/front/compte/header.php'; ?>

        <main id="main-content" class="flex-1">
          <div class="mx-auto max-w-(--breakpoint-2xl) p-4 pb-20 md:p-6 md:pb-6">
            <?php if ($flash): ?>
              <div class="mb-6 rounded-lg border p-4 text-sm <?= $flash['type'] === 'success'
                  ? 'border-green-500 bg-green-50 text-green-600 dark:border-green-500/30 dark:bg-green-500/15 dark:text-green-500'
                  : 'border-red-500 bg-red-50 text-red-600 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-500' ?>">
                <?= e($flash['message']) ?>
              </div>
            <?php endif; ?>
            <?= $content ?>
          </div>
        </main>

        <?php require_once __DIR__ . '/../../../includes/front/compte/footer.php'; ?>
      </div>
    </div>
<?php require_once __DIR__ . '/../../../includes/front/compte/scripts.php'; ?>
