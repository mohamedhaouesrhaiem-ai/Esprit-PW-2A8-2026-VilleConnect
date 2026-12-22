<?php
$isAdmin = ($authUser['role'] ?? '') === 'Administrateur';

$menu = [
    [
        'key' => 'users',
        'label' => 'Utilisateurs',
        'admin' => true,
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm12 8v-1a4 4 0 0 0-3-3.87M16 4.13a3.5 3.5 0 0 1 0 6.74"/>',
    ],
    [
        'key' => 'profile',
        'label' => 'Mon profil',
        'admin' => false,
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>',
    ],
];
?>
<a class="sr-only" href="#main-content">Aller au contenu principal</a>
<div
  x-cloak
  x-show="sidebarToggle"
  class="fixed inset-0 z-99 bg-gray-900/50 backdrop-blur-xs xl:hidden"
  aria-hidden="true"
  @click="sidebarToggle = false"
  x-transition.opacity
></div>

<aside
  x-cloak
  :class="sidebarToggle ? 'translate-x-0 xl:w-22.5' : '-translate-x-full rtl:translate-x-full'"
  class="sidebar fixed top-0 left-0 z-9999 flex h-screen w-72.5 flex-col border-r border-gray-200 bg-white px-5 transition-all duration-300 xl:static xl:translate-x-0 rtl:right-0 rtl:left-auto rtl:border-r-0 rtl:border-l dark:border-gray-800 dark:bg-black"
  @click.outside="if (window.innerWidth < 1280) sidebarToggle = false"
  aria-label="Navigation latérale"
>
  <div
    :class="sidebarToggle ? 'xl:justify-center' : 'justify-between'"
    class="sidebar-header flex items-center gap-2 py-8"
  >
    <a href="<?= $base ?>index.php?page=home">
      <span class="sr-only">Accueil</span>
      <span class="logo" :class="sidebarToggle ? 'xl:hidden' : ''">
        <img class="h-10 w-37.5 dark:hidden" src="<?= $base ?>images/logo/logo.svg" alt="VilleConnect" />
        <img class="hidden h-10 w-37.5 dark:block" src="<?= $base ?>images/logo/logo-dark.svg" alt="VilleConnect" />
      </span>
      <img
        class="logo-icon size-8"
        :class="sidebarToggle ? 'xl:block hidden' : 'hidden'"
        src="<?= $base ?>images/logo/logo-icon.svg"
        alt="VilleConnect"
      />
    </a>
  </div>

  <div class="no-scrollbar flex flex-1 flex-col overflow-y-auto duration-300 ease-linear">
    <nav aria-label="Menu principal">
      <h3 class="mb-4 text-xs leading-5 text-gray-400 uppercase">
        <span class="menu-group-title" :class="sidebarToggle ? 'xl:hidden' : ''">Menu</span>
      </h3>
      <ul class="mb-6 flex flex-col gap-1">
        <?php foreach ($menu as $item): ?>
          <?php if ($item['admin'] && !$isAdmin) continue; ?>
          <?php $active = ($currentPage === $item['key']); ?>
          <li>
            <a
              href="<?= $base ?>index.php?page=<?= $item['key'] ?>"
              class="group menu-item <?= $active ? 'menu-item-active' : 'menu-item-inactive' ?>"
            >
              <svg
                class="<?= $active ? 'menu-item-icon-active' : 'menu-item-icon-inactive' ?>"
                width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                xmlns="http://www.w3.org/2000/svg"
              >
                <?= $item['icon'] ?>
              </svg>
              <span class="menu-item-text" :class="sidebarToggle ? 'xl:hidden' : ''"><?= e($item['label']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

      <h3 class="mb-4 text-xs leading-5 text-gray-400 uppercase">
        <span class="menu-group-title" :class="sidebarToggle ? 'xl:hidden' : ''">VilleConnect</span>
      </h3>
      <ul class="mb-6 flex flex-col gap-1">
        <?php if ($isAdmin): ?>
        <li>
          <a href="<?= SITE_URL ?>Views/back/index.php" class="group menu-item menu-item-inactive">
            <svg class="menu-item-icon-inactive" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" xmlns="http://www.w3.org/2000/svg">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16v14H4zM4 9h16M9 9v10"/>
            </svg>
            <span class="menu-item-text" :class="sidebarToggle ? 'xl:hidden' : ''">Back Office</span>
          </a>
        </li>
        <?php else: ?>
        <li>
          <a href="<?= SITE_URL ?>Views/front/events.php" class="group menu-item menu-item-inactive">
            <svg class="menu-item-icon-inactive" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" xmlns="http://www.w3.org/2000/svg">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 11l9-7 9 7M5 10v10h14V10"/>
            </svg>
            <span class="menu-item-text" :class="sidebarToggle ? 'xl:hidden' : ''">Retour au site</span>
          </a>
        </li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</aside>
