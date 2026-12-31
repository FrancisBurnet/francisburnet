<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Incremental Capstone';
$currentSubPage = 'Mask Model Comparison';
$pageDescription = 'Experimental browser comparison for the three-class face mask capstone.';
$modelPanels = [
    ['engine' => 'capstone', 'title' => 'ResNet50', 'summary' => 'Published capstone model with smaller browser weights.'],
    ['engine' => 'optimized', 'title' => 'MobileNetV2', 'summary' => 'Experimental, smaller browser export.'],
    ['engine' => 'tm', 'title' => 'Teachable Machine', 'summary' => 'Separate benchmark model.'],
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <section class="content-card p-4 p-lg-5 mb-4">
        <h1 class="section-title">Mask Model Comparison</h1>
        <p>Three browser exports from the Session 10 face mask project. Each uses the same set of built-in test images, with optional image upload or camera input. The MobileNetV2 export is experimental and does not replace the published ResNet50 demo.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dark" href="capstone-session-10.php">Capstone evidence</a>
            <a class="btn btn-outline-dark" href="face-mask-demo.php">Published mask demo</a>
        </div>
    </section>

    <?php foreach ($modelPanels as $panel): ?>
        <?php
        $title = htmlspecialchars($panel['title'], ENT_QUOTES, 'UTF-8');
        $url = '/assets/demos/session-10-maskdetector.html?' . http_build_query(
            ['engine' => $panel['engine']],
            '',
            '&',
            PHP_QUERY_RFC3986
        );
        $url = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        ?>
        <details class="content-card live-demo-section mb-3" data-demo-disclosure>
            <summary class="fw-semibold"><?php echo $title; ?></summary>
            <p class="mt-2 mb-2"><?php echo htmlspecialchars($panel['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="mb-0"><a href="<?php echo $url; ?>">Open <?php echo $title; ?> standalone</a></p>
            <iframe class="live-demo-frame mt-2" data-auto-height-frame data-src="<?php echo $url; ?>" title="<?php echo $title; ?> mask classifier" allow="camera 'self'" hidden></iframe>
        </details>
    <?php endforeach; ?>
</main>
<script src="assets/js/demo-frame.js?v=3" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
