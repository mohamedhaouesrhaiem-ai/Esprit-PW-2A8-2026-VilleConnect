<?php require_once __DIR__ . '/../partials/breadcrumb.php'; ?>

<div class="space-y-6">
  <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
    <div class="flex flex-col items-center gap-5 sm:flex-row">
      <?php if (!empty($profil['photo'])): ?>
        <img src="<?= $base ?>uploads/<?= e($profil['photo']) ?>" alt="Photo de profil" class="size-20 rounded-full border border-gray-200 object-cover dark:border-gray-800" />
      <?php else: ?>
        <div class="flex size-20 items-center justify-center rounded-full bg-brand-50 text-2xl font-semibold text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
          <?= e(mb_strtoupper(mb_substr($authUser['prenom'], 0, 1) . mb_substr($authUser['nom'], 0, 1))) ?>
        </div>
      <?php endif; ?>
      <div class="text-center sm:text-start">
        <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90"><?= e($authUser['prenom'] . ' ' . $authUser['nom']) ?></h4>
        <p class="text-sm text-gray-500 dark:text-gray-400"><?= e($authUser['role']) ?> &middot; <?= e($authUser['email']) ?></p>
      </div>
    </div>
  </div>

  <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
    <h4 class="mb-5 text-lg font-semibold text-gray-800 dark:text-white/90">Informations personnelles</h4>
    <form method="post" action="<?= $base ?>index.php?page=profile-update" enctype="multipart/form-data" class="space-y-5" data-validate="profile" novalidate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
          <label for="prenom" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Prénom</label>
          <input type="text" id="prenom" name="prenom" value="<?= e($authUser['prenom']) ?>" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
        </div>
        <div>
          <label for="nom" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nom</label>
          <input type="text" id="nom" name="nom" value="<?= e($authUser['nom']) ?>" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
        </div>
        <div>
          <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email</label>
          <input type="email" id="email" value="<?= e($authUser['email']) ?>" disabled class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800 opacity-60" />
        </div>
        <div>
          <label for="telephone" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Téléphone</label>
          <input type="text" id="telephone" name="telephone" value="<?= e($profil['telephone']) ?>" placeholder="+216 20 123 456" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
        </div>
      </div>
      <div>
        <label for="adresse" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Adresse</label>
        <input type="text" id="adresse" name="adresse" value="<?= e($profil['adresse']) ?>" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
      </div>
      <div>
        <label for="bio" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Bio</label>
        <textarea id="bio" name="bio" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800"><?= e($profil['bio']) ?></textarea>
      </div>
      <div>
        <label for="photo" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Photo de profil (JPG, PNG ou WEBP, 2 Mo max)</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-500 file:mr-4 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-medium file:text-brand-500 hover:file:bg-brand-100 dark:text-gray-400" />
      </div>
      <button type="submit" class="rounded-lg bg-brand-500 px-5 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">Enregistrer</button>
    </form>
  </div>

  <div class="rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-800 dark:bg-white/3">
    <h4 class="mb-5 text-lg font-semibold text-gray-800 dark:text-white/90">Changer le mot de passe</h4>
    <form method="post" action="<?= $base ?>index.php?page=password-update" class="space-y-5" data-validate="password" novalidate>
      <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div>
          <label for="current_password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Mot de passe actuel</label>
          <input type="password" id="current_password" name="current_password" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
        </div>
        <div>
          <label for="new_password" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nouveau mot de passe</label>
          <input type="password" id="new_password" name="new_password" required minlength="8" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
        </div>
        <div>
          <label for="new_password_confirm" class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Confirmer</label>
          <input type="password" id="new_password_confirm" name="new_password_confirm" required class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/10 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" />
        </div>
      </div>
      <button type="submit" class="rounded-lg bg-brand-500 px-5 py-3 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600">Changer le mot de passe</button>
    </form>
  </div>
</div>
