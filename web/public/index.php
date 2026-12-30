<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/port-operations-results.php';
$vesselComparison = port_operations_comparison();
$currentPage = 'Home';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container portfolio-home py-4 py-lg-5" tabindex="-1">

    <section class="portfolio-intro pb-4 mb-4" aria-labelledby="portfolio-title">
        <p class="portfolio-kicker mb-2">AI Engineering Portfolio</p>
        <h1 class="site-hero-title" id="portfolio-title">Francis Burnet</h1>
        <p class="lead">I build applied machine learning projects and browser-based AI demos, with notebooks and results that show how the work was done.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="#selected-work">Selected work</a>
            <a class="btn btn-outline-dark" href="#live-demos">Live demos</a>
            <a class="btn btn-outline-dark" href="contact.php">Contact</a>
        </div>
    </section>

    <section id="selected-work" class="pb-4 mb-4" aria-labelledby="selected-work-title">
        <h2 class="section-title mb-3" id="selected-work-title">Selected work</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3">
            <div class="col">
                <article class="portfolio-project h-100">
                    <img src="assets/images/portfolio-driving.webp" width="720" height="360" alt="Road-camera frames with detected vehicles marked by YOLOv8n bounding boxes." fetchpriority="high">
                    <div class="p-3">
                        <h3 class="h5">Road-scene vehicle detection</h3>
                        <p>I compared bounding-box approaches and selected YOLOv8n. It scored 0.441 mAP@50 on the blind test. The browser demo classifies vehicles; it does not draw boxes.</p>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-primary" href="autonomous-driving-capstone.php">Driving case study</a>
                            <a class="btn btn-sm btn-outline-dark" href="autonomous-driving-demo.php">Try vehicle classifier</a>
                        </div>
                    </div>
                </article>
            </div>
            <div class="col">
                <article class="portfolio-project h-100">
                    <img src="assets/images/portfolio-vessel.webp" width="720" height="360" alt="Vessel demo screenshot showing a reference photo and its ranked result, Buoy." loading="lazy" decoding="async">
                    <div class="p-3">
                        <h3 class="h5">Vessel classification for port operations</h3>
                        <p>I compared a custom CNN with MobileNetV2 transfer learning.<?php if ($vesselComparison !== null): ?> The saved evaluation recorded <?php echo $vesselComparison['transfer']; ?> test accuracy for MobileNetV2 versus <?php echo $vesselComparison['baseline']; ?> for the baseline.<?php endif; ?></p>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-primary" href="automating-port-operations.php">Vessel case study</a>
                            <a class="btn btn-sm btn-outline-dark" href="vessel-demo.php">Try vessel classifier</a>
                        </div>
                    </div>
                </article>
            </div>
            <div class="col">
                <article class="portfolio-project h-100">
                    <img src="assets/images/portfolio-mask.webp" width="720" height="360" alt="Test examples where the model identified masks worn incorrectly." loading="lazy" decoding="async">
                    <div class="p-3">
                        <h3 class="h5">Three-class face mask detection</h3>
                        <p>I evaluated ResNet50 and EfficientNetB0 and exported a model for in-browser inference. ResNet50 recorded 98.51% accuracy on the course test split.</p>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-primary" href="capstone-session-10.php">Mask case study</a>
                            <a class="btn btn-sm btn-outline-dark" href="face-mask-demo.php">Try mask classifier</a>
                        </div>
                    </div>
                </article>
            </div>
        </div>
        <p class="mt-3 mb-0"><a href="projects.php">Browse all projects</a> <span class="mx-2" aria-hidden="true">|</span> <a href="incremental-capstone.php">Explore the capstone series</a></p>
    </section>

    <details class="content-card p-3 p-lg-4 mb-4">
        <summary class="section-title h4 mb-0">How I built the portfolio</summary>
        <p class="mt-3">I built the PHP site, front end, model hosting, and deployment workflow without a CMS or page builder.</p>

        <div class="row g-3">

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">🖥️</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Server &amp; Hosting</h3>
                    <ul class="stack-list mb-0">
                        <li>Plesk on Linux VPS</li>
                        <li>PHP 8.x via FastCGI</li>
                        <li>SFTP + SSH deploy pipeline</li>
                        <li>Laravel Herd (local dev)</li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">⚙️</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Back-End</h3>
                    <ul class="stack-list mb-0">
                        <li>PHP — custom MVC-style routing</li>
                        <li>JSON-driven result feeds</li>
                        <li>Dynamic includes architecture</li>
                        <li>Per-capstone content modules</li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">🎨</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Front-End &amp; Branding</h3>
                    <ul class="stack-list mb-0">
                        <li>Bootstrap 5 (custom-configured)</li>
                        <li>Hand-authored CSS design system</li>
                        <li>Custom FB logo + monogram</li>
                        <li>Responsive layouts and browser testing</li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">🤖</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">AI &amp; ML Layer</h3>
                    <ul class="stack-list mb-0">
                        <li>Python / TensorFlow / Keras</li>
                        <li>TensorFlow.js (in-browser inference)</li>
                        <li>Teachable Machine integration</li>
                        <li>Jupyter notebooks (Colab-ready)</li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">🗂️</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Data &amp; Storage</h3>
                    <ul class="stack-list mb-0">
                        <li>Git LFS for large datasets</li>
                        <li>CSV / image / JSON datasets</li>
                        <li>GitHub as source-of-truth</li>
                        <li>Exported model artefacts on-server</li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">🚀</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Deploy &amp; DevOps</h3>
                    <ul class="stack-list mb-0">
                        <li>PowerShell build + zip pipeline</li>
                        <li>Posh-SSH SFTP upload</li>
                        <li>SSH unzip-to-docroot on server</li>
                        <li>Git versioned every release</li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">📓</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Notebooks &amp; Science</h3>
                    <ul class="stack-list mb-0">
                        <li>pandas, NumPy, scikit-learn</li>
                        <li>Matplotlib / Seaborn</li>
                        <li>EfficientNet, ResNet50, LSTM</li>
                        <li>K-Means, PCA, Market Basket</li>
                    </ul>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stack-tile h-100 p-3 rounded-3">
                    <div class="stack-tile-icon">🛠️</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Toolchain</h3>
                    <ul class="stack-list mb-0">
                        <li>VS Code + GitHub Copilot</li>
                        <li>Google Colab (GPU training)</li>
                        <li>Python venv (3.12, local CPU)</li>
                        <li>PowerShell 7 + Posh-SSH</li>
                    </ul>
                </div>
            </div>

        </div>
    </details>

    <!-- ── Training Highlights ─────────────────────────────────────────────── -->
    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Project and Capstone Highlights</h2>
        <p class="mb-4">Explore the notebooks, data preparation, evaluation, and saved results behind these projects.</p>

        <div class="row g-3">

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Deep Learning · Published Project</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Autonomous Driving Vehicle Detection</h3>
                    <p class="small mb-2">Published dual-track project combining YOLOv8n vehicle detection, baseline model comparison, and a Tesla autopilot fatality analysis lane. The notebook preserves the full trial-and-error path instead of hiding weaker earlier attempts.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="autonomous-driving-capstone.php">View Project</a>
                        <a class="btn btn-sm btn-outline-primary" href="autonomous-driving-demo.php">Live Demo</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Deep Learning · Published Project</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Vessel Type Classifier for Port Operations</h3>
                    <p class="small mb-2">Published port-operations project comparing a custom CNN against transfer learning, preserving the metrics, training curves, and final recommendation alongside a browser-based demo.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="automating-port-operations.php">View Project</a>
                        <a class="btn btn-sm btn-outline-primary" href="vessel-demo.php">Live Demo</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Live Class Project</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Landsc8pe Instant Lawn Quote Concept</h3>
                    <p class="small mb-2">Standalone live-class concept page that turns a yard photo into a lawn-service quote, launch promotion, and booking flow with a more product-style presentation than the capstone pages.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="landsc8pe.php">View Project</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Deep Learning · Session 10</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">3-Class Face Mask Detector</h3>
                    <p class="small mb-2">EfficientNetB0 and ResNet50 trained on 12,000+ images across three classes: <em>with_mask</em>, <em>without_mask</em>, <em>mask_worn_incorrect</em>. Model exported to TensorFlow.js and Teachable Machine — both run live in-browser.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="capstone-session-10.php">View Capstone</a>
                        <a class="btn btn-sm btn-outline-primary" href="face-mask-demo.php">Live Demo</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Machine Learning · Session 5</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Bike Rental Demand Forecasting</h3>
                    <p class="small mb-2">Regression pipeline on UCI Bike Sharing dataset: feature engineering on weather/season/time variables, Random Forest + Linear Regression comparison, RMSE and R² evaluation.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="capstone-session-5.php">View Capstone</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Machine Learning · Session 6</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Adult Census Income Classifier</h3>
                    <p class="small mb-2">Binary classification on the UCI Adult Census dataset: encode + scale, train Decision Tree / Logistic Regression / Random Forest, ROC-AUC comparison, confusion matrix analysis.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="capstone-session-6.php">View Capstone</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">ML · Unsupervised</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Movie Recommendation Systems</h3>
                    <p class="small mb-2">User-based, item-based, and model-based collaborative filtering built on a user-item movie ratings matrix.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="capstone-session-8.php">View Capstone</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Deep Learning</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Bank Customer Churn</h3>
                    <p class="small mb-2">Artificial neural network workflow for predicting customer churn, with notebook evidence and model evaluation.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="capstone-session-9.php">View Capstone</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-4">
                <div class="highlight-tile h-100 p-3 rounded-3">
                    <span class="highlight-badge">Machine Learning</span>
                    <h3 class="h6 fw-bold mt-2 mb-1">Credit Card Customer Segmentation</h3>
                    <p class="small mb-2">Feature scaling, principal component analysis, and K-means clustering for customer segmentation.</p>
                    <div class="d-flex flex-wrap gap-1 mt-auto">
                        <a class="btn btn-sm btn-primary" href="capstone-session-7.php">View Capstone</a>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- ── Datasets on GitHub ──────────────────────────────────────────────── -->
    <section class="content-card p-4 p-lg-5 mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <h2 class="section-title mb-0">Datasets Hosted on GitHub</h2>
            <a class="btn btn-sm btn-outline-dark"
               href="https://github.com/FrancisBurnet/francisburnet/tree/main/Incremental%20Capstones"
               target="_blank" rel="noopener">Browse repo ↗</a>
        </div>
        <p class="mb-4">All datasets are version-controlled directly in the GitHub repo alongside their notebooks. Image data uses Git LFS — notebook clones pull full binary data automatically, no manual download step.</p>

        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <caption class="visually-hidden">Dataset inventory for the published capstones, including task type and linked source location.</caption>
                <thead class="table-dark">
                    <tr>
                        <th>Dataset</th>
                        <th>Rows / Size</th>
                        <th>Task</th>
                        <th>Capstone</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>NSMES1988 (Health Survey)</strong></td>
                        <td>Multi-year survey · health + socioeconomic</td>
                        <td>EDA / Regression / Classification</td>
                        <td>Sessions 1–4 — Applied Data Science</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/blob/main/Incremental%20Capstones/Applied%20Data%20Science%20with%20Python/Capstone%201/NSMES1988.csv" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                    <tr>
                        <td><strong>Florida Bike Rentals</strong></td>
                        <td>17,379 rows · weather + time features</td>
                        <td>Regression (Random Forest / Linear)</td>
                        <td>Session 5 — Machine Learning</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/blob/main/Incremental%20Capstones/Machine%20Learning%20Using%20Python/Capstone%20Session%205/FloridaBikeRentals.csv" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                    <tr>
                        <td><strong>Adult Census Income</strong></td>
                        <td>48,842 rows · 14 features</td>
                        <td>Binary Classification (DT / LR / RF)</td>
                        <td>Session 6 — Machine Learning</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/blob/main/Incremental%20Capstones/Machine%20Learning%20Using%20Python/Capstone%20Session%206/adultcensusincome.csv" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                    <tr>
                        <td><strong>Credit Card (CC General)</strong></td>
                        <td>Transactional · spending features</td>
                        <td>Clustering / Unsupervised (K-Means, PCA)</td>
                        <td>Session 7 — Machine Learning</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/blob/main/Incremental%20Capstones/Machine%20Learning%20Using%20Python/Capstone%20Session%207/CC%20GENERAL.csv" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                    <tr>
                        <td><strong>Movies &amp; Ratings</strong></td>
                        <td>User–item rating matrix</td>
                        <td>Collaborative Filtering / Recommendation</td>
                        <td>Session 8 — Machine Learning</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/tree/main/Incremental%20Capstones/Machine%20Learning%20Using%20Python/Capstone%20Session%208" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                    <tr>
                        <td><strong>Churn Modeling</strong></td>
                        <td>10,000 rows · customer demographics + account</td>
                        <td>Binary Classification (ANN)</td>
                        <td>Session 9 — Deep Learning</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/blob/main/Incremental%20Capstones/Deep%20Learning%20Specialization/Capstone%20Session%209/Churn_Modeling.csv" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                    <tr>
                        <td><strong>Face Mask Images</strong></td>
                        <td>~12,000 images · 3 classes · Git LFS</td>
                        <td>Image Classification (EfficientNetB0 / ResNet50)</td>
                        <td>Session 10 — Deep Learning</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/tree/main/Incremental%20Capstones/Deep%20Learning%20Specialization/Capstone%20Session%2010" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                    <tr>
                        <td><strong>Grammar &amp; Product Reviews</strong></td>
                        <td>Text corpus · product review sentences</td>
                        <td>Sentiment Analysis (LSTM / NLP)</td>
                        <td>Session 11 — Deep Learning</td>
                        <td><a href="https://github.com/FrancisBurnet/francisburnet/tree/main/Incremental%20Capstones/Deep%20Learning%20Specialization/Capstone%20Session%2011" target="_blank" rel="noopener" class="btn btn-xs btn-link p-0">↗</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ── Interactive Playgrounds ────────────────────────────────────────── -->
    <section id="live-demos" class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Live Demos</h2>
        <p class="mb-4">Explore the models and tools that power this portfolio — directly in your browser, no install required.</p>

        <div class="row g-4 mb-4">
            <!-- Autonomous Driving Demo -->
            <div class="col-lg-4">
                <div class="playground-card h-100 p-3 rounded-3">
                    <div class="playground-icon">🚗</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Autonomous Driving Demo Viewer</h3>
                    <p class="small mb-3">Run the published browser vehicle classifier on a sample, an uploaded image or video, or a camera feed.</p>
                    <a class="btn btn-primary btn-sm" href="autonomous-driving-demo.php">Open Driving Demo</a>
                </div>
            </div>
            <!-- Mask Detector Demo -->
            <div class="col-lg-4">
                <div class="playground-card h-100 p-3 rounded-3">
                    <div class="playground-icon">🎭</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Face Mask Detector — Live</h3>
                    <p class="small mb-3">Upload an image or use your webcam to run the 3-class ResNet50 capstone model in real time — fully in-browser via TensorFlow.js. Classifies <em>with_mask</em>, <em>without_mask</em>, and <em>mask_worn_incorrect</em>.</p>
                    <a class="btn btn-primary btn-sm" href="face-mask-demo.php">Open Mask Demo</a>
                </div>
            </div>
            <!-- Teachable Machine -->
            <div class="col-lg-4">
                <div class="playground-card h-100 p-3 rounded-3">
                    <div class="playground-icon">🧠</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Teachable Machine — Mask Detector</h3>
                    <p class="small mb-3">Compare a second three-class mask model using the same sample images, an upload, or your camera. Inference runs on your device.</p>
                    <a class="btn btn-outline-primary btn-sm" href="assets/demos/session-10-maskdetector.html?engine=tm" target="_blank">Open TM Mask Demo ↗</a>
                </div>
            </div>
            <!-- Vessel Demo -->
            <div class="col-lg-4">
                <div class="playground-card h-100 p-3 rounded-3">
                    <div class="playground-icon">🚢</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">Vessel Classifier Demo Viewer</h3>
                    <p class="small mb-3">Open the port-operations browser demo to review sample vessel classifications, probability output, and the final transfer-learning recommendation that outperformed the baseline CNN.</p>
                    <a class="btn btn-primary btn-sm" href="vessel-demo.php">Open Vessel Demo</a>
                </div>
            </div>
            <!-- TF Playground -->
            <div class="col-lg-4">
                <div class="playground-card h-100 p-3 rounded-3">
                    <div class="playground-icon">🔬</div>
                    <h3 class="h6 fw-bold mt-2 mb-1">TensorFlow Playground</h3>
                    <p class="small mb-3">Google's browser-based sandbox for experimenting with neural networks on synthetic data.</p>
                    <a class="btn btn-outline-secondary btn-sm"
                       href="https://playground.tensorflow.org/"
                       target="_blank" rel="noopener">Open TF Playground ↗</a>
                </div>
            </div>
        </div>

    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">What This Portfolio Does</h2>
        <div class="row g-3 mt-1">
            <div class="col-md-4">
                <div class="p-3 border rounded-3 h-100">
                    <h3 class="h5">Explain</h3>
                    <p class="mb-0">Each page explains objective, source data, and requirement coverage in grading-first structure.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3 h-100">
                    <h3 class="h5">Run</h3>
                    <p class="mb-0">Notebooks and live demos let visitors inspect the actual model outputs, not just screenshots.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 border rounded-3 h-100">
                    <h3 class="h5">Visualize</h3>
                    <p class="mb-0">Results render as charts, metrics, downloadable artifacts, and linked capstone materials.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5">
        <h2 class="section-title">Quick Launch</h2>
        <p>Use these entry points to explore the incremental capstone portfolio.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="incremental-capstone.php">Open Incremental Capstone Hub</a>
            <a class="btn btn-outline-dark" href="projects.php">Open Projects</a>
            <a class="btn btn-outline-secondary" href="about.php">Read About</a>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
