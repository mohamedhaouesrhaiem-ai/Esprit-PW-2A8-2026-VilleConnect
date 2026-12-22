<?php require_once __DIR__ . '/partials/head.php'; ?>
<?php require_once __DIR__ . '/partials/sidebar.php'; ?>
<main class="vc-admin-main">
    <?php require_once __DIR__ . '/partials/header.php'; ?>
    <div class="content flex-grow-1">
        <?php
        if (isset($viewFile)) {
            require $viewFile;
        } else {
            echo $content;
        }
        ?>
    </div>
    <?php require_once __DIR__ . '/partials/footer.php'; ?>
</main>
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
