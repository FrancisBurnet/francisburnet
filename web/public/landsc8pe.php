<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Projects';
$currentSubPage = 'Landsc8pe';
$canonicalPath = '/landsc8pe.php';
$siteTagline = 'AI product concept landing page for instant lawn-service quoting';
$headExtras = <<<'HTML'
<style>
    :root {
        --landsc8pe-green: #2f8f3b;
        --landsc8pe-green-deep: #1f6a2f;
        --landsc8pe-green-soft: #eff7ec;
        --landsc8pe-ink: #101b18;
        --landsc8pe-mist: #f7fbf3;
    }

    body {
        background:
            radial-gradient(circle at top left, rgba(110, 194, 95, 0.16), transparent 28%),
            linear-gradient(180deg, #f8fbf4 0%, #ffffff 38%, #edf6eb 100%);
    }

    main {
        overflow-wrap: anywhere;
    }

    .landsc8pe-hero {
        background:
            linear-gradient(135deg, rgba(255, 255, 255, 0.96), rgba(239, 247, 236, 0.98)),
            linear-gradient(135deg, rgba(47, 143, 59, 0.10), transparent);
        border: 1px solid rgba(47, 143, 59, 0.12);
        overflow: hidden;
    }

    .landsc8pe-logo {
        width: min(100%, 32rem);
        height: auto;
        display: block;
    }

    .landsc8pe-kicker {
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--landsc8pe-green-deep);
        font-size: 0.78rem;
        font-weight: 700;
    }

    .landsc8pe-hero h1,
    .offer-panel h2,
    .insta-card h3,
    .how-card h3,
    .feature-panel h2 {
        color: var(--landsc8pe-ink);
    }

    .hero-note,
    .micro-note {
        color: #4f6257;
    }

    .quote-panel,
    .offer-panel,
    .insta-card,
    .how-card,
    .feature-list-card {
        border-radius: 1.4rem;
        border: 1px solid rgba(47, 143, 59, 0.12);
        background: rgba(255, 255, 255, 0.92);
        box-shadow: 0 18px 48px rgba(16, 27, 24, 0.08);
    }

    .quote-panel {
        padding: 1.5rem;
        background: linear-gradient(180deg, #ffffff 0%, #f1f8ee 100%);
    }

    .quote-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 1rem;
        align-items: center;
        margin-bottom: 1.4rem;
    }

    .quote-chip,
    .launch-chip {
        display: inline-flex;
        align-items: center;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        background: rgba(47, 143, 59, 0.12);
        color: var(--landsc8pe-green-deep);
        font-size: 0.82rem;
        font-weight: 700;
    }

    .quote-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 0.75rem;
        padding: 0.8rem 0;
        border-bottom: 1px solid rgba(16, 27, 24, 0.08);
        color: #304138;
    }

    .quote-row:last-of-type {
        border-bottom: 0;
    }

    .quote-row dd {
        margin: 0;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .price-pill {
        display: inline-flex;
        flex-wrap: wrap;
        max-inline-size: 100%;
        align-items: baseline;
        gap: 0.4rem;
        padding: 0.85rem 1rem;
        margin: 1rem 0 1.25rem;
        border-radius: 1rem;
        background: var(--landsc8pe-ink);
        color: #fff;
        font-weight: 700;
    }

    .price-pill small {
        opacity: 0.72;
        font-weight: 500;
    }

    .section-shell {
        margin-bottom: 1.5rem;
    }

    .how-card,
    .insta-card,
    .feature-list-card,
    .offer-panel {
        padding: 1.5rem;
        height: 100%;
    }

    .step-badge {
        width: 2.5rem;
        height: 2.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: var(--landsc8pe-green);
        color: #fff;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .feature-list {
        padding-left: 1.15rem;
        margin-bottom: 0;
    }

    .feature-list li {
        margin-bottom: 0.8rem;
        color: #304138;
    }

    .insta-card {
        background:
            linear-gradient(160deg, rgba(47, 143, 59, 0.14), rgba(255, 255, 255, 0.95) 38%),
            #ffffff;
    }

    .insta-handle {
        color: #486157;
        font-size: 0.92rem;
    }

    .insta-copy {
        font-size: 1.03rem;
        line-height: 1.7;
        color: #203129;
    }

    .offer-panel {
        background: linear-gradient(135deg, #17301f 0%, #235f31 100%);
        color: #f7fff6;
    }

    .offer-panel h2,
    .offer-panel p,
    .offer-panel li {
        color: inherit;
    }

    .offer-panel .btn-light {
        color: #17301f;
        font-weight: 700;
    }

    .offer-list {
        padding-left: 1.1rem;
        margin-bottom: 0;
    }

    @media (max-width: 767.98px) {
        .landsc8pe-hero {
            padding: 1.5rem;
        }

        .quote-top {
            flex-direction: column;
            align-items: flex-start;
        }

    }
</style>
HTML;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <section class="landsc8pe-hero content-card p-4 p-lg-5 mb-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <span class="landsc8pe-kicker d-inline-block mb-3">AI Product Concept</span>
                <img class="landsc8pe-logo mb-4" src="assets/images/landsc8pe-logo.webp" width="720" height="480" alt="" decoding="async">
                <h1 class="display-5 fw-bold mb-3">Landsc8pe</h1>
                <p class="lead mb-4">A product concept for turning a yard photo into a lawn-care estimate, quote, and booking. This prototype uses sample data and does not accept bookings.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-success btn-lg" href="#launch-offer">View launch pricing concept</a>
                    <a class="btn btn-outline-dark btn-lg" href="#how-it-works">See how it works</a>
                </div>
                <p class="hero-note mt-3 mb-0">This one-page concept adapts the course demo about generating a product launch campaign with ChatGPT, then swaps the sample product for a lawn-care booking experience.</p>
            </div>
            <div class="col-lg-5">
                <div class="quote-panel">
                    <div class="quote-top">
                        <span class="quote-chip">Sample Quote</span>
                        <span class="micro-note">Photo + measurement + booking</span>
                    </div>
                    <dl class="mb-0">
                        <div class="quote-row"><dt>Estimated area</dt><dd>1,950 sq ft</dd></div>
                        <div class="quote-row"><dt>Service</dt><dd>Weekly mow and edge</dd></div>
                        <div class="quote-row"><dt>Example time</dt><dd>Tomorrow at 4:30 p.m.</dd></div>
                        <div class="quote-row"><dt>Repeat visits</dt><dd>Saved yard layout</dd></div>
                    </dl>
                    <div class="price-pill">
                        $49
                        <small>first cut with launch pricing</small>
                    </div>
                    <a class="btn btn-dark w-100 mb-3" href="contact.php">Contact Francis about the project</a>
                    <p class="micro-note mb-0">Example launch offer: 10% off a first mow booked within 48 hours.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="section-shell">
        <h2 class="section-title h3 mb-3">Proposed quote and booking flow</h2>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3">
            <div class="col">
                <article class="how-card">
                    <span class="step-badge">1</span>
                    <h3 class="h5 mb-2">Snap the yard</h3>
                    <p class="mb-0">A homeowner uploads a photo of the lawn from the driveway, sidewalk, or backyard gate.</p>
                </article>
            </div>
            <div class="col">
                <article class="how-card">
                    <span class="step-badge">2</span>
                    <h3 class="h5 mb-2">Estimate dimensions</h3>
                    <p class="mb-0">Landsc8pe translates the image into an estimated serviceable footprint so pricing starts from real yard scale.</p>
                </article>
            </div>
            <div class="col">
                <article class="how-card">
                    <span class="step-badge">3</span>
                    <h3 class="h5 mb-2">Serve the quote</h3>
                    <p class="mb-0">The customer sees an immediate price, service recommendation, and the soonest open crew window.</p>
                </article>
            </div>
            <div class="col">
                <article class="how-card">
                    <span class="step-badge">4</span>
                    <h3 class="h5 mb-2">Schedule the cut</h3>
                    <p class="mb-0">The quote turns straight into a booking so the lawn cut is confirmed while the customer is still on the page.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section-shell">
        <div class="row g-3 align-items-stretch">
            <div class="col-lg-5">
                <div class="feature-list-card">
                    <span class="launch-chip mb-3">Key Selling Points</span>
                    <h2 class="section-title h3">Why the pitch is strong</h2>
                    <ul class="feature-list">
                        <li>Photo-first yard measurement removes the friction of manual estimating and phone-tag quoting.</li>
                        <li>Instant pricing turns browsing into action while intent is still high.</li>
                        <li>Scheduling is built into the quote flow, so the service promise ends with a confirmed lawn cut.</li>
                        <li>The yard layout can be saved for repeat visits, making future bookings even faster.</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="insta-card">
                    <span class="launch-chip mb-3">Instagram Launch Post</span>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <h2 class="h4 mb-0">Example Social Copy</h2>
                        <span class="insta-handle">@landsc8pe</span>
                    </div>
                    <p class="insta-copy mb-3">Meet <strong>Landsc8pe</strong>, the faster way to book lawn care. Snap one photo of your yard, let the app estimate the size, get an instant quote, and lock in your next lawn cut before you leave the page. No waiting on callbacks. No guesswork. Just a clean lawn on your calendar.</p>
                    <p class="insta-copy mb-0"><strong>Launch offer:</strong> Book within 48 hours and save 10% on your first mow. <strong>Tagline:</strong> <em>Snap it. Size it. Schedule it.</em></p>
                </div>
            </div>
        </div>
    </section>

    <section id="launch-offer" class="section-shell">
        <div class="row g-3 align-items-stretch">
            <div class="col-lg-7">
                <div class="offer-panel h-100">
                    <h2 class="section-title h2 mb-3">Sample Launch Offer</h2>
                    <p class="mb-4">The campaign concept offers 10% off a first mow booked within 48 hours. This is sample campaign copy, not a redeemable offer.</p>
                    <ul class="offer-list mb-4">
                        <li>Immediate pricing removes uncertainty.</li>
                        <li>Fast scheduling converts interest into revenue.</li>
                        <li>A time-bound offer gives the campaign urgency.</li>
                    </ul>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-light btn-lg" href="contact.php">Discuss the project</a>
                        <a class="btn btn-outline-light btn-lg" href="/projects.php">Back to Projects</a>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="feature-list-card h-100">
                    <span class="launch-chip mb-3">Positioning</span>
                    <h2 class="section-title h4">What the page is saying</h2>
                    <p class="mb-3">Landsc8pe is framed as a premium convenience play for homeowners who want lawn service to feel as fast as food delivery or rideshare booking.</p>
                    <p class="mb-3">The strongest message is not just “we cut grass.” It is “we remove the delay between interest and a confirmed service window.”</p>
                    <p class="micro-note mb-0">Concept note: this page is a launch-campaign mockup on the Francis Burnet portfolio site, not a production booking backend.</p>
                </div>
            </div>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
