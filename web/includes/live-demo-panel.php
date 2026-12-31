<?php

declare(strict_types=1);

$escapeDemoText = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$demoFrameUrl = $demoAssetUrl . (str_contains($demoAssetUrl, '?') ? '&' : '?') . 'view=embed';
?>
<main id="main-content" class="container portfolio-demo-page py-3 py-lg-4" tabindex="-1">
    <section class="demo-intro mb-3" aria-labelledby="demo-page-heading">
        <h1 class="section-title mb-2" id="demo-page-heading"><?php echo $escapeDemoText($portfolioPages[$canonicalPath][0]); ?></h1>
        <p class="mb-2"><?php echo $escapeDemoText($demoIntro); ?></p>
        <p class="mb-3">Your files and camera frames stay in your browser. <a href="privacy.php#demo-privacy">Demo privacy details</a></p>

        <?php if (isset($demoModelChoices)): ?>
            <nav aria-label="Face mask model" class="demo-page-actions d-flex flex-wrap gap-2 mb-2">
                <?php foreach ($demoModelChoices as $choice): ?>
                    <a class="btn <?php echo $choice['current'] ? 'btn-primary' : 'btn-outline-dark'; ?>"
                       href="<?php echo $escapeDemoText($choice['href']); ?>"<?php if ($choice['current']): ?> aria-current="true"<?php endif; ?>><?php echo $escapeDemoText($choice['label']); ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <div class="demo-page-actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dark demo-entry-jump" href="#live-demo">Jump to demo</a>
            <a class="btn <?php echo isset($demoModelChoices) ? 'btn-outline-dark' : 'btn-primary'; ?>" href="<?php echo $escapeDemoText($demoAssetUrl); ?>">Open standalone demo</a>
            <a class="btn btn-outline-dark" href="<?php echo $escapeDemoText($projectPageUrl); ?>">View project evidence</a>
        </div>
    </section>

    <section id="live-demo" class="demo-entry-target" aria-label="Embedded demo" tabindex="-1">
        <iframe
            src="<?php echo $escapeDemoText($demoFrameUrl); ?>"
            class="live-demo-frame"
            data-auto-height-frame
            title="<?php echo $escapeDemoText($demoFrameTitle); ?>"
            loading="lazy"
            allow="camera 'self'"
        ></iframe>
    </section>
</main>
<script src="assets/js/demo-frame.js?v=3" defer></script>
