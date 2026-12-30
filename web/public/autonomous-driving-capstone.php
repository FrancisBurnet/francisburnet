<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/portfolio-model-results.php';

$currentPage = 'Projects';
$currentSubPage = 'Autonomous Driving Capstone';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$projectRoot = DRIVING_CAPSTONE_ROOT;
$yoloResults = driving_yolo_results();
$yoloLabels = [
    'test_map50' => 'mAP@50',
    'test_map50_95' => 'mAP@50&ndash;95',
    'test_precision' => 'precision',
    'test_recall' => 'recall',
];
$yoloMetrics = [];
foreach ($yoloLabels as $key => $label) {
    if (isset($yoloResults[$key])) {
        $yoloMetrics[] = $label . ' ' . number_format($yoloResults[$key], 4);
    }
}
$notebookUrl = project_artifact_absolute_url($projectRoot . '/notebooks/autonomous_driving_capstone_ordered_by_requirement.ipynb', true, false);
$pdfUrl = project_artifact_absolute_url($projectRoot . '/1739779188_capstone1problemstatement.pdf', true, false);
$requirementsUrl = project_artifact_absolute_url($projectRoot . '/requirements/autonomous_driving_capstone_requirements.md', false, true);
$rulesUrl = project_artifact_absolute_url($projectRoot . '/requirements/autonomous_driving_capstone_rules.md', false, true);
$writeupPdfUrl = project_artifact_absolute_url($projectRoot . '/writeup/Autonomous_Driving_Writeup.pdf', false, true);
$datasetSetupUrl = project_artifact_absolute_url($projectRoot . '/requirements/Dataset_Setup_Instructions.txt', false, true);
$modelTrialsUrl = project_artifact_absolute_url($projectRoot . '/outputs/tables/part1_model_trials_comparison.csv', false, true);
$yoloMetricsUrl = project_artifact_absolute_url(DRIVING_YOLO_RESULTS, false, true);
$annotationMetricsUrl = project_artifact_absolute_url($projectRoot . '/outputs/tables/2c_complete_annotation_model_metrics.csv', false, true);
$yoloGridUrl = project_artifact_absolute_url($projectRoot . '/outputs/figures/2d_yolo_prediction_grid.png', false, false);
$baselineGridUrl = project_artifact_absolute_url($projectRoot . '/outputs/figures/2d_sample_inference_grid.png', false, false);
$eventsByYearUrl = project_artifact_absolute_url($projectRoot . '/outputs/figures/4a_events_by_date_and_year.png', false, false);
$eventsByLocationUrl = project_artifact_absolute_url($projectRoot . '/outputs/figures/4b_events_by_location.png', false, false);
$autopilotDeathsUrl = project_artifact_absolute_url($projectRoot . '/outputs/figures/4j_verified_autopilot_deaths_distribution.png', false, false);
$safetyReturn = anchored_return_path('crash-record-charts');
$eventsByYearDataUrl = project_artifact_url($projectRoot . '/outputs/tables/4a_events_by_year.csv', true, false, $safetyReturn);
$eventsByCountryDataUrl = project_artifact_url($projectRoot . '/outputs/tables/4b_events_by_country.csv', true, false, $safetyReturn);
$autopilotDeathsDataUrl = project_artifact_url($projectRoot . '/outputs/tables/4j_verified_autopilot_deaths_distribution.csv', true, false, $safetyReturn);
$demoUrl = 'autonomous-driving-demo.php';

