<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'About';
$currentSubPage = 'Who Is Francis Burnet';
$profileUrl = rtrim($siteBaseUrl, '/') . '/who-is-francis-burnet.php';
$profileImageUrl = rtrim($siteBaseUrl, '/') . '/' . $headerHeadshotPath;
$profileSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'ProfilePage',
    'url' => $profileUrl,
    'mainEntity' => [
        '@type' => 'Person',
        '@id' => $profileUrl . '#francis-burnet',
        'name' => $siteName,
        'url' => $profileUrl,
        'image' => $profileImageUrl,
        'sameAs' => [$contactGitHubUrl],
    ],
];
$socialImageUrl = $profileImageUrl;
$socialImageAlt = $headerHeadshotAlt;
$headExtras = '<script type="application/ld+json">' . json_encode(
    $profileSchema,
    JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR
) . '</script>';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'Profile';
    $heroTitle = 'Who Is Francis Burnet';
    $heroSubtitle = 'I build portfolio-grade AI work that bridges course rigor, practical engineering, and browser-friendly presentation so the work is easier to review, understand, and trust.';
    $heroImagePath = 'assets/images/about-platform-hero.png';
    $heroImageAlt = 'Technology-focused workspace representing AI engineering, portfolio development, and practical implementation';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5 mb-4">
        <div class="bio-hero-grid">
            <div class="resume-panel">
                <span class="artifact-label d-inline-block mb-2">Professional Summary</span>
                <h2 class="section-title">The Short Version</h2>
                <p>I am an AI-focused builder creating a portfolio that turns training, capstones, and project work into something more reviewable and more useful than static notebook submissions. I care about the build itself, but I also care about how the work is explained, staged, and presented so another person can actually understand what I did.</p>
                <p>I work across applied data science, machine learning, deep learning, browser-based demos, and the portfolio layer that connects everything together. That means I am not only training models. I am also shaping the architecture, artifacts, documentation, and delivery experience around them.</p>
                <div class="artifact-actions mt-3">
                    <a class="btn btn-primary" href="projects.php">View Projects</a>
                    <a class="btn btn-outline-dark" href="certificates.php">View Certificates</a>
                    <a class="btn btn-outline-dark" href="contact.php">Contact Me</a>
                    <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($contactGitHubUrl, ENT_QUOTES, 'UTF-8'); ?>">Francis Burnet on GitHub</a>
                </div>
            </div>
            <div class="bio-photo-card">
                <img src="<?php echo htmlspecialchars($headerHeadshotPath, ENT_QUOTES, 'UTF-8'); ?>" width="400" height="400" alt="<?php echo htmlspecialchars($headerHeadshotAlt, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async">
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">What I Focus On</h2>
        <div class="bio-stat-grid mt-3">
            <div class="bio-stat-card">
                <div class="bio-stat-value">AI</div>
                <h3 class="h5 mt-2">Applied model work</h3>
                <p class="mb-0">I build around classification, computer vision, deep learning workflows, and staged experimentation that can be shown clearly.</p>
            </div>
            <div class="bio-stat-card">
                <div class="bio-stat-value">Web</div>
                <h3 class="h5 mt-2">Presentation and delivery</h3>
                <p class="mb-0">I turn project outputs into structured pages, reviewable artifacts, and live demos so the work can stand on its own.</p>
            </div>
            <div class="bio-stat-card">
                <div class="bio-stat-value">Build</div>
                <h3 class="h5 mt-2">Architecture and persistence</h3>
                <p class="mb-0">I care about permanence, reproducibility, and keeping the source of truth inside the project instead of relying on one-off fixes.</p>
            </div>
            <div class="bio-stat-card">
                <div class="bio-stat-value">Story</div>
                <h3 class="h5 mt-2">Clarity for reviewers</h3>
                <p class="mb-0">I focus on making technical work easier to follow, especially when there are multiple models, tradeoffs, or project lanes involved.</p>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Resume Snapshot</h2>
        <div class="resume-timeline mt-3">
            <div class="resume-entry">
                <h3 class="h5">AI Engineering Portfolio Builder</h3>
                <p class="text-muted mb-2">Current focus</p>
                <p class="mb-0">I am building an end-to-end portfolio that combines AI project execution with strong web presentation, artifact handling, deployment discipline, and live browser demos.</p>
            </div>
            <div class="resume-entry">
                <h3 class="h5">Microsoft AI Learning Path</h3>
                <p class="text-muted mb-2">Training foundation</p>
                <p class="mb-0">My recent work is anchored in Microsoft certifications, applied AI coursework, and capstone-driven implementation across data science, machine learning, and deep learning.</p>
            </div>
            <div class="resume-entry">
                <h3 class="h5">Portfolio-Ready Project Work</h3>
                <p class="text-muted mb-2">Representative examples</p>
                <p class="mb-0">Published examples include autonomous driving object detection, vessel classification for port operations, and a 3-class face mask detector with browser-based demo support.</p>
            </div>
            <div class="resume-entry">
                <h3 class="h5">Technical Strengths</h3>
                <p class="text-muted mb-2">Tools and delivery</p>
                <p class="mb-0">I work with Python, TensorFlow, Keras, PHP, Bootstrap, GitHub, Colab, and browser-side inference patterns, with a strong emphasis on structuring work so it is easier to review and maintain.</p>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">How I Want The Work To Feel</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3 mt-1">
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-2">Honest</h3>
                    <p class="mb-0">I prefer showing the real trial-and-error path, including weaker attempts and model comparisons, instead of pretending the first result was perfect.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-2">Understandable</h3>
                    <p class="mb-0">I want someone reviewing the site to understand the objective, the method, the result, and the reason behind the final choice without digging through raw notebooks alone.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-2">Permanent</h3>
                    <p class="mb-0">I value work that survives refreshes, redeploys, and future edits. That is why I spend time on structure, repeatability, and source-controlled delivery.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">Where To Go Next</h2>
        <p>If I want to show the strongest proof of work first, the best next stops are the published projects, the live demos, and the featured certificates page. Those three areas do the best job of showing both technical execution and presentation quality.</p>
        <div class="artifact-actions">
            <a class="btn btn-primary" href="projects.php">Browse Projects</a>
            <a class="btn btn-outline-dark" href="index.php#live-demos">Open Live Demos</a>
            <a class="btn btn-outline-dark" href="certificates.php">Review Certificates</a>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
