<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'Incremental Capstone';
$currentSubPage = 'Capstone 4';
$capstoneProject = $capstoneProjects[3];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php require __DIR__ . '/../includes/capstones/capstone-4-content.php'; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
