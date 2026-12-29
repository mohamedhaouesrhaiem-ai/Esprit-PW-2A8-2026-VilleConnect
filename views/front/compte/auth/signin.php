<div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
  <div class="mb-5 sm:mb-8">
    <h1 class="sm:text-title-md mb-2 text-title-sm font-semibold text-gray-800 dark:text-white/90">Connexion</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">Entrez votre email et votre mot de passe pour vous connecter.</p>
  </div>

  <?php if ($flash): ?>
    <div <?= (strpos($flash['message'], 'Compte créé') === 0 || strpos($flash['message'], 'Votre mot de passe a été modifié') === 0) ? 'data-success-fx' : '' ?> class="mb-5 rounded-lg border border-green-500 bg-green-50 p-4 text-sm text-green-600 dark:border-green-500/30 dark:bg-green-500/15 dark:text-green-500"><?= e($flash['message']) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="mb-5 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-600 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-500"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= $base ?>index.php?page=signin" class="space-y-5" data-validate="signin" novalidate>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
    <div>
      <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="exemple@gmail.com" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
    </div>
    <div>
      <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Mot de passe <span class="text-red-500">*</span></label>
      <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Votre mot de passe" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      <p class="mt-1.5 text-end text-sm"><a href="<?= $base ?>index.php?page=forgot-password" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Mot de passe oublié ?</a></p>
    </div>
    <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">Se connecter</button>
  </form>

  <p class="mt-5 text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
    Pas encore de compte ?
    <a href="<?= $base ?>index.php?page=signup" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">S'inscrire</a>
  </p>
</div>
