<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/page-metadata.php';

portfolio_redirect_page_alias($siteBaseUrl, '/sitemap.php');
$paths = array_keys($portfolioPages);

header('Content-Type: application/xml; charset=utf-8');
header_remove('X-Powered-By');
if ($siteBaseUrl !== PORTFOLIO_LIVE_ORIGIN) {
    header('X-Robots-Tag: noindex, nofollow');
}

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($paths as $path): ?>
    <url>
        <loc><?php echo htmlspecialchars($siteBaseUrl . $path, ENT_XML1, 'UTF-8'); ?></loc>
        <?php if (isset($portfolioLastModified[$path])): ?>
        <lastmod><?php echo htmlspecialchars($portfolioLastModified[$path], ENT_XML1, 'UTF-8'); ?></lastmod>
        <?php endif; ?>
    </url>
<?php endforeach; ?>
</urlset>
