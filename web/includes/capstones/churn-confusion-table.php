<?php

declare(strict_types=1);

$counts = $summaryData['confusion_matrix'] ?? null;
if (!is_array($counts) || !array_is_list($counts) || count($counts) !== 2) {
    return;
}
foreach ($counts as $row) {
    if (!is_array($row) || !array_is_list($row) || count($row) !== 2 ||
        !is_int($row[0]) || !is_int($row[1]) || min($row) < 0) {
        return;
    }
}
[$stayed, $left] = $counts;
$leftTotal = array_sum($left);
$testTotal = array_sum($stayed) + $leftTotal;
?>
<div class="mb-4">
    <p>The model predicted churn at a score of 0.5 or higher. On the <?php echo number_format($testTotal); ?> held-out records,
        it detected <?php echo number_format($left[1]); ?> of <?php echo number_format($leftTotal); ?> customers who left and missed <?php echo number_format($left[0]); ?>.</p>
    <table class="table table-sm align-middle mb-2 capstone-score-table">
        <caption class="caption-top">Bank customer churn: held-out confusion matrix</caption>
        <thead>
            <tr>
                <th scope="col">Actual outcome</th>
                <th scope="col" class="text-end">Predicted stayed</th>
                <th scope="col" class="text-end">Predicted left</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th scope="row" class="fw-normal">Stayed</th>
                <td class="text-end"><?php echo number_format($stayed[0]); ?></td>
                <td class="text-end"><?php echo number_format($stayed[1]); ?></td>
            </tr>
            <tr>
                <th scope="row" class="fw-normal">Left</th>
                <td class="text-end"><?php echo number_format($left[0]); ?></td>
                <td class="text-end"><?php echo number_format($left[1]); ?></td>
            </tr>
        </tbody>
    </table>
    <?php if (project_artifact_exists($summaryPath)): ?>
        <p class="mb-0"><a href="<?php echo htmlspecialchars(project_artifact_url($summaryPath, true, false, anchored_return_path('outputs-and-results')), ENT_QUOTES, 'UTF-8'); ?>">View source churn summary JSON</a></p>
    <?php endif; ?>
</div>
