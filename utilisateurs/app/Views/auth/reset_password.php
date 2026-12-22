<div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
  <div class="mb-5 sm:mb-8">
    <h1 class="sm:text-title-md mb-2 text-title-sm font-semibold text-gray-800 dark:text-white/90">Nouveau mot de passe</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">Choisissez un nouveau mot de passe pour votre compte.</p>
  </div>

  <?php if (!$valid): ?>
    <div class="mb-5 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-600 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-500">
      Ce lien de réinitialisation est invalide ou a expiré. Faites une nouvelle demande.
    </div>
    <a href="<?= $base ?>index.php?page=forgot-password" class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">Nouvelle demande</a>
  <?php else: ?>
    <?php if ($errors): ?>
      <div class="mb-5 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-600 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-500">
        <ul class="list-disc ps-4">
          <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= $base ?>index.php?page=reset-password" class="space-y-5" data-validate="reset" novalidate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
      <input type="hidden" name="token" value="<?= e($token) ?>" />
      <div>
        <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nouveau mot de passe <span class="text-red-500">*</span></label>
        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="8 caractères minimum" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      </div>
      <div>
        <label for="password_confirm" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Confirmer le mot de passe <span class="text-red-500">*</span></label>
        <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      </div>
      <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">Enregistrer le mot de passe</button>
    </form>
  <?php endif; ?>

  <p class="mt-5 text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
    <a href="<?= $base ?>index.php?page=signin" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Retour à la connexion</a>
  </p>
</div>