$heroImagePath = 'assets/images/autonomous-driving-capstone-hero-tech.png';
$heroImageAlt = 'Autonomous vehicle on a smart highway with detection overlays and analytics panels';
$heroEyebrow = 'Project';
$heroTitle = 'Autonomous Driving Object Detection';
$heroSubtitle = 'Computer vision work focused on road-scene object recognition, bounding-box interpretation, model comparison, and browser-based demonstration.';
$heroSummaryHtml = '<p class="mb-0">Vehicle detection model trials, YOLO-based final selection, and Tesla autopilot safety analysis presented as one published portfolio project.</p>';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php require __DIR__ . '/../includes/page-hero.php'; ?>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Project at a glance</h2>
        <p>This published project combines two complementary lanes of work. The first lane is a vehicle object-detection workflow that compares several modeling strategies before selecting YOLOv8n as the final detector. The second lane is a Tesla autopilot fatality analysis that cleans and explores the crash dataset to surface yearly, geographic, and outcome patterns.</p>
        <p>The live demo uses a separate vehicle image classifier. It predicts a vehicle category without drawing bounding boxes and does not run YOLOv8n.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="<?php echo htmlspecialchars((string) $demoUrl, ENT_QUOTES, 'UTF-8'); ?>">Try Browser Vehicle Classifier</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars((string) $notebookUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">View Notebook</a>
            <a class="btn btn-outline-dark" href="#project-writeup">Read Writeup</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars((string) $writeupPdfUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Download Writeup (PDF)</a>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Problem Statement</h2>
        <p>The object-detection lane asks me to identify vehicles in road-scene imagery and localize them with bounding boxes. The analytics lane asks me to inspect the Tesla fatal crash dataset and explain patterns related to dates, locations, deaths per event, and verified autopilot involvement.</p>
        <p class="mb-0">I preserved the full model trial history in the notebook so visitors can see the real decision path from baseline regressors to a true object detector instead of only seeing the final answer.</p>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Why This Project Matters</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3">
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <span class="artifact-label d-inline-block mb-2">Object detection</span>
                    <h3 class="h5 mb-1">Multiple model trials</h3>
                    <p class="mb-0">The notebook keeps the custom CNN baseline, the MobileNetV2 transfer attempt, the full-annotation benchmark, and the final YOLOv8n detector visible for real side-by-side review.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <span class="artifact-label d-inline-block mb-2">Data clarity</span>
                    <h3 class="h5 mb-1">Headerless labels explained</h3>
                    <p class="mb-0">The project documents that the Part 1 labels file has no headers and explicitly interprets each row as <code>image_id, label, xmin, ymin, xmax, ymax</code>.</p>
                </div>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <span class="artifact-label d-inline-block mb-2">Portfolio depth</span>
                    <h3 class="h5 mb-1">Modeling plus analytics</h3>
                    <p class="mb-0">The final page shows both deep-learning workflow decisions and a second analysis track built around exploratory data analysis and reporting.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Final Model Selection</h2>
        <p>I tested several approaches and selected YOLOv8n as the final image detector because it behaves like a real object detector instead of collapsing toward center-biased single-box predictions. The complete-annotation model is still useful in the notebook because it preserves the full bounding-box dataset even when every local image is not present.</p>
        <div class="row row-cols-1 row-cols-lg-2 g-3">
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $modelTrialsUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Model comparison</span>
                    <h3 class="h5 mb-1">Part 1 trial matrix</h3>
                    <p class="text-secondary mb-0">CSV summary covering the custom CNN baseline, MobileNetV2 transfer attempt, full-annotation benchmark, and YOLOv8n final detector.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $yoloMetricsUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">YOLO metrics</span>
                    <h3 class="h5 mb-1">Final detector results</h3>
                    <p class="text-secondary mb-0">Saved blind-test metrics for the selected YOLOv8n lane, including mAP, precision, and recall.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $annotationMetricsUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Complete dataset lane</span>
                    <h3 class="h5 mb-1">Full-annotation benchmark</h3>
                    <p class="text-secondary mb-0">The second Part 1 lane uses the complete bounding-box table even though it is not an image-based detector.</p>
                </a>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <span class="artifact-label d-inline-block mb-2">Selected detector</span>
                    <h3 class="h5 mb-1">Why YOLO wins</h3>
                    <p class="mb-0">YOLOv8n gave the best structural fit for the assignment by producing true detection outputs and avoiding the center-box collapse behavior that appeared in the simpler single-box regressors.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Prediction Evidence</h2>
        <p>The baseline detector output is useful because it shows the earlier limitations, while the YOLO grid shows the stronger final object-detection behavior.</p>
        <div class="row row-cols-1 row-cols-lg-2 g-4">
            <div class="col">
                <figure class="artifact-card p-3 h-100 mb-0">
                    <span class="artifact-label d-inline-block mb-2">Baseline comparison</span>
                    <h3 class="h5 mb-2">Single-box regressor output</h3>
                    <img class="img-fluid rounded border mb-3" src="<?php echo htmlspecialchars((string) $baselineGridUrl, ENT_QUOTES, 'UTF-8'); ?>" width="2520" height="2520" loading="lazy" decoding="async" alt="Nine road-camera images comparing labeled and predicted vehicle boxes">
                    <figcaption class="small text-secondary">The red prediction boxes can miss the green reference boxes even when the class is right. For example, the baseline correctly labels the articulated truck but puts its box above the truck. It labels the bus as a generic motorized vehicle and puts its box on empty road.</figcaption>
                </figure>
            </div>
            <div class="col">
                <figure class="artifact-card p-3 h-100 mb-0">
                    <span class="artifact-label d-inline-block mb-2">Final detector evidence</span>
                    <h3 class="h5 mb-2">YOLOv8n prediction grid</h3>
                    <img class="img-fluid rounded border mb-3" src="<?php echo htmlspecialchars((string) $yoloGridUrl, ENT_QUOTES, 'UTF-8'); ?>" width="1080" height="720" loading="lazy" decoding="async" alt="Nine road-camera images with YOLOv8n detections, class labels, and confidence scores">
                    <figcaption class="small text-secondary">On the same articulated-truck image, YOLOv8n places a box around the truck and rates the detection 0.98 confidence. A nighttime frame shows three separate car detections. These examples illustrate localization and multi-object output; they do not measure accuracy.</figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section id="crash-record-charts" class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Tesla Crash-Record Analysis</h2>
        <p>The course dataset contains 303 cleaned fatal-event records. These charts report counts in those records, not crash rates, an independent verification of Autopilot use, or evidence of causation.</p>
        <div class="row row-cols-1 row-cols-lg-3 g-3">
            <div class="col">
                <figure class="mb-0">
                    <img class="img-fluid rounded border" src="<?php echo htmlspecialchars((string) $eventsByYearUrl, ENT_QUOTES, 'UTF-8'); ?>" width="2700" height="900" loading="lazy" decoding="async" alt="Line chart of counts by date and bar chart of counts by year">
                    <figcaption class="mt-2">
                        <h3 class="h5">When events were recorded</h3>
                        <p>Among the 294 records with usable dates, the highest annual count was 93 in 2022, up from 58 in 2021. Individual dates had one to three recorded events. The dataset contains three records dated 2023; the counts alone do not establish comparable coverage across years.</p>
                        <a href="<?php echo htmlspecialchars($eventsByYearDataUrl, ENT_QUOTES, 'UTF-8'); ?>">View yearly event counts (CSV)</a>
                    </figcaption>
                </figure>
            </div>
            <div class="col">
                <figure class="mb-0">
                    <img class="img-fluid rounded border" src="<?php echo htmlspecialchars((string) $eventsByLocationUrl, ENT_QUOTES, 'UTF-8'); ?>" width="2520" height="1080" loading="lazy" decoding="async" alt="Two bar charts of countries and states with the most recorded events">
                    <figcaption class="mt-2">
                        <h3 class="h5">Where events were recorded</h3>
                        <p>The United States had the most records (215), followed by China (16) and Germany (11). California led the named states (91), followed by Florida (32). The state field was unknown in 88 records.</p>
                        <details class="mb-2">
                            <summary>All state categories shown</summary>
                            <p class="mt-2">California 91; unknown 88; Florida 32; Georgia 9; Arizona 8; Pennsylvania 7; New York and Ohio 6 each; Utah 5; Nevada, Virginia, Missouri, and Texas 4 each; Illinois and Washington 3 each.</p>
                        </details>
                        <a href="<?php echo htmlspecialchars($eventsByCountryDataUrl, ENT_QUOTES, 'UTF-8'); ?>">View country event counts (CSV)</a>
                    </figcaption>
                </figure>
            </div>
            <div class="col">
                <figure class="mb-0">
                    <img class="img-fluid rounded border" src="<?php echo htmlspecialchars((string) $autopilotDeathsUrl, ENT_QUOTES, 'UTF-8'); ?>" width="1620" height="900" loading="lazy" decoding="async" alt="Bar chart grouping fatal events by the number of deaths marked as verified Autopilot in the dataset">
                    <figcaption class="mt-2">
                        <h3 class="h5">Deaths recorded with verified Autopilot use</h3>
                        <p>Of 303 events, the dataset marked no deaths as verified Autopilot in 286 events, one death in 13, two deaths in three, and three deaths in one. That is 22 deaths across the 17 events with a nonzero count.</p>
                        <a href="<?php echo htmlspecialchars($autopilotDeathsDataUrl, ENT_QUOTES, 'UTF-8'); ?>">View Autopilot death distribution (CSV)</a>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Artifact Access</h2>
        <div class="row row-cols-1 row-cols-lg-2 g-3">
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $pdfUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Source brief</span>
                    <h3 class="h5 mb-1">Original project PDF</h3>
                    <p class="text-secondary mb-0">Open the assignment problem statement used to structure the notebook and artifact exports.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $requirementsUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Requirements</span>
                    <h3 class="h5 mb-1">Requirement map</h3>
                    <p class="text-secondary mb-0">Open the ordered requirement file that maps the published notebook to the project brief.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $rulesUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Rule set</span>
                    <h3 class="h5 mb-1">Project execution rules</h3>
                    <p class="text-secondary mb-0">Open the adapted rule set that guided the capstone build, artifact naming, and notebook structure.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $datasetSetupUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Dataset setup</span>
                    <h3 class="h5 mb-1">Relative placement instructions</h3>
                    <p class="text-secondary mb-0">Plain setup instructions showing where the datasets need to live when someone wants to rerun the project locally.</p>
                </a>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars((string) $writeupPdfUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">Open PDF Writeup</a>
            <a class="btn btn-primary" href="<?php echo htmlspecialchars((string) $demoUrl, ENT_QUOTES, 'UTF-8'); ?>">Open Demo Viewer</a>
        </div>
    </section>

    <section id="project-writeup" class="content-card p-4 p-lg-5 mt-4" aria-labelledby="writeup-heading">
        <h2 id="writeup-heading" class="section-title">Project Writeup</h2>
        <p>I built and evaluated a road-scene vehicle detector and separately analyzed the course dataset of Tesla fatal crashes. The notebook preserves both workflows. I did not include the raw datasets in the submission.</p>

        <h3 class="h5">Vehicle detection approach</h3>
        <p>I defined the schema for the headerless annotation CSV, aligned the annotations with road images, and held back a blind test split. I compared a custom CNN, a MobileNetV2 transfer-learning detector, an annotation-only benchmark, and YOLOv8n.</p>
        <ul>
            <li><strong>Custom CNN:</strong> classification accuracy 0.5946 and mean intersection over union (IoU) 0.0910. Its boxes tended to cluster near the center of the image.</li>
            <li><strong>MobileNetV2 transfer detector:</strong> classification accuracy 0.5179 and mean IoU 0.0174. It performed worse than the simpler baseline on the blind split.</li>
            <li><strong>Annotation-only benchmark:</strong> accuracy 0.7836. It used bounding-box annotations rather than image pixels, so it was not a candidate for the final image detector.</li>
            <li><strong>YOLOv8n:</strong> I selected it because it detects and localizes vehicles from images.<?php if ($yoloMetrics !== []): ?> Blind-test results: <?php echo implode(', ', $yoloMetrics); ?>.<?php endif; ?> This coursework does not establish readiness for use in a vehicle.</li>
        </ul>

        <h3 class="h5">Crash-record analysis</h3>
        <p>I checked missing values, removed duplicates, and standardized the columns. In the cleaned records, the United States was the most frequently recorded country and California the most frequently recorded state. The records averaged 1.17 deaths per event.</p>
        <p>The writeup recorded 118 Tesla driver deaths, 45 Tesla occupant deaths, 44 cyclist or pedestrian events, 110 collisions with other vehicles, and 22 deaths marked as involving verified Autopilot use in the source dataset. These are counts from the course dataset, not estimates of risk or evidence of causation.</p>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
