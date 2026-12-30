<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'Incremental Capstone';
$currentSubPage = 'Capstone 1';
$capstoneProject = $capstoneProjects[0];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php require __DIR__ . '/../includes/capstones/capstone-1-content.php'; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
