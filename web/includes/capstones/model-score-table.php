<?php

declare(strict_types=1);

$comparison = match ($capstoneProject['key']) {
    'capstone-session-5' => [
        'caption' => 'Bike rental demand: held-out scores',
        'context' => 'All three regressors used the same 80:20 split. Smaller RMSE (root mean squared error) and MAE (mean absolute error) are better; both are measured in rentals per hour. The saved RMSE scores differ by less than one rental per hour.',
        'rows' => 'model_results',
        'columns' => ['rmse' => ['RMSE', 2], 'mae' => ['MAE', 2], 'r2' => ['R-squared', 3]],
        'rank' => 'rmse',
        'file' => 'session_5_model_metrics.csv',
    ],
    'capstone-session-6' => [
        'caption' => 'Adult Census income: held-out scores',
        'context' => 'All six classifiers used the same stratified 80:20 split. Only the training split was oversampled. Accuracy measures all correct predictions; F1 combines precision and recall for the above-$50,000 class. This comparison does not evaluate performance by demographic group.',
        'rows' => 'model_results',
        'columns' => ['accuracy' => ['Accuracy', 2, true], 'f1_score' => ['F1', 3]],
        'rank' => 'f1_score',
        'tie' => 'accuracy',
        'descending' => true,
        'file' => 'session_6_model_metrics.csv',
    ],
    'capstone-session-8' => [
        'caption' => 'Movie recommendations: five-fold rating errors',
        'context' => 'The models used the same five rating folds. Mean RMSE describes performance across the folds; lowest-fold RMSE is each model\'s best single fold, not a separate test score. Smaller values are better.',
        'rows' => 'model_cv_results',
        'columns' => ['rmse' => ['Mean RMSE', 3], 'best_score' => ['Lowest-fold RMSE', 3]],
        'rank' => 'rmse',
        'file' => 'session_8_model_cv_results.csv',
    ],
    'capstone-session-10' => [
        'caption' => 'Face mask detection: course test scores',
        'context' => 'Both models used the same generated course test split. These scores compare the original course runs, not the exported browser models or the separate Teachable Machine demo.',
        'rows' => 'model_results',
        'columns' => ['test_accuracy' => ['Test accuracy', 2, true], 'test_loss' => ['Test loss', 4]],
        'rank' => 'test_accuracy',
        'descending' => true,
        'file' => 'session_10_model_comparison.csv',
    ],
    default => null,
};

if ($comparison === null) {
    return;
}

$scoreRows = $summaryData[$comparison['rows']] ?? [];
$scoreRows = is_array($scoreRows) ? array_values(array_filter($scoreRows, static function ($row) use ($comparison): bool {
    if (!is_array($row) || !is_string($row['model'] ?? null) || $row['model'] === '') {
        return false;
    }
    foreach ($comparison['columns'] as $key => $_column) {
        if (!is_int($row[$key] ?? null) && !is_float($row[$key] ?? null)) {
            return false;
        }
    }
    return true;
})) : [];
if ($scoreRows === []) {
    return;
}

$rankMetric = $comparison['rank'];
$tieMetric = $comparison['tie'] ?? $rankMetric;
usort($scoreRows, static fn(array $a, array $b): int => empty($comparison['descending'])
    ? $a[$rankMetric] <=> $b[$rankMetric]
    : (($b[$rankMetric] <=> $a[$rankMetric]) ?: ($b[$tieMetric] <=> $a[$tieMetric])));
$metricsFile = $capstoneRoot . '/outputs/' . $comparison['file'];
$escapeScore = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<div class="mb-4">
    <p><?php echo $escapeScore($comparison['context']); ?></p>
    <table class="table table-sm align-middle mb-2 capstone-score-table">
        <caption class="caption-top"><?php echo $escapeScore($comparison['caption']); ?></caption>
        <thead>
            <tr>
                <th scope="col">Model</th>
                <?php foreach ($comparison['columns'] as [$heading]): ?>
                    <th scope="col" class="text-end"><?php echo $escapeScore($heading); ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($scoreRows as $row): ?>
                <tr>
                    <th scope="row" class="text-break fw-normal"><?php echo $escapeScore($row['model']); ?></th>
                    <?php foreach ($comparison['columns'] as $key => $column): ?>
                        <?php $percent = $column[2] ?? false; ?>
                        <td class="text-end"><?php echo number_format($row[$key] * ($percent ? 100 : 1), $column[1]) . ($percent ? '%' : ''); ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (project_artifact_exists($metricsFile)): ?>
        <p class="mb-0"><a href="<?php echo $escapeScore(project_artifact_url($metricsFile, true, false, anchored_return_path('outputs-and-results'))); ?>">View source metrics CSV</a></p>
    <?php endif; ?>
</div>
