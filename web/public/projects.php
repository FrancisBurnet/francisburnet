<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'Projects';
$compactHeader = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$tracks = [
    ...array_map(static fn(array $group): array => [$group['anchor'], $group['label']], $publishedProjectProgramGroups),
    ['projects-python-for-ai', 'Python for AI'],
];
?>
<main id="main-content" class="container project-index py-4 py-lg-5" tabindex="-1">
    <h1 class="section-title mb-2"><?php echo $escape($portfolioPages['/projects.php'][0]); ?></h1>
    <p class="lead mb-3">Computer vision, applied data science, and machine learning projects by Francis Burnet, plus a product prototype.</p>
    <nav class="capstone-outline border-bottom pb-3 mb-4" aria-label="Project categories">
        <ul class="list-unstyled d-flex flex-wrap column-gap-2 mb-0" role="list">
            <?php foreach ($tracks as [$anchor, $label]): ?>
                <li><a href="#<?php echo $escape($anchor); ?>"><?php echo $escape($label); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <?php foreach ($publishedProjectProgramGroups as $group): ?>
        <?php $anchor = $escape($group['anchor']); ?>
        <section id="<?php echo $anchor; ?>" aria-labelledby="<?php echo $anchor; ?>-heading" tabindex="-1" class="mb-4 mb-lg-5">
            <h2 id="<?php echo $anchor; ?>-heading" class="section-title mb-3"><?php echo $escape($group['label']); ?></h2>
            <div class="row row-cols-1 row-cols-md-2<?php echo count($group['children']) === 3 ? ' row-cols-xl-3' : ''; ?> g-3">
                <?php foreach ($group['children'] as $project): ?>
                    <?php $projectTitle = $project['publicTitle'] ?? $project['label']; ?>
                    <div class="col">
                        <article class="portfolio-project d-flex flex-column h-100">
                            <?php if (isset($project['image'])): ?>
                                <?php [$image, $alt] = $project['image']; ?>
                                <img src="assets/images/<?php echo $escape($image); ?>" width="720" height="360" alt="<?php echo $escape($alt); ?>" <?php echo $project['key'] === 'autonomous-driving-capstone' ? 'fetchpriority="high"' : 'loading="lazy"'; ?> decoding="async">
                            <?php endif; ?>
                            <div class="d-flex flex-column flex-grow-1 align-items-start p-3">
                                <h3 class="h5"><a href="<?php echo $escape($project['href']); ?>"><?php echo $escape($projectTitle); ?></a></h3>
                                <p class="<?php echo isset($project['demoHref']) ? 'mb-3' : 'mb-0'; ?>"><?php echo $escape($project['summary']); ?></p>
                                <?php if (isset($project['demoHref'])): ?>
                                    <a class="btn btn-sm btn-outline-dark mt-auto" href="<?php echo $escape($project['demoHref']); ?>"><?php echo $escape($project['demoLabel']); ?></a>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <section id="projects-python-for-ai" aria-labelledby="projects-python-for-ai-heading" tabindex="-1" class="mb-4">
        <h2 id="projects-python-for-ai-heading" class="section-title">Python for AI</h2>
        <p class="mb-0"><a href="certificates.php#certificate-python-for-ai">Python for AI course certificate</a></p>
    </section>

    <p class="mb-0"><a href="incremental-capstone.php">Explore all 12 capstones</a></p>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
