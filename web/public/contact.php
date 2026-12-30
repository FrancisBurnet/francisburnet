<?php
require_once __DIR__ . '/../includes/config.php';
$contactEmail = $contactEmail ?? 'hello@francisburnet.com';
$contactLinkedInUrl = $contactLinkedInUrl ?? 'https://linkedin.com/in/francisburnet';
$contactLinkedInLabel = $contactLinkedInLabel ?? 'linkedin.com/in/francisburnet';
$contactMailingAddress = $contactMailingAddress ?? 'PO Box 1381, Bellmawr, NJ 08099';
$currentPage = 'Contact';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'Contact';
    $heroTitle = 'Connect With Francis Burnet';
    $heroSubtitle = 'Use this page to reach out about project work, collaboration, consulting, or questions about the portfolio and demos.';
    $heroImagePath = 'assets/images/contact-network-hero.png';
    $heroCaption = 'Class and collaboration contact pathways for this capstone platform.';
    $heroImageAlt = 'Technology-focused collaboration workspace with communication network overlays';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">Contact Info</h2>
        <p>Contact details for collaboration and project inquiries.</p>
        <ul>
            <li>Email: <a href="mailto:<?php echo htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($contactEmail, ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li>LinkedIn: <a href="<?php echo htmlspecialchars($contactLinkedInUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer"><?php echo htmlspecialchars($contactLinkedInLabel, ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li>Mailing Address: <?php echo htmlspecialchars($contactMailingAddress, ENT_QUOTES, 'UTF-8'); ?></li>
        </ul>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
