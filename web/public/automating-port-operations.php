<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/port-operations-results.php';

$currentPage = 'Projects';
$currentSubPage = 'Automating Port Operations';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$projectRoot = PORT_OPERATIONS_ROOT;
$colabNotebookUrl = 'https://colab.research.google.com/github/FrancisBurnet/francisburnet/blob/main/' . str_replace(' ', '%20', $projectRoot . '/notebooks/automating_port_operations_ordered_by_requirement.ipynb');
$notebookSourceUrl = project_artifact_absolute_url($projectRoot . '/notebooks/automating_port_operations_ordered_by_requirement.ipynb', true, false);
$requirementsUrl = project_artifact_absolute_url($projectRoot . '/requirements/automating_port_operations_requirements.md', false, true);
$manifestUrl = project_artifact_absolute_url($projectRoot . '/outputs/manifests/automating_port_operations_evidence_manifest.md', false, true);
$comparisonSummaryUrl = project_artifact_url(PORT_OPERATIONS_COMPARISON, true, false, anchored_return_path('model-results'));
$baselineSplitUrl = project_artifact_url(PORT_OPERATIONS_BASELINE_SPLIT, true, false, anchored_return_path('vessel-test-splits'));
$transferSplitUrl = project_artifact_url(PORT_OPERATIONS_TRANSFER_SPLIT, true, false, anchored_return_path('vessel-test-splits'));
$comparisonNotesUrl = project_artifact_absolute_url($projectRoot . '/outputs/manifests/model_comparison_observations.txt', false, true);
$customTrainingUrl = project_artifact_absolute_url($projectRoot . '/outputs/plots/custom_cnn_training_curves.png', false, true);
$customConfusionUrl = project_artifact_url(PORT_OPERATIONS_BASELINE_MATRIX, true, false, anchored_return_path('vessel-baseline-predictions'));
$customReportUrl = project_artifact_url(PORT_OPERATIONS_BASELINE_REPORT, true, false, anchored_return_path('vessel-baseline-predictions'));
$transferTrainingUrl = project_artifact_absolute_url($projectRoot . '/outputs/plots/transfer_learning_training_curves.png', false, true);
$vesselComparison = port_operations_comparison();
$baselineSplit = port_operations_read_split(PORT_OPERATIONS_BASELINE_SPLIT);
$transferSplit = port_operations_read_split(PORT_OPERATIONS_TRANSFER_SPLIT);
$baselinePredictions = port_operations_baseline_predictions($baselineSplit, $vesselComparison['baseline'] ?? null);
$matchingSplitClasses = $baselineSplit !== null && $transferSplit !== null
    && count(array_diff_key($baselineSplit['counts'], $transferSplit['counts'])) === 0;
$demoMetadata = port_operations_read_json(__DIR__ . '/' . PORT_OPERATIONS_DEMO_METADATA);
$demoAccuracy = port_operations_accuracy($demoMetadata['testAccuracy'] ?? null);

