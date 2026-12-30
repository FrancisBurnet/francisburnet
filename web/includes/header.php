<?php

declare(strict_types=1);

require __DIR__ . '/page-metadata.php';

$currentPage = $currentPage ?? '';
$currentSubPage = $currentSubPage ?? '';
$siteKicker = $siteKicker ?? 'Applied Data Science Portfolio';
$siteName = $siteName ?? 'Incremental Capstone Studio';
$siteTagline = $siteTagline ?? '';
$siteBaseUrl = rtrim((string) ($siteBaseUrl ?? 'https://francisburnet.com'), '/');
$headerHeadshotPath = $headerHeadshotPath ?? null;
$headerHeadshotAlt = $headerHeadshotAlt ?? 'Site headshot';
$pageRobots = trim((string) ($pageRobots ?? ''));
$themeColor = $themeColor ?? '#050d1a';
$headExtras = $headExtras ?? '';
$baseHref = $baseHref ?? '';
$stylesPathCandidates = [
    __DIR__ . '/../public/assets/css/styles.css',
    __DIR__ . '/../httpdocs/assets/css/styles.css',
];
$stylesVersion = '1';
foreach ($stylesPathCandidates as $stylesPath) {
    if (is_file($stylesPath)) {
        $stylesVersion = (string) filemtime($stylesPath);
        break;
    }
}

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$requestPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '/');
$homepageAlias = $requestPath === '/index.php';
if ($requestPath === '' || $requestPath === '/index.php') {
    $requestPath = '/';
}
$canonicalPath = $canonicalPath ?? $requestPath;
$metadata = $portfolioPages[$canonicalPath] ?? null;
$wwwHost = strcasecmp((string) ($_SERVER['HTTP_HOST'] ?? ''), 'www.francisburnet.com') === 0;
$isPageView = in_array((string) ($_SERVER['REQUEST_METHOD'] ?? ''), ['GET', 'HEAD'], true);
if ($isPageView && $metadata !== null && ($homepageAlias || $wwwHost || $canonicalPath !== $requestPath)) {
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . $siteBaseUrl . $canonicalPath . ($query !== '' ? '?' . $query : ''), true, 301);
    exit;
}
$pageLabel = $metadata[0] ?? ($currentSubPage !== '' ? $currentSubPage : $currentPage);
$pageTitle = $pageTitle ?? ($canonicalPath === '/' ? $siteName . ' | ' . $pageLabel : ($pageLabel !== '' ? $pageLabel . ' | ' : '') . $siteName);
$pageDescription = trim((string) ($pageDescription ?? $metadata[1] ?? $siteTagline));
$pageDescription = preg_replace('/\s+/', ' ', $pageDescription) ?? $pageDescription;
$canonicalUrl = $canonicalUrl ?? ($siteBaseUrl . (str_starts_with((string) $canonicalPath, '/') ? $canonicalPath : '/' . $canonicalPath));
$shareCard = $portfolioShareRoutes[$canonicalPath] ?? null;
[$socialImageAlt, $socialImageWidth, $socialImageHeight] = $portfolioShareCards[$shareCard ?? ''] ?? ['Francis Burnet monogram', 1000, 1000];
$socialImageUrl = $siteBaseUrl . ($shareCard !== null ? '/assets/images/share/' . $shareCard . '.jpg' : '/assets/images/fb-monogram.png');
$socialImageType = $shareCard !== null ? 'image/jpeg' : 'image/png';
$twitterCard = $socialImageWidth > $socialImageHeight ? 'summary_large_image' : 'summary';
$scriptName = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$defaultNoIndexScripts = [
    'artifact.php',
    'capstone-template.php',
    'session-10-mask-test.php',
    'session-10-sample.php',
    'vessel-sample.php',
];
if ($pageRobots === '' && in_array($scriptName, $defaultNoIndexScripts, true)) {
    $pageRobots = 'noindex, nofollow';
}
if ($pageRobots === '') {
    $pageRobots = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
}

if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Permitted-Cross-Domain-Policies: none');
    header('Permissions-Policy: camera=(self), microphone=(self), geolocation=(), payment=(), usb=()');
    header('X-Robots-Tag: ' . $pageRobots);

    $httpsEnabled = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    if ($httpsEnabled) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ($baseHref !== ''): ?>
        <base href="<?php echo htmlspecialchars($baseHref, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="robots" content="<?php echo htmlspecialchars($pageRobots, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta name="theme-color" content="<?php echo htmlspecialchars((string) $themeColor, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="canonical" href="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="<?php echo htmlspecialchars($siteBaseUrl . '/sitemap.php', ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:site_name" content="<?php echo htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($socialImageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image:type" content="<?php echo $socialImageType; ?>">
    <meta property="og:image:width" content="<?php echo $socialImageWidth; ?>">
    <meta property="og:image:height" content="<?php echo $socialImageHeight; ?>">
    <meta property="og:image:alt" content="<?php echo htmlspecialchars($socialImageAlt, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:card" content="<?php echo $twitterCard; ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:image" content="<?php echo htmlspecialchars($socialImageUrl, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="twitter:image:alt" content="<?php echo htmlspecialchars($socialImageAlt, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="assets/images/fb-monogram.png">
    <link href="assets/css/styles.css?v=<?php echo rawurlencode($stylesVersion); ?>" rel="stylesheet">
    <?php echo $headExtras; ?>
</head>
<body<?php echo $canonicalPath === '/' ? ' class="portfolio-home-page"' : ''; ?>>
<a class="skip-link" href="#main-content">Skip to main content</a>
<header class="hero-shell<?php echo $canonicalPath === '/' ? ' hero-shell--compact' : ''; ?>">
    <div class="container py-3 py-lg-4">
        <div class="header-layout d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-start align-items-lg-center">
            <a href="/" class="header-logo-link">
                <img
                    src="assets/images/fb-wordmark.webp"
                    width="720" height="178"
                    alt="Francis Burnet – AI Engineering Portfolio"
                    class="header-logo-long"
                    decoding="async"
                >
            </a>
            <?php if ($siteTagline && $canonicalPath !== '/'): ?>
                <p class="header-page-tagline mb-0"><?php echo htmlspecialchars($siteTagline, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <?php if ($headerHeadshotPath !== null): ?>
                <div class="header-headshot-shell">
                    <img class="header-headshot" src="<?php echo htmlspecialchars($headerHeadshotPath, ENT_QUOTES, 'UTF-8'); ?>" width="400" height="400" alt="<?php echo htmlspecialchars($headerHeadshotAlt, ENT_QUOTES, 'UTF-8'); ?>" decoding="async">
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
