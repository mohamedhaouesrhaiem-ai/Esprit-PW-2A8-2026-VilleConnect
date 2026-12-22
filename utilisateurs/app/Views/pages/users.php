<?php require_once __DIR__ . '/../partials/breadcrumb.php'; ?>

<div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
  <div class="border-b border-gray-100 px-5 py-4 sm:px-6 dark:border-white/5">
    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">Liste des utilisateurs (<?= count($users) ?>)</h3>
  </div>
  <div class="max-w-full overflow-x-auto">
    <table class="min-w-full">
      <thead class="border-b border-gray-100 dark:border-white/5">
        <tr>
          <th class="px-5 py-3 text-start sm:px-6"><p class="text-xs font-medium text-gray-500 dark:text-gray-400">Utilisateur</p></th>
          <th class="px-5 py-3 text-start sm:px-6"><p class="text-xs font-medium text-gray-500 dark:text-gray-400">Rôle</p></th>
          <th class="px-5 py-3 text-start sm:px-6"><p class="text-xs font-medium text-gray-500 dark:text-gray-400">Statut</p></th>
          <th class="px-5 py-3 text-start sm:px-6"><p class="text-xs font-medium text-gray-500 dark:text-gray-400">Inscrit le</p></th>
          <th class="px-5 py-3 text-start sm:px-6"><p class="text-xs font-medium text-gray-500 dark:text-gray-400">Actions</p></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
        <?php foreach ($users as $u): ?>
          <?php $isMe = ((int) $u['id'] === (int) $authUser['id']); ?>
          <tr>
            <td class="px-5 py-4 text-start sm:px-6">
              <span class="block text-sm font-medium text-gray-800 dark:text-white/90"><?= e($u['prenom'] . ' ' . $u['nom']) ?></span>
              <span class="block text-xs text-gray-500 dark:text-gray-400"><?= e($u['email']) ?></span>
            </td>
            <td class="px-5 py-4 text-start sm:px-6">
              <?php if ($isMe): ?>
                <span class="text-sm text-gray-700 dark:text-gray-400"><?= e($u['role']) ?> (vous)</span>
              <?php else: ?>
                <form method="post" action="<?= $base ?>index.php?page=user-role">
                  <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>" />
                  <select name="role_id" onchange="this.form.submit()" class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <?php foreach ($roles as $r): ?>
                      <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === (int) $u['role_id'] ? 'selected' : '' ?>><?= e($r['nom']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              <?php endif; ?>
            </td>
            <td class="px-5 py-4 text-start sm:px-6">
              <?php if ($u['statut'] === 'actif'): ?>
                <span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-600 dark:bg-green-500/15 dark:text-green-500">Actif</span>
              <?php else: ?>
                <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-600 dark:bg-red-500/15 dark:text-red-500">Bloqué</span>
              <?php endif; ?>
            </td>
            <td class="px-5 py-4 text-start text-sm text-gray-500 sm:px-6 dark:text-gray-400"><?= e(date('d/m/Y', strtotime($u['date_creation']))) ?></td>
            <td class="px-5 py-4 text-start sm:px-6">
              <?php if (!$isMe): ?>
                <div class="flex flex-wrap gap-2">
                  <form method="post" action="<?= $base ?>index.php?page=user-status">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>" />
                    <button type="submit" class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-white/5">
                      <?= $u['statut'] === 'actif' ? 'Bloquer' : 'Débloquer' ?>
                    </button>
                  </form>
                  <form method="post" action="<?= $base ?>index.php?page=user-delete" onsubmit="return confirm('Supprimer cet utilisateur ?')">
                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>" />
                    <input type="hidden" name="id" value="<?= (int) $u['id'] ?>" />
                    <button type="submit" class="rounded-lg border border-red-300 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:text-red-500 dark:hover:bg-red-500/15">Supprimer</button>
                  </form>
                </div>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
