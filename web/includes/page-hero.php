<?php

declare(strict_types=1);

require_once __DIR__ . '/artifact-helpers.php';

$heroImagePath = $heroImagePath ?? 'assets/images/hero-capstone-default.png';
$heroImageAlt = $heroImageAlt ?? 'Technology portfolio hero image';
$heroTitle = $heroTitle ?? 'Capstone Project';
$heroEyebrow = $heroEyebrow ?? null;
$heroSubtitle = $heroSubtitle ?? null;
$heroShowSummaryCard = $heroShowSummaryCard ?? ($heroSubtitle === null || trim((string) $heroSubtitle) === '');
$heroHeadingLevel = strtolower((string) ($heroHeadingLevel ?? 'h1'));
if (!in_array($heroHeadingLevel, ['h1', 'h2'], true)) {
    $heroHeadingLevel = 'h1';
}
$heroSummaryHtml = $heroSummaryHtml ?? (function_exists('project_capstone_summary_html') ? project_capstone_summary_html() : null);
?>
<section class="hero-image-slot content-card p-3 p-lg-4 mb-4">
    <div class="hero-visual">
        <img class="hero-image" src="<?php echo htmlspecialchars($heroImagePath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($heroImageAlt, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async">
        <div class="hero-overlay">
            <?php if ($heroEyebrow !== null && $heroEyebrow !== ''): ?>
                <p class="hero-overlay-eyebrow"><?php echo htmlspecialchars($heroEyebrow, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <<?php echo $heroHeadingLevel; ?> class="hero-overlay-title"><?php echo htmlspecialchars($heroTitle, ENT_QUOTES, 'UTF-8'); ?></<?php echo $heroHeadingLevel; ?>>
            <?php if ($heroSubtitle !== null && $heroSubtitle !== ''): ?>
                <p class="hero-overlay-subtitle"><?php echo htmlspecialchars($heroSubtitle, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($heroShowSummaryCard && $heroSummaryHtml !== null): ?>
        <div class="evidence-card capstone-summary-card p-3 mt-3">
            <span class="artifact-label capstone-summary-label mb-2">Capstone Summary</span>
            <div class="capstone-summary-copy mb-0"><?php echo $heroSummaryHtml; ?></div>
        </div>
    <?php endif; ?>
</section>
