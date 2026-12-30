<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Live Demos';
$currentSubPage = 'Autonomous Driving Demo';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$demoAssetUrl = 'assets/demos/autonomous-driving-classifier.html';
$projectPageUrl = 'autonomous-driving-capstone.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <section class="content-card p-4 p-lg-5 mb-4">
        <span class="artifact-label d-inline-block mb-2">Live Demo</span>
        <h1 class="section-title">Autonomous Driving Demo Viewer</h1>
        <p>This page hosts the phone-friendly autonomous-driving browser demo. It uses the published image-backed classifier and supports live camera access, uploaded images, and uploaded video clips so the project can be tested directly on a mobile device.</p>
        <div class="alert alert-secondary">
            This demo is a probability-based classifier. The true YOLO detection evidence with bounding boxes still lives on the project page and in the notebook because the browser demo is optimized for fast camera testing rather than full live detection overlays.
        </div>
        <p class="mb-0">Your files and camera frames stay in your browser. <a href="privacy.php#demo-privacy">Demo privacy details</a></p>
    </section>

    <section class="content-card live-demo-section mb-4">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars($demoAssetUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open Fullscreen Demo</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($projectPageUrl, ENT_QUOTES, 'UTF-8'); ?>">Open Project Page</a>
        </div>
        <iframe
            id="autonomous-driving-demo-frame"
            src="<?php echo htmlspecialchars($demoAssetUrl, ENT_QUOTES, 'UTF-8'); ?>"
            class="live-demo-frame"
            data-auto-height-frame
            title="Autonomous Driving Browser Demo"
            loading="lazy"
            allow="camera 'self'"
        ></iframe>
    </section>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">What this demo is showing</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3">
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Camera-first testing</h3>
                    <p class="mb-0">The page is designed so I can use a phone camera and get ranked class probabilities back without leaving the browser.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Published model lane</h3>
                    <p class="mb-0">The browser model comes from the published autonomous-driving image-backed classifier, not from a placeholder or a synthetic mockup.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Honest scope</h3>
                    <p class="mb-0">This demo is for class probabilities. The stronger YOLO bounding-box evidence still appears on the full project page because that is the better place to show true detection artifacts.</p>
                </div>
            </div>
        </div>
    </section>

</main>
<script src="assets/js/demo-frame.js" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