$heroImagePath = 'assets/images/automating-port-operations-hero-tech.png';
$heroImageAlt = 'Intelligent port operations scene with cargo vessels, cranes, and vessel classification overlays';
$heroEyebrow = 'Project';
$heroTitle = 'Automating Port Operations';
$heroSubtitle = 'A vessel-classification project built around image understanding, transfer learning, deployment tradeoffs, and live browser demonstration.';
$heroSummaryHtml = '<p class="mb-0">I compared a custom convolutional network with MobileNetV2 transfer learning and exported a classifier for the browser.</p>';
?>
<main id="main-content" class="container py-5" tabindex="-1">
    <?php require __DIR__ . '/../includes/page-hero.php'; ?>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Project at a glance</h2>
        <p>Classify images across nine categories, from buoys and kayaks to ferries and cruise ships. The notebook and saved results document the model comparison; the browser demo runs an exported MobileNetV2 model.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="vessel-demo.php">Try Vessel Classifier</a>
            <a class="btn btn-outline-dark" href="<?php echo htmlspecialchars((string) $notebookSourceUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">View Notebook</a>
            <a class="btn btn-outline-dark" href="#model-results">Read Model Results</a>
        </div>
    </section>

    <section id="model-results" class="content-card p-4 p-lg-5 mb-4" tabindex="-1" aria-labelledby="vessel-results-heading">
        <h2 class="section-title" id="vessel-results-heading">Model Results</h2>
        <p>The models were evaluated on different held-out splits. The saved scores describe each run; they do not isolate the effect of the architecture on a shared test set.</p>
        <?php if ($vesselComparison !== null): ?>
            <table class="table table-sm align-middle mb-3">
                <caption class="caption-top">Saved course evaluation by model</caption>
                <thead><tr><th scope="col">Model</th><th scope="col">Test images</th><th scope="col">Accuracy</th></tr></thead>
                <tbody>
                    <tr><th scope="row">Custom CNN baseline</th><td><?php echo $baselineSplit['total'] ?? 'Unavailable'; ?></td><td><?php echo $vesselComparison['baseline']; ?></td></tr>
                    <tr><th scope="row">MobileNetV2 transfer learning</th><td><?php echo $transferSplit['total'] ?? 'Unavailable'; ?></td><td><?php echo $vesselComparison['transfer']; ?></td></tr>
                </tbody>
            </table>
            <p><a href="<?php echo htmlspecialchars($comparisonSummaryUrl, ENT_QUOTES, 'UTF-8'); ?>">View model comparison JSON</a></p>
        <?php else: ?>
            <p>The saved comparison metrics are currently unavailable.</p>
        <?php endif; ?>
        <?php if ($demoAccuracy !== null): ?>
            <p>The <a href="<?php echo PORT_OPERATIONS_DEMO_METADATA; ?>">deployed browser export's metadata</a> records <?php echo $demoAccuracy; ?> test accuracy for its source model. It is a separate reported result, not the transfer-learning score in the comparison above.</p>
        <?php endif; ?>
        <p>These are test-set results from the project, not a measure of accuracy on arbitrary images or live port footage.</p>
        <?php if ($matchingSplitClasses): ?>
            <section id="vessel-test-splits" tabindex="-1" aria-labelledby="vessel-test-splits-heading">
                <h3 class="h5" id="vessel-test-splits-heading">Test splits by class</h3>
                <p>Classes are not equally represented. A class with only a few test images provides limited evidence about performance on that class.</p>
                <details class="mb-3 vessel-split-details">
                    <summary>Show test-image counts</summary>
                    <table class="table table-sm align-middle mb-0 vessel-split-table">
                        <caption class="caption-top">Held-out images by source label</caption>
                        <thead><tr><th scope="col">Class</th><th scope="col">Custom CNN</th><th scope="col">MobileNetV2</th></tr></thead>
                        <tbody>
                            <?php foreach ($baselineSplit['counts'] as $label => $count): ?>
                                <tr>
                                    <th scope="row"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $label)), ENT_QUOTES, 'UTF-8'); ?></th>
                                    <td><?php echo $count; ?></td>
                                    <td><?php echo $transferSplit['counts'][$label]; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
                <ul>
                    <li><a href="<?php echo htmlspecialchars($baselineSplitUrl, ENT_QUOTES, 'UTF-8'); ?>">Custom CNN split manifest</a></li>
                    <li><a href="<?php echo htmlspecialchars($transferSplitUrl, ENT_QUOTES, 'UTF-8'); ?>">MobileNetV2 split manifest</a></li>
                </ul>
            </section>
        <?php endif; ?>
        <section id="vessel-baseline-predictions" tabindex="-1" aria-labelledby="vessel-baseline-predictions-heading">
            <h3 class="h5" id="vessel-baseline-predictions-heading">Custom CNN confusion matrix</h3>
            <?php if ($baselinePredictions !== null): ?>
                <p>The baseline correctly classified <?php echo $baselinePredictions['correct']; ?> of <?php echo $baselineSplit['total']; ?> test images. It correctly identified at least one image in <?php echo $baselinePredictions['classesCorrect']; ?> of <?php echo count($baselinePredictions['predictions']); ?> classes. These counts are for the baseline only, not MobileNetV2 or the browser demo.</p>
                <details class="mb-3 vessel-split-details">
                    <summary>Show predictions by actual class</summary>
                    <table class="table table-sm align-middle mb-0 vessel-split-table">
                        <caption class="caption-top">Custom CNN predictions for each actual class. Unlisted predictions have a count of zero.</caption>
                        <thead><tr><th scope="col">Actual class</th><th scope="col">Correct</th><th scope="col">Incorrect predictions</th></tr></thead>
                        <tbody>
                            <?php foreach ($baselinePredictions['predictions'] as $actual => $counts): ?>
                                <?php
                                $notCorrect = array_diff_key($counts, [$actual => true]);
                                $errorLabels = [];
                                foreach ($notCorrect as $prediction => $count) {
                                    $errorLabels[] = str_replace('_', ' ', $prediction) . ': ' . $count;
                                }
                                ?>
                                <tr>
                                    <th scope="row"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $actual)), ENT_QUOTES, 'UTF-8'); ?></th>
                                    <td><?php echo $counts[$actual] ?? 0; ?></td>
                                    <td><?php echo htmlspecialchars($errorLabels === [] ? 'None' : implode('; ', $errorLabels), ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </details>
            <?php else: ?>
                <p>The verified text breakdown is unavailable for the current saved files.</p>
            <?php endif; ?>
            <ul class="mb-0">
                <li><a href="<?php echo htmlspecialchars($customConfusionUrl, ENT_QUOTES, 'UTF-8'); ?>">View original confusion matrix image</a></li>
                <li><a href="<?php echo htmlspecialchars($customReportUrl, ENT_QUOTES, 'UTF-8'); ?>">Read the baseline classification report</a></li>
            </ul>
        </section>
    </section>

    <section class="content-card p-4 p-lg-5 mb-4">
        <h2 class="section-title">Notebook and Evidence</h2>
        <div class="row row-cols-1 row-cols-lg-2 g-3">
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $requirementsUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Requirements</span>
                    <h3 class="h5 mb-1">Verbatim task map</h3>
                    <p class="text-secondary mb-0">The requirement list that drives the notebook sections.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $manifestUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Evidence manifest</span>
                    <h3 class="h5 mb-1">Run outputs and artifacts</h3>
                    <p class="text-secondary mb-0">Saved notebooks, plots, metrics, and supporting notes.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $customTrainingUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Custom CNN plot</span>
                    <h3 class="h5 mb-1">Training curves</h3>
                    <p class="text-secondary mb-0">Baseline loss and accuracy history.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="#vessel-baseline-predictions">
                    <span class="artifact-label d-inline-block mb-2">Custom CNN plot</span>
                    <h3 class="h5 mb-1">Confusion matrix</h3>
                    <p class="text-secondary mb-0">Read the baseline prediction counts or open the original heatmap.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $transferTrainingUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Transfer learning plot</span>
                    <h3 class="h5 mb-1">Training curves</h3>
                    <p class="text-secondary mb-0">Training history for the saved MobileNetV2 run.</p>
                </a>
            </div>
            <div class="col">
                <a class="artifact-card d-block p-3 h-100 text-decoration-none" href="<?php echo htmlspecialchars((string) $comparisonNotesUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">
                    <span class="artifact-label d-inline-block mb-2">Comparison notes</span>
                    <h3 class="h5 mb-1">Final observation</h3>
                    <p class="text-secondary mb-0">The notebook note that records why transfer learning is preferred.</p>
                </a>
            </div>
            <div class="col">
                <div class="artifact-card p-3 h-100">
                    <span class="artifact-label d-inline-block mb-2">Notebook access</span>
                    <h3 class="h5 mb-1">Source notebook</h3>
                    <p class="text-secondary mb-3">The notebook shows the training workflow and an earlier saved baseline run. Use the model results above for the run published on this page. Retraining requires the project checkout and original training images, which are not included with the public notebook.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-primary btn-sm" href="<?php echo htmlspecialchars((string) $notebookSourceUrl, ENT_QUOTES, 'UTF-8'); ?>">Read Saved Notebook</a>
                        <a class="btn btn-outline-dark btn-sm" href="<?php echo htmlspecialchars((string) $colabNotebookUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noreferrer">View in Colab (new tab)</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
