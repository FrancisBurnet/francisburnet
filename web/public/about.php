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
    $heroSubtitle = 'Python notebooks for training and evaluation, PHP for publishing, and in-browser inference for the live demos.';
    $heroImagePath = 'assets/images/about-platform-hero.png';
    $heroImageAlt = '';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">From notebook to browser</h2>
        <div class="row row-cols-1 row-cols-md-3 g-4">
            <div class="col">
                <h3 class="h5">Train and evaluate</h3>
                <p class="mb-0">I use Python notebooks to prepare data, compare models, and save results such as metrics, plots, and example predictions.</p>
            </div>
            <div class="col">
                <h3 class="h5">Publish the evidence</h3>
                <p class="mb-0">PHP renders the case studies and serves the saved reports and files. Training does not run on the web server.</p>
            </div>
            <div class="col">
                <h3 class="h5">Run the model on the device</h3>
                <p class="mb-0">The driving classifier uses ONNX Runtime Web. The vessel and mask classifiers use TensorFlow.js. Uploaded images, clips, and camera frames stay in the browser.</p>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">Release and verification</h2>
        <p>I version the site in GitHub and release only reviewed files to Plesk. The release script verifies the package checksum and backs up the files it replaces. Browser checks exercise the published pages, case-study links, and demo input paths.</p>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Review the work</h2>
        <p>Start with a case study to see the problem, how I evaluated the models, and what the results do and do not support.</p>
        <div class="artifact-actions mt-3">
            <a class="btn btn-primary" href="projects.php">Browse projects</a>
            <a class="btn btn-outline-dark" href="/#live-demos">Try live demos</a>
            <a class="btn btn-outline-dark" href="https://github.com/FrancisBurnet/francisburnet">View portfolio source on GitHub</a>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5" aria-labelledby="portfolio-author-heading">
        <h2 class="section-title" id="portfolio-author-heading">About Francis Burnet</h2>
        <ul class="mb-0">
            <li><a href="who-is-francis-burnet.php">Professional profile</a></li>
            <li><a href="certificates.php">Certificates and training</a></li>
        </ul>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
