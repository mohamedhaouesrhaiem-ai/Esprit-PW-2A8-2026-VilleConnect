<div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
  <div class="mb-5 sm:mb-8">
    <h1 class="sm:text-title-md mb-2 text-title-sm font-semibold text-gray-800 dark:text-white/90">Mot de passe oublié</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">Entrez l'email de votre compte : nous vous donnerons un lien pour choisir un nouveau mot de passe.</p>
  </div>

  <?php if ($errors): ?>
    <div class="mb-5 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-600 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-500">
      <ul class="list-disc ps-4">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($sent): ?>
    <div class="mb-5 rounded-lg border border-green-500 bg-green-50 p-4 text-sm text-green-600 dark:border-green-500/30 dark:bg-green-500/15 dark:text-green-500">
      Si un compte actif existe avec l'adresse <strong><?= e($email) ?></strong>, un lien de réinitialisation valable 1 heure lui a été envoyé.
    </div>
    <?php if ($demoLink): ?>
      <div class="mb-5 rounded-lg border border-gray-300 p-4 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-400">
        <p class="mb-2 font-medium">Mode démonstration (XAMPP n'envoie pas d'emails) : voici le lien qui serait envoyé.</p>
        <a href="<?= e($demoLink) ?>" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Réinitialiser mon mot de passe</a>
      </div>
    <?php endif; ?>
  <?php else: ?>
  <form method="post" action="<?= $base ?>index.php?page=forgot-password" class="space-y-5" data-validate="forgot" novalidate>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
    <div>
      <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="exemple@gmail.com" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
    </div>
    <!-- Vérification anti-robot -->
    <div>
      <label for="captcha" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Vérification <span class="text-red-500">*</span></label>
      <?php if ($captcha['mode'] === 'image'): ?>
        <div class="vc-captcha">
          <img id="captcha-img" src="<?= $base ?>index.php?page=captcha&amp;t=<?= time() ?>" width="162" height="54" alt="Code de vérification à recopier" data-base="<?= e($base) ?>" />
          <button type="button" class="vc-captcha-refresh" data-captcha-refresh title="Afficher un autre code" aria-label="Afficher un autre code">&#x21bb; Autre code</button>
        </div>
        <p class="vc-hint">Recopiez les 5 caractères de l'image (majuscules ou minuscules).</p>
        <input type="text" id="captcha" name="captcha" required autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="5" placeholder="Code de l'image" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      <?php else: ?>
        <p class="vc-hint vc-question"><?= e($captcha['question']) ?></p>
        <input type="text" id="captcha" name="captcha" required autocomplete="off" inputmode="numeric" maxlength="3" placeholder="Votre réponse" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      <?php endif; ?>
    </div>
    <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">Recevoir le lien</button>
  </form>
  <?php endif; ?>

  <p class="mt-5 text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
    <a href="<?= $base ?>index.php?page=signin" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Retour à la connexion</a>
  </p>
</div>
