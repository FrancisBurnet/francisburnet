<?php
require_once __DIR__ . '/../includes/config.php';
$currentPage = 'About';
$currentSubPage = 'Certificates';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$certificateItems = [
    [
        'id' => 'ai-engineer',
        'label' => 'Microsoft Certified AI Engineer',
        'imageHref' => 'assets/certificates/Microsoft_Certified_AI_Engineer.jpg',
        'documentHref' => 'assets/certificates/Microsoft_Certified_AI_Engineer.pdf',
        'credentialType' => 'Microsoft Certification',
        'summary' => 'My flagship Microsoft credential, validating applied AI engineering skills across solution design, implementation, and production-minded delivery.',
        'details' => [
            'Positions the portfolio around an industry-recognized Microsoft AI credential.',
            'Connects directly to the real capstone and demo work presented across the site.',
        ],
    ],
    [
        'id' => 'ai-900',
        'label' => 'Microsoft Azure AI Fundamentals (AI-900)',
        'imageHref' => 'assets/certificates/Microsoft Azure AI Fundamentals AI 900.jpg',
        'documentHref' => 'assets/certificates/Microsoft Azure AI Fundamentals AI 900.pdf',
        'credentialType' => 'Microsoft Fundamentals Certification',
        'summary' => 'Confirms core Azure AI concepts, responsible AI awareness, and foundational understanding of AI workloads and services.',
        'details' => [
            'Supports the platform and project architecture decisions shown in the portfolio.',
            'Pairs well with the higher-level engineering credential and applied build work.',
        ],
    ],
    [
        'id' => 'copilot-agents',
        'label' => 'Build AI Agents and Extend Microsoft 365 Copilot',
        'imageHref' => 'assets/certificates/MS_AI_Foundations_Build_AI_Agents_and_Extend_Microsoft_365_Copilot.jpg',
        'documentHref' => 'assets/certificates/MS_AI_Foundations_Build_AI_Agents_and_Extend_Microsoft_365_Copilot.pdf',
        'credentialType' => 'Microsoft Applied AI Course',
        'summary' => 'Shows practical training in agent-style systems and extension patterns, which supports future portfolio work beyond static notebook projects.',
        'details' => [
            'Extends the portfolio story beyond model training into AI product workflows.',
            'Supports the site’s longer-term direction toward practical AI tooling and assistants.',
        ],
    ],
    [
        'id' => 'applied-data-science',
        'label' => 'Applied Data Science with Python',
        'imageHref' => 'assets/certificates/Applied_Data_Science_with_Python.jpg',
        'documentHref' => 'assets/certificates/Applied_Data_Science_with_Python.pdf',
        'credentialType' => 'Program Certificate',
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
        'credentialType' => 'Program Certificate',
        'summary' => 'Documents the machine learning program sequence that supports the supervised and unsupervised capstones in the portfolio.',
        'details' => [
            'Connects to bike rental, income classification, clustering, and recommendation work.',
            'Strengthens the transition between classical ML and later deep learning projects.',
        ],
    ],
    [
        'id' => 'python-for-ai',
        'label' => 'MS AI Python for AI',
        'imageHref' => 'assets/certificates/MS AI Python for AI Certificate FVB.jpg',
        'documentHref' => 'assets/certificates/MS AI Python for AI Certificate FVB.pdf',
        'credentialType' => 'Course Certificate',
        'summary' => 'Supports the portfolio with Python-focused preparation for AI workflows, notebook development, and implementation fundamentals.',
        'details' => [
            'Useful as the coding foundation behind the project and capstone work.',
            'Complements the higher-level certificates with practical language fluency.',
        ],
    ],
    [
        'id' => 'basics-programming',
        'label' => 'Basics of Programming',
        'imageHref' => 'assets/certificates/Basics Of Programming Certificate FVB.jpg',
        'documentHref' => 'assets/certificates/Basics Of Programming Certificate FVB.pdf',
        'credentialType' => 'Course Certificate',
        'summary' => 'A foundational programming course that reflects the earlier layer of the learning path behind the more advanced AI build work.',
        'details' => [
            'Included for completeness in the training timeline.',
            'Best read as an early-stage credential rather than a centerpiece item.',
        ],
    ],
    [
        'id' => 'webinar',
        'label' => 'Webinar Certificate',
        'imageHref' => 'assets/certificates/Webinar Certificate_Template (49)-79.jpg',
        'documentHref' => 'assets/certificates/Webinar Certificate_Template (49)-79.pdf',
        'credentialType' => 'Attendance Certificate',
        'summary' => 'A lighter supporting credential included as part of the full record, but not weighted as heavily as the primary Microsoft and program certificates.',
        'details' => [
            'Kept for completeness and recordkeeping.',
            'Not positioned as a lead credential in the portfolio story.',
        ],
    ],
];
$featuredCertificates = array_slice($certificateItems, 0, 5);
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php
    $heroEyebrow = 'Credentials';
    $heroTitle = 'Certificates And Training Highlights';
    $heroSubtitle = 'This page brings together the certificates I have earned through my AI engineering studies, completed tests, and related project work.';
    $heroImagePath = 'assets/images/certification-portfolio-hero.png';
    $heroImageAlt = 'Premium digital credential wall with verified AI and technical certificates';
    require __DIR__ . '/../includes/page-hero.php';
    ?>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Featured Credentials</h2>
        <p class="mb-4">These are the certificates I have earned through my AI engineering course study, completed tests, and the successful completion of related projects across this portfolio.</p>

        <div id="certificateCarousel" class="carousel slide credential-carousel" role="region" aria-label="Featured certificates" aria-roledescription="carousel" data-bs-ride="false">
            <div class="carousel-inner" aria-live="polite">
                <?php foreach ($featuredCertificates as $index => $item): ?>
                    <div class="carousel-item<?php echo $index === 0 ? ' active' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo ($index + 1) . ' of ' . count($featuredCertificates); ?>">
                        <div class="credential-stage">
                            <div class="credential-visual">
                                <img
                                    src="<?php echo htmlspecialchars($item['imageHref'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                                    class="credential-image"
                                    loading="lazy"
                                >
                            </div>
                            <div class="credential-copy">
                                <span class="credential-kicker"><?php echo htmlspecialchars($item['credentialType'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <div>
                                    <h3 class="h2 mb-2"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <p class="mb-0"><?php echo htmlspecialchars($item['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <ul class="mb-0">
                                    <?php foreach ($item['details'] as $detail): ?>
                                        <li><?php echo htmlspecialchars($detail, ENT_QUOTES, 'UTF-8'); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="credential-actions">
                                    <a class="btn btn-primary" href="<?php echo htmlspecialchars($item['imageHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open Certificate Image</a>
                                    <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars((string) $item['documentHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open PDF</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="carousel-indicators">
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

            <div class="credential-carousel-controls">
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

    <section class="content-card p-4 p-lg-5">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
            <div>
                <h2 class="section-title mb-2">Full Certificate Gallery</h2>
                <p class="mb-0">This section includes the full certificate record from my course study, supporting training, and related program completions.</p>
            </div>
            <a class="btn btn-outline-dark" href="who-is-francis-burnet.php">Read Who I Am</a>
        </div>

        <div class="credential-thumb-grid">
            <?php foreach ($certificateItems as $item): ?>
                <article class="credential-thumb-card p-3">
                    <img
                        src="<?php echo htmlspecialchars($item['imageHref'], ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>"
                        loading="lazy"
                    >
                    <div>
                        <span class="artifact-label d-inline-block mb-2"><?php echo htmlspecialchars($item['credentialType'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <h3 class="h5 mb-2"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="mb-0"><?php echo htmlspecialchars($item['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="artifact-actions mt-auto">
                        <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars($item['imageHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open Image</a>
                        <a class="btn btn-primary" href="<?php echo htmlspecialchars((string) $item['documentHref'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open PDF</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
