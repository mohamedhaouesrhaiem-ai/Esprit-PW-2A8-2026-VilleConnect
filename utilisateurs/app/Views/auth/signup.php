<div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center py-10">
  <div class="mb-5 sm:mb-8">
    <h1 class="sm:text-title-md mb-2 text-title-sm font-semibold text-gray-800 dark:text-white/90">Inscription</h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">Créez votre compte VilleConnect.</p>
  </div>

  <?php if ($errors): ?>
    <div class="mb-5 rounded-lg border border-red-500 bg-red-50 p-4 text-sm text-red-600 dark:border-red-500/30 dark:bg-red-500/15 dark:text-red-500">
      <ul class="list-disc ps-4">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= $base ?>index.php?page=signup" class="space-y-5" data-validate="signup" novalidate>
    <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label for="prenom" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Prénom <span class="text-red-500">*</span></label>
        <input type="text" id="prenom" name="prenom" value="<?= e($old['prenom']) ?>" required autocomplete="given-name" maxlength="50" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      </div>
      <div>
        <label for="nom" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nom <span class="text-red-500">*</span></label>
        <input type="text" id="nom" name="nom" value="<?= e($old['nom']) ?>" required autocomplete="family-name" maxlength="50" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      </div>
    </div>
    <div>
      <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
      <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="100" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
    </div>
    <div>
      <label for="role" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Type de compte <span class="text-red-500">*</span></label>
      <select id="role" name="role" autocomplete="off" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800">
        <option value="Citoyen" <?= $old['role'] === 'Citoyen' ? 'selected' : '' ?>>Citoyen</option>
        <option value="Commerçant" <?= $old['role'] === 'Commerçant' ? 'selected' : '' ?>>Commerçant</option>
      </select>
    </div>
    <div>
      <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Mot de passe <span class="text-red-500">*</span></label>
      <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="8 caractères minimum" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
    </div>
    <div>
      <label for="password_confirm" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Confirmer le mot de passe <span class="text-red-500">*</span></label>
      <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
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

    <!-- Conditions d'utilisation et confidentialité -->
    <div>
      <label class="vc-check" for="accept_terms">
        <input type="checkbox" id="accept_terms" name="accept_terms" value="1" required <?= $old['accept_terms'] ? 'checked' : '' ?> />
        <span>J'ai lu et j'accepte les
          <a href="<?= $base ?>index.php?page=terms" target="_blank" rel="noopener" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Conditions d'utilisation</a>
          et la
          <a href="<?= $base ?>index.php?page=privacy" target="_blank" rel="noopener" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Politique de confidentialité</a>.
          <span class="text-red-500">*</span></span>
      </label>
    </div>
    <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-brand-500 px-4 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">Créer mon compte</button>
  </form>

  <p class="mt-5 text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
    Déjà un compte ?
    <a href="<?= $base ?>index.php?page=signin" class="text-brand-500 hover:text-brand-600 dark:text-brand-400">Se connecter</a>
  </p>
</div>
