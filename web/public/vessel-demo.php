<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Live Demos';
$currentSubPage = 'Vessel Tracker';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$demoAssetUrl = 'assets/demos/automating-port-operations-detector.html';
$projectPageUrl = 'automating-port-operations.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <section class="content-card p-4 p-lg-5 mb-4">
        <span class="artifact-label d-inline-block mb-2">Live Demo</span>
        <h1 class="section-title">Vessel Classifier Demo Viewer</h1>
        <p>This page wraps the published browser demo for the port-operations project so the classifier stays inside the same navigation and layout system as the rest of the site.</p>
        <div class="alert alert-secondary mb-0" role="alert">
            Use the fullscreen option if I want the raw demo by itself. Use the project page if I want the notebook evidence, model comparison, and final transfer-learning recommendation.
        </div>
    </section>

    <section class="content-card live-demo-section mb-4">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars($demoAssetUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open Fullscreen Demo</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($projectPageUrl, ENT_QUOTES, 'UTF-8'); ?>">Open Project Page</a>
        </div>
        <iframe
            id="vessel-demo-frame"
            src="<?php echo htmlspecialchars($demoAssetUrl, ENT_QUOTES, 'UTF-8'); ?>"
            class="live-demo-frame"
            data-auto-height-frame
            title="Vessel Classifier Browser Demo"
            loading="lazy"
            allow="camera 'self'"
        ></iframe>
    </section>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">What this demo is showing</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3">
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Browser-based inference</h3>
                    <p class="mb-0">The viewer runs a vessel classifier in the browser so I can inspect predictions quickly without loading notebook infrastructure.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Model comparison context</h3>
                    <p class="mb-0">The demo sits beside the saved evidence showing why transfer learning outperformed the custom CNN on the held-out test split.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Portfolio-consistent access</h3>
                    <p class="mb-0">This wrapper keeps the demo inside the same navigation system as the other project pages instead of dropping the visitor into an isolated asset route.</p>
                </div>
            </div>
        </div>
    </section>

</main>
<script src="assets/js/demo-frame.js" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
