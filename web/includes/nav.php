<?php

declare(strict_types=1);

$navItems = $navItems ?? [];
$currentPage = $currentPage ?? '';
$currentSubPage = $currentSubPage ?? '';
$navPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
if ($navPath === '/index.php') {
    $navPath = '/';
}
$markedCurrentLink = false;
$matchesCurrentPath = static fn(string $href): bool => !str_contains($href, '#') && $navPath === '/' . ltrim($href, '/');
$isCurrentLink = static function (string $href) use ($matchesCurrentPath, &$markedCurrentLink): bool {
    if ($markedCurrentLink || !$matchesCurrentPath($href)) {
        return false;
    }
    return $markedCurrentLink = true;
};
?>
<nav class="navbar navbar-expand-lg nav-shell sticky-top" aria-label="Primary">
    <div class="container">
        <a class="navbar-brand me-3" tabindex="0" href="/">
            <img src="assets/images/fb-nav-mark.webp" width="96" height="96" alt="Francis Burnet home" class="nav-brand-logo" decoding="async">
        </a>
        <details class="nav-fallback" data-nav-fallback>
            <summary class="navbar-toggler nav-fallback-toggle">
                <span class="navbar-toggler-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Site navigation</span>
            </summary>
            <ul class="navbar-nav gap-1" role="list">
                <?php foreach ($navItems as $item): ?>
                    <li class="nav-item">
                        <a class="nav-link" tabindex="0" href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $matchesCurrentPath($item['href']) ? 'aria-current="page"' : ''; ?>>
                            <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </details>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation" data-nav-enhanced hidden>
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav" data-nav-enhanced hidden>
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <?php foreach ($navItems as $itemIndex => $item): ?>
                    <?php
                    $hasChildren = !empty($item['children']);
                    $childActive = false;
                    $childrenAreGrouped = $hasChildren && isset($item['children'][0]['children']);
                    if ($hasChildren) {
                        foreach ($item['children'] as $child) {
                            if ($childrenAreGrouped) {
                                foreach ($child['children'] as $grandchild) {
                                    if (strcasecmp($currentSubPage, $grandchild['label']) === 0) {
                                        $childActive = true;
                                        break 2;
                                    }
                                }
                            } elseif (strcasecmp($currentSubPage, $child['label']) === 0) {
                                $childActive = true;
                                break;
                            }
                        }
                    }
                    $active = strcasecmp($currentPage, $item['label']) === 0 || $childActive ? 'active' : '';
                    $dropdownId = 'nav-section-' . $itemIndex;
                    ?>
                    <?php if ($hasChildren): ?>
                        <li class="nav-item dropdown<?php echo $childrenAreGrouped ? ' nav-item--grouped' : ''; ?>">
                            <button type="button" class="nav-link dropdown-toggle <?php echo $active; ?>" data-bs-toggle="dropdown" aria-expanded="false" aria-controls="<?php echo $dropdownId; ?>">
                                <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end<?php echo $childrenAreGrouped ? ' dropdown-menu--grouped' : ''; ?>" id="<?php echo $dropdownId; ?>" role="list"<?php if ($childrenAreGrouped): ?> style="--nav-track-count: <?php echo count($item['children']); ?>"<?php endif; ?>>
                                <li class="dropdown-overview">
                                    <a class="dropdown-item" tabindex="0" href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isCurrentLink($item['href']) ? 'aria-current="page"' : ''; ?>><?php echo htmlspecialchars($item['overviewLabel'] ?? 'All Items', ENT_QUOTES, 'UTF-8'); ?></a>
                                </li>
                                <?php if (!$childrenAreGrouped): ?>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                <?php foreach ($item['children'] as $child): ?>
                                    <?php if ($childrenAreGrouped): ?>
                                        <li class="dropdown-group">
                                            <a class="dropdown-item dropdown-track" tabindex="0" href="<?php echo htmlspecialchars($item['href'] . '#' . $child['anchor'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <span class="visually-hidden">View </span><?php echo htmlspecialchars($child['label'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                            <ul class="list-unstyled mb-0" role="list" aria-label="<?php echo htmlspecialchars($child['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php foreach ($child['children'] as $grandchild): ?>
                                                    <?php $childItemActive = strcasecmp($currentSubPage, $grandchild['label']) === 0 ? 'active' : ''; ?>
                                                    <li>
                                                        <a class="dropdown-item <?php echo $childItemActive; ?>" tabindex="0" href="<?php echo htmlspecialchars($grandchild['href'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isCurrentLink($grandchild['href']) ? 'aria-current="page"' : ''; ?>>
                                                            <?php echo htmlspecialchars($grandchild['label'], ENT_QUOTES, 'UTF-8'); ?>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </li>
                                    <?php else: ?>
                                        <?php $childItemActive = strcasecmp($currentSubPage, $child['label']) === 0 ? 'active' : ''; ?>
                                        <li>
                                            <a class="dropdown-item <?php echo $childItemActive; ?>" tabindex="0" href="<?php echo htmlspecialchars($child['href'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isCurrentLink($child['href']) ? 'aria-current="page"' : ''; ?>>
                                                <?php echo htmlspecialchars($child['label'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $active; ?>" tabindex="0" href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $isCurrentLink($item['href']) ? 'aria-current="page"' : ''; ?>>
                                <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>
