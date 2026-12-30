<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'About';
$currentSubPage = 'About The Platform';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'About';
    $heroTitle = 'How This Portfolio Is Built';
    $heroSubtitle = 'A clearer look at the architecture, standards, and thinking behind the AI projects, demos, and supporting documentation on this site.';
    $heroImagePath = 'assets/images/about-platform-hero.png';
    $heroCaption = 'Visual summary of architecture: PHP frontend, Python API, and chart outputs.';
    $heroImageAlt = 'High-tech AI engineering workspace with code dashboards and cloud infrastructure displays';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">About This Platform</h2>
        <p>This platform is designed to turn notebook-only coursework into a more complete AI engineering portfolio. Each capstone is organized in a way that makes the objective, method, outputs, and supporting evidence easier to review than a raw notebook by itself.</p>
        <ul>
            <li>Frontend framework: PHP pages with shared components</li>
            <li>Compute framework: Python API for model/data execution</li>
            <li>Visualization framework: Chart.js and export-ready outputs</li>
            <li>Documentation framework: Requirement-first sections based on the course project rules standard</li>
        </ul>
    </section>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">Why The Site Exists</h2>
        <p>I wanted the work to feel more complete, more permanent, and easier to understand. That means the site does more than host screenshots. It connects problem statements, notebooks, charts, saved outputs, model comparisons, and browser demos inside one reviewable structure.</p>
        <div class="artifact-actions mt-3">
            <a class="btn btn-primary" href="who-is-francis-burnet.php">Who Is Francis Burnet</a>
            <a class="btn btn-outline-dark" href="certificates.php">View Certificates</a>
            <a class="btn btn-outline-dark" href="projects.php">Browse Projects</a>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
