<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'About';
$currentSubPage = 'Certificates';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$certificateItems = [
    [
        'id' => 'ai-engineer',
        'label' => 'Microsoft AI Engineer Program',
        'imageHref' => 'assets/certificates/Microsoft_Certified_AI_Engineer.jpg',
        'documentHref' => 'assets/certificates/Microsoft_Certified_AI_Engineer.pdf',
        'credentialType' => 'Program Completion Certificate',
        'issuer' => 'Microsoft and Simplilearn',
        'date' => '2026-04-16',
        'summary' => 'A joint program completion certificate from Microsoft and Simplilearn.',
        'details' => [
            'The portfolio capstones show how I applied the training in data science, machine learning, and deep learning.',
        ],
    ],
    [
        'id' => 'ai-900',
        'label' => 'Microsoft Azure AI Fundamentals (AI-900)',
        'imageHref' => 'assets/certificates/Microsoft Azure AI Fundamentals AI 900.jpg',
        'documentHref' => 'assets/certificates/Microsoft Azure AI Fundamentals AI 900.pdf',
        'credentialType' => 'Course Completion Certificate',
        'date' => '2026-05-28',
        'code' => '10270434',
        'summary' => 'Simplilearn training in Azure AI workloads, services, and responsible AI. This document records course completion, not a Microsoft exam result.',
    ],
    [
        'id' => 'copilot-agents',
        'label' => 'Build AI Agents and Extend Microsoft 365 Copilot',
        'imageHref' => 'assets/certificates/MS_AI_Foundations_Build_AI_Agents_and_Extend_Microsoft_365_Copilot.jpg',
        'documentHref' => 'assets/certificates/MS_AI_Foundations_Build_AI_Agents_and_Extend_Microsoft_365_Copilot.pdf',
        'credentialType' => 'Course Completion Certificate',
        'date' => '2026-05-26',
        'code' => '10269828',
        'summary' => 'AI Foundations coursework on building agents and extending Microsoft 365 Copilot.',
    ],
    [
        'id' => 'applied-data-science',
        'label' => 'Applied Data Science with Python',
        'imageHref' => 'assets/certificates/Applied_Data_Science_with_Python.jpg',
        'documentHref' => 'assets/certificates/Applied_Data_Science_with_Python.pdf',
        'credentialType' => 'Training Completion Certificate',
        'date' => '2026-03-16',
        'code' => '9963685',
        'projectsPassed' => 1,
        'summary' => 'Represents the full applied data science learning track behind the first sequence of portfolio capstones.',
        'details' => [
            'Directly supports Capstones 1 through 4 on the site.',
            'Anchors the earlier healthcare-data and analysis workflow sections.',
        ],
    ],
    [
        'id' => 'machine-learning-python',
        'label' => 'Machine Learning Using Python',
        'imageHref' => 'assets/certificates/Machine_Learning_Using_Python.jpg',
        'documentHref' => 'assets/certificates/Machine_Learning_Using_Python.pdf',
        'credentialType' => 'Training Completion Certificate',
        'date' => '2026-04-17',
        'code' => '10118779',
        'projectsPassed' => 1,
        'summary' => 'Documents the machine learning program sequence that supports the supervised and unsupervised capstones in the portfolio.',
        'details' => [
            'Connects to bike rental, income classification, clustering, and recommendation work.',
            'Strengthens the transition between classical ML and later deep learning projects.',
        ],
    ],
    [
        'id' => 'python-for-ai',
        'label' => 'MS AI: Python for AI',
        'imageHref' => 'assets/certificates/MS AI Python for AI Certificate FVB.jpg',
        'documentHref' => 'assets/certificates/MS AI Python for AI Certificate FVB.pdf',
        'credentialType' => 'Course Completion Certificate',
        'date' => '2026-02-03',
        'code' => '9799907',
        'projectsPassed' => 1,
        'summary' => 'Supports the portfolio with Python-focused preparation for AI workflows, notebook development, and implementation fundamentals.',
        'details' => [
            'Useful as the coding foundation behind the project and capstone work.',
            'Complements the higher-level certificates with practical language fluency.',
        ],
    ],
    [
        'id' => 'basics-programming',
        'label' => 'MS AI: Basics of Programming',
        'imageHref' => 'assets/certificates/Basics Of Programming Certificate FVB.jpg',
        'documentHref' => 'assets/certificates/Basics Of Programming Certificate FVB.pdf',
        'credentialType' => 'Course Completion Certificate',
        'date' => '2026-01-27',
        'code' => '9767254',
        'summary' => 'An optional course covering programming fundamentals.',
        'details' => [
            'Included for completeness in the training timeline.',
            'Best read as an early-stage credential rather than a centerpiece item.',
        ],
    ],
    [
        'id' => 'webinar',
        'label' => 'How to Become an AI Engineer in 2026: Your Complete Roadmap',
        'imageHref' => 'assets/certificates/Webinar Certificate_Template (49)-79.jpg',
        'documentHref' => 'assets/certificates/Webinar Certificate_Template (49)-79.pdf',
        'credentialType' => 'Certificate of Participation',
        'date' => '2026-02-04',
        'summary' => 'Attendance and participation in a Simplilearn masterclass.',
        'details' => [
            'Kept for completeness and recordkeeping.',
            'Not positioned as a lead credential in the portfolio story.',
        ],
    ],
];
$featuredCertificates = array_slice($certificateItems, 0, 5);
$certificatePreview = static fn(array $item, int $width): string => 'assets/images/certificate-previews/' . $item['id'] . '-' . $width . '.webp';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'Credentials';
    $heroTitle = 'Certificates And Training Highlights';
    $heroSubtitle = 'Program completion, coursework, and training certificates, with the original documents and a readable record of each.';
    $heroImagePath = 'assets/images/certification-portfolio-hero.png';
    $heroImageAlt = '';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Featured Credentials</h2>
        <p class="mb-4">Highlights from my AI engineering program and coursework. <a href="#certificate-gallery">Browse all certificate records</a>.</p>

        <div id="certificateCarousel" class="carousel slide credential-carousel" role="region" aria-label="Featured certificates" data-bs-ride="false" data-credential-carousel>
            <div class="carousel-inner">
                <?php foreach ($featuredCertificates as $index => $item): ?>
                    <div class="carousel-item<?php echo $index === 0 ? ' active' : ''; ?>" role="group" aria-label="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="credential-stage">
                            <div class="credential-visual">
                                <img
                                    src="<?php echo htmlspecialchars($certificatePreview($item, 480), ENT_QUOTES, 'UTF-8'); ?>"
                                    srcset="<?php echo htmlspecialchars($certificatePreview($item, 480) . ' 480w, ' . $certificatePreview($item, 960) . ' 960w', ENT_QUOTES, 'UTF-8'); ?>"
                                    sizes="(min-width: 1400px) 680px, (min-width: 1200px) 590px, (min-width: 992px) 480px, (min-width: 768px) 590px, (min-width: 576px) 430px, calc(100vw - 104px)"
                                    alt=""
                                    width="1754" height="1241"
                                    class="credential-image"
                                    loading="lazy"
                                    decoding="async"
                                >
                            </div>
                            <div class="credential-copy">
                                <span class="credential-kicker"><?php echo htmlspecialchars($item['credentialType'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <div>
                                    <h3 class="h2 mb-2" tabindex="-1"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <p class="mb-0"><?php echo htmlspecialchars($item['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <?php if (!empty($item['details'])): ?>
                                    <ul class="mb-0">
                                        <?php foreach ($item['details'] as $detail): ?>
                                            <li><?php echo htmlspecialchars($detail, ENT_QUOTES, 'UTF-8'); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <div class="credential-actions">
                                    <a class="btn btn-primary" href="#certificate-<?php echo $item['id']; ?>" aria-label="Read Certificate Record: <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>">Read Certificate Record</a>
                                    <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($item['documentHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer" aria-label="Open PDF: <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>">Open PDF</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="carousel-indicators" data-credential-controls hidden>
                <?php foreach ($featuredCertificates as $index => $item): ?>
                    <button
                        type="button"
                        data-bs-target="#certificateCarousel"
                        data-bs-slide-to="<?php echo $index; ?>"
                        class="<?php echo $index === 0 ? 'active' : ''; ?>"
                        <?php echo $index === 0 ? 'aria-current="true"' : ''; ?>
                        aria-label="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                    ></button>
                <?php endforeach; ?>
            </div>

            <div class="credential-carousel-controls" data-credential-controls hidden>
                <button class="btn btn-outline-dark btn-sm" type="button" data-bs-target="#certificateCarousel" data-bs-slide="prev" aria-label="Previous certificate">Previous</button>
                <button class="btn btn-outline-dark btn-sm" type="button" data-bs-target="#certificateCarousel" data-bs-slide="next" aria-label="Next certificate">Next</button>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">What These Certificates Reflect</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3 mt-1">
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-2">Study and achievement</h3>
                    <p class="mb-0">These certificates reflect the study, testing, and completion work behind the AI engineering path shown throughout this portfolio.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-2">Project connection</h3>
                    <p class="mb-0">They connect directly to the capstones, live demos, and project pages that show how I applied what I learned in practical work.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <h3 class="h5 mb-2">Learning progression</h3>
                    <p class="mb-0">Together they show my progression from programming and Python foundations into machine learning, deep learning, and Microsoft AI engineering.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="certificate-gallery" tabindex="-1" class="content-card p-4 p-lg-5" aria-labelledby="certificate-gallery-heading">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
            <div>
                <h2 id="certificate-gallery-heading" class="section-title mb-2">All Certificate Records</h2>
                <p class="mb-0">The original certificate images and PDFs are available alongside the details shown on each document.</p>
            </div>
            <a class="btn btn-outline-dark" href="who-is-francis-burnet.php">Read Who I Am</a>
        </div>

        <div class="credential-thumb-grid">
            <?php foreach ($certificateItems as $item): ?>
                <article id="certificate-<?php echo $item['id']; ?>" tabindex="-1" class="credential-thumb-card p-3" aria-labelledby="certificate-title-<?php echo $item['id']; ?>">
                    <img
                        src="<?php echo htmlspecialchars($certificatePreview($item, 480), ENT_QUOTES, 'UTF-8'); ?>"
                        alt=""
                        loading="lazy"
                        decoding="async"
                    >
                    <div>
                        <span class="artifact-label d-inline-block mb-2"><?php echo htmlspecialchars($item['credentialType'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <h3 id="certificate-title-<?php echo $item['id']; ?>" class="h5 mb-2"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="mb-0"><?php echo htmlspecialchars($item['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <dl class="mb-0">
                        <dt>Recipient</dt>
                        <dd>Francis Burnet</dd>
                        <dt>Issuer</dt>
                        <dd><?php echo htmlspecialchars($item['issuer'] ?? 'Simplilearn', ENT_QUOTES, 'UTF-8'); ?></dd>
                        <dt>Certificate date</dt>
                        <dd><time datetime="<?php echo $item['date']; ?>"><?php echo (new DateTimeImmutable($item['date']))->format('F j, Y'); ?></time></dd>
                        <?php if (isset($item['projectsPassed'])): ?>
                            <dt>Projects passed</dt>
                            <dd><?php echo $item['projectsPassed']; ?></dd>
                        <?php endif; ?>
                        <?php if (isset($item['code'])): ?>
                            <dt>Certificate code</dt>
                            <dd><?php echo $item['code']; ?></dd>
                        <?php endif; ?>
                    </dl>
                    <div class="artifact-actions mt-auto">
                        <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($item['imageHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer" aria-label="Open Image: <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>">Open Image</a>
                        <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($item['documentHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer" aria-label="Open PDF: <?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>">Open PDF</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
