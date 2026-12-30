<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'Contact';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'Contact';
    $heroTitle = 'Connect With Francis Burnet';
    $heroSubtitle = 'For AI engineering projects, consulting, or collaboration.';
    $heroImagePath = 'assets/images/contact-network-hero.png';
    $heroImageAlt = 'Technology-focused collaboration workspace with communication network overlays';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5" aria-labelledby="contact-links-heading">
        <h2 id="contact-links-heading" class="section-title">Contact and Profiles</h2>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars($contactLinkedInUrl, ENT_QUOTES, 'UTF-8'); ?>">Francis Burnet on LinkedIn</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($contactGitHubUrl, ENT_QUOTES, 'UTF-8'); ?>">Francis Burnet on GitHub</a>
        </div>
        <h3 class="h5">Mailing address</h3>
        <address class="mb-0">Francis Burnet<br><?php echo htmlspecialchars($contactMailingAddress, ENT_QUOTES, 'UTF-8'); ?></address>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
