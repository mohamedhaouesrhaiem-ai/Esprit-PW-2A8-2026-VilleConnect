    <!-- Vérification anti-robot : case Turnstile, ou code image si Cloudflare n'est pas joignable (assets/js/captcha.js) -->
    <div id="turnstile" data-cle="<?= e(Captcha::siteKey()) ?>" hidden>
      <div id="turnstile-case"></div>
      <button type="button" id="turnstile-secours" class="vc-lien">Utiliser un code image</button>
    </div>
    <div id="captcha-image">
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
