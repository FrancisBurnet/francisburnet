<?php
$capstonePath = '/' . $capstoneProject['href'];
$capstoneTitle = $portfolioPages[$capstonePath][0];
$assignmentDirections = require __DIR__ . '/assignment-directions.php';
$outlinePdfPath = $outlinePdfPath ?? $projectPdfPath ?? null;
$hasOutlinePdf = $outlinePdfPath !== null && project_artifact_exists($outlinePdfPath);
$track = null;
foreach ($capstoneProgramGroups as $group) {
    if (in_array($capstoneProject['key'], array_column($group['children'], 'key'), true)) {
        $track = $group;
        break;
    }
}

$crumbs = [['name' => 'Capstones', 'path' => '/incremental-capstone.php']];
if ($track !== null) {
    $crumbs[] = ['name' => $track['label'], 'path' => '/incremental-capstone.php#' . $track['anchor']];
}
$crumbs[] = ['name' => $capstoneTitle, 'path' => $capstonePath];
$breadcrumb = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => array_map(
        static fn(array $crumb, int $index): array => [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $crumb['name'],
            'item' => $siteBaseUrl . $crumb['path'],
        ],
        $crumbs,
        array_keys($crumbs)
    ),
];
?>
<nav class="capstone-breadcrumb" aria-label="Breadcrumb">
    <ol class="breadcrumb mb-2" role="list">
        <?php foreach ($crumbs as $crumb): ?>
            <?php if ($crumb['path'] === $capstonePath): ?>
                <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($crumb['name'], ENT_QUOTES, 'UTF-8'); ?></li>
            <?php else: ?>
                <li class="breadcrumb-item"><a href="<?php echo htmlspecialchars($crumb['path'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($crumb['name'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>
<script type="application/ld+json"><?php echo json_encode($breadcrumb, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
<nav class="capstone-outline border-bottom pb-3 mb-4" aria-label="On this page">
    <ul class="list-unstyled d-flex flex-wrap align-items-center gap-2 gap-md-3 mb-0" role="list">
        <?php if (isset($assignmentDirections)): ?>
            <li><a href="#assignment-directions">Directions</a></li>
        <?php endif; ?>
        <?php if ($hasOutlinePdf): ?>
            <li><a href="#project-directions">Project PDF</a></li>
        <?php endif; ?>
        <li><a href="#requirements-walkthrough">Walkthrough</a></li>
        <li><a href="#data-artifact-links">Data and files</a></li>
        <li><a href="#notebook-evidence">Notebook</a></li>
        <li><a href="#outputs-and-results">Results</a></li>
    </ul>
</nav>
