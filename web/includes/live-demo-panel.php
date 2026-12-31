<?php

declare(strict_types=1);

$escapeDemoText = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<main id="main-content" class="container portfolio-demo-page py-3 py-lg-4" tabindex="-1">
    <section class="demo-intro mb-3" aria-labelledby="demo-page-heading">
        <h1 class="section-title mb-2" id="demo-page-heading"><?php echo $escapeDemoText($portfolioPages[$canonicalPath][0]); ?></h1>
        <p class="mb-2"><?php echo $escapeDemoText($demoIntro); ?></p>
        <p class="mb-3">Your files and camera frames stay in your browser. <a href="privacy.php#demo-privacy">Demo privacy details</a></p>

        <div class="demo-page-actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dark demo-entry-jump" href="#live-demo">Jump to demo</a>
            <a class="btn btn-primary" href="<?php echo $escapeDemoText($demoAssetUrl); ?>">Open standalone demo</a>
            <a class="btn btn-outline-dark" href="<?php echo $escapeDemoText($projectPageUrl); ?>">View project evidence</a>
            <?php if (isset($lightweightDemoUrl)): ?>
                <a class="btn btn-outline-dark" href="<?php echo $escapeDemoText($lightweightDemoUrl); ?>">Try lightweight benchmark</a>
            <?php endif; ?>
        </div>
    </section>

    <iframe
        id="live-demo"
        src="<?php echo $escapeDemoText($demoAssetUrl . '?view=embed'); ?>"
        class="live-demo-frame"
        data-auto-height-frame
        title="<?php echo $escapeDemoText($demoFrameTitle); ?>"
        loading="lazy"
        allow="camera 'self'"
    ></iframe>
</main>
<script src="assets/js/demo-frame.js?v=2" defer></script>
