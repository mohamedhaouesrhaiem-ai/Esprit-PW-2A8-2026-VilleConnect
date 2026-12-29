<?php require_once __DIR__ . '/../../includes/back/head.php'; ?>
<?php require_once __DIR__ . '/../../includes/back/sidebar.php'; ?>
<main class="vc-admin-main">
    <?php require_once __DIR__ . '/../../includes/back/header.php'; ?>
    <div class="content flex-grow-1">
        <?php
        if (isset($viewFile)) {
            require $viewFile;
        } else {
            echo $content;
        }
        ?>
    </div>
    <?php require_once __DIR__ . '/../../includes/back/footer.php'; ?>
</main>
<?php require_once __DIR__ . '/../../includes/back/scripts.php'; ?>
