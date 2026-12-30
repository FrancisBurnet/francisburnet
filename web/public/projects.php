<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'Projects';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

function render_project_status_badge(string $status): string
{
    $normalizedStatus = strtolower(trim($status));

    if ($normalizedStatus === 'published') {
        return 'text-bg-success';
    }

    if ($normalizedStatus === 'in planning') {
        return 'text-bg-warning';
    }

    if ($normalizedStatus === 'planned') {
        return 'text-bg-secondary';
    }

    return 'text-bg-dark';
}
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'Projects';
    $heroTitle = 'Featured AI Projects';
    $heroSubtitle = 'Hands-on portfolio projects with writeups, source evidence, and live demonstrations where browser delivery makes sense.';
    $heroImagePath = 'assets/images/projects-portfolio-hero.png';
    $heroCaption = 'Portfolio overview for published end-of-class projects, ordered to match the course sequence used on the capstone side of the site.';
    $heroImageAlt = 'Wall of AI project screens showing models, charts, notebooks, and demo panels';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">Projects</h2>
        <p class="mb-4">Published case studies include the model or prototype, the evidence behind it, and a live demo where available. See the <a href="incremental-capstone.php">capstone series</a> for the full set of coursework.</p>

        <?php foreach ($publishedProjectProgramGroups as $group): ?>
            <section id="<?php echo htmlspecialchars($group['anchor'], ENT_QUOTES, 'UTF-8'); ?>" class="mb-4 mb-lg-5">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-3">
                    <div>
                        <span class="artifact-label d-inline-block mb-2">Course Track</span>
                        <h3 class="h4 mb-2"><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="text-secondary mb-0"><?php echo htmlspecialchars($group['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>

                <div class="row row-cols-1 row-cols-lg-2 g-3">
                    <?php foreach ($group['children'] as $project): ?>
                        <?php
                        $projectTitle = $project['publicTitle'] ?? $project['label'];
                        $statusClass = render_project_status_badge((string) ($project['status'] ?? 'Planned'));
                        ?>
                        <div class="col">
                            <article class="artifact-card p-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                    <div>
                                        <span class="artifact-label d-inline-block mb-2"><?php echo htmlspecialchars($project['programLabel'] ?? $group['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <h4 class="h5 mb-1"><?php echo htmlspecialchars($projectTitle, ENT_QUOTES, 'UTF-8'); ?></h4>
                                        <?php if ($projectTitle !== $project['label']): ?>
                                            <p class="text-secondary mb-0 small"><?php echo htmlspecialchars($project['label'], ENT_QUOTES, 'UTF-8'); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge <?php echo htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) ($project['status'] ?? 'Planned'), ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>

                                <p class="mb-3"><?php echo htmlspecialchars((string) ($project['summary'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>

                                <div class="d-flex flex-wrap gap-2">
                                    <?php if (!empty($project['available'])): ?>
                                        <a class="btn btn-primary btn-sm" href="<?php echo htmlspecialchars($project['href'], ENT_QUOTES, 'UTF-8'); ?>" aria-label="Open project: <?php echo htmlspecialchars($projectTitle, ENT_QUOTES, 'UTF-8'); ?>">Open Project</a>
                                        <?php if (!empty($project['demoHref'])): ?>
                                            <a class="btn btn-outline-dark btn-sm" href="<?php echo htmlspecialchars((string) $project['demoHref'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) ($project['demoLabel'] ?? 'Open Demo'), ENT_QUOTES, 'UTF-8'); ?></a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <a class="btn btn-outline-dark btn-sm" href="<?php echo htmlspecialchars($project['href'], ENT_QUOTES, 'UTF-8'); ?>">View Section</a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
