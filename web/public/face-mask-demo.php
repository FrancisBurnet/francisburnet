<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Live Demos';
$currentSubPage = 'Face Mask';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$demoAssetUrl = 'assets/demos/session-10-maskdetector.html';
$lightweightDemoUrl = $demoAssetUrl . '?engine=tm';
$capstonePageUrl = 'capstone-session-10.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <section class="content-card p-4 p-lg-5 mb-4">
        <span class="artifact-label d-inline-block mb-2">Live Demo</span>
        <h1 class="section-title">3-Class Face Mask Demo Viewer</h1>
        <p>Run the published ResNet50 classifier with a built-in sample, your own image, or a webcam. The first run downloads about 47 MB of model files. The separate Teachable Machine benchmark is about 2 MB and may produce different predictions.</p>
        <p class="mb-0">Your files and camera frames stay in your browser. <a href="privacy.php#demo-privacy">Demo privacy details</a></p>
    </section>

    <section class="content-card live-demo-section mb-4">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars($demoAssetUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open Fullscreen Demo</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($lightweightDemoUrl, ENT_QUOTES, 'UTF-8'); ?>">Try Lightweight Benchmark</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($capstonePageUrl, ENT_QUOTES, 'UTF-8'); ?>">Open Capstone Page</a>
        </div>
        <iframe
            id="face-mask-demo-frame"
            src="<?php echo htmlspecialchars($demoAssetUrl, ENT_QUOTES, 'UTF-8'); ?>"
            class="live-demo-frame"
            data-auto-height-frame
            title="Face Mask Browser Demo"
            loading="lazy"
            allow="camera 'self'"
        ></iframe>
    </section>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">What this demo is showing</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3">
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Camera-ready testing</h3>
                    <p class="mb-0">The wrapped demo supports phone-camera and upload-based testing without leaving the site shell.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Three classes</h3>
                    <p class="mb-0">The live model predicts <em>with mask</em>, <em>without mask</em>, and <em>mask worn incorrect</em> with probability output.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-1">Published project context</h3>
                    <p class="mb-0">The capstone page still holds the notebook narrative, comparison logic, and saved evaluation evidence that explain why this model lane was kept.</p>
                </div>
            </div>
        </div>
    </section>

</main>
<script src="assets/js/demo-frame.js" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
