<?php
require_once __DIR__ . '/../includes/config.php';
$capstoneProgramGroups = $capstoneProgramGroups ?? [];
$currentPage = 'Incremental Capstone';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'Capstones';
    $heroTitle = 'Incremental Capstone Journey';
    $heroSubtitle = 'A step-by-step collection of course capstones, each organized with problem statements, notebooks, outputs, artifacts, and reviewer-friendly explanations.';
    $heroImagePath = 'assets/images/incremental-capstone-hero.png';
    $heroCaption = 'Program map for applied data science, machine learning, and deep learning capstones 1 through 12.';
    $heroImageAlt = 'Futuristic AI learning journey wall showing progression from data science to deep learning';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section aria-labelledby="capstone-tracks" class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title" id="capstone-tracks">Capstone Tracks</h2>
        <p>Explore twelve projects, from survey data analysis and predictive modeling to neural networks and computer vision. Each track links to project notebooks and saved results.</p>
        <ul class="d-flex flex-wrap gap-2 list-unstyled mb-0">
            <?php foreach ($capstoneProgramGroups as $group): ?>
                <li><a class="btn btn-outline-dark" href="#<?php echo htmlspecialchars($group['anchor'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <?php foreach ($capstoneProgramGroups as $group): ?>
        <section class="content-card p-4 p-lg-5 mb-4" id="<?php echo htmlspecialchars($group['anchor'], ENT_QUOTES, 'UTF-8'); ?>">
            <h2 class="section-title"><?php echo htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p><?php echo htmlspecialchars($group['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="row row-cols-1 row-cols-md-2 g-3">
                <?php foreach ($group['children'] as $project): ?>
                    <div class="col">
                        <a class="d-block border rounded-3 p-3 text-decoration-none text-dark h-100" href="<?php echo htmlspecialchars($project['href'], ENT_QUOTES, 'UTF-8'); ?>">
                            <strong><?php echo htmlspecialchars($project['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <span class="d-block text-muted mt-2"><?php echo htmlspecialchars($project['summary'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
