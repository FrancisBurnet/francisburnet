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
$isCapstoneHero = $heroHeadingLevel === 'h1'
    && isset($capstoneProject['href'], $capstoneProject['label'], $portfolioPages[$canonicalPath][0])
    && ($canonicalPath ?? null) === '/' . $capstoneProject['href'];
if ($isCapstoneHero) {
    $heroTitle = $portfolioPages[$canonicalPath][0];
    $heroEyebrow = $capstoneProject['label'];
    $heroImageAlt = '';
}
$heroSummaryHtml = $heroSummaryHtml ?? (function_exists('project_capstone_summary_html') ? project_capstone_summary_html() : null);

$heroSourceSet = [];
if (preg_match('~\Aassets/images/([a-z0-9-]+)\.png\z~', $heroImagePath, $heroMaster)) {
    $heroStem = $heroMaster[1] === 'hero-capstone-default' ? 'about-platform-hero' : $heroMaster[1];
    foreach ([480, 800, 1536] as $heroWidth) {
        $heroVariant = "assets/images/$heroStem-$heroWidth.webp";
        if (is_file(__DIR__ . '/../public/' . $heroVariant) || is_file(__DIR__ . '/../httpdocs/' . $heroVariant)) {
            $heroSourceSet[] = "$heroVariant {$heroWidth}w";
        }
    }
}
?>
<section class="hero-image-slot content-card p-3 p-lg-4 mb-4">
    <div class="hero-visual<?php echo $isCapstoneHero ? ' capstone-hero' : ''; ?>">
        <picture class="hero-picture">
            <?php if ($heroSourceSet !== []): ?>
                <source type="image/webp" srcset="<?php echo htmlspecialchars(implode(', ', $heroSourceSet), ENT_QUOTES, 'UTF-8'); ?>"
                    sizes="(min-width: 1400px) 1250px, (min-width: 1200px) 1070px, (min-width: 992px) 880px, (min-width: 768px) 660px, (min-width: 576px) 480px, calc(100vw - 60px)">
            <?php endif; ?>
            <img class="hero-image" src="<?php echo htmlspecialchars($heroImagePath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($heroImageAlt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $heroHeadingLevel === 'h1' ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
        </picture>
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
