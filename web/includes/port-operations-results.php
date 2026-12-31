<?php

declare(strict_types=1);

require_once __DIR__ . '/artifact-helpers.php';

const PORT_OPERATIONS_ROOT = 'Projects/Deep Learning Specialization/Automating Port Operations';
const PORT_OPERATIONS_COMPARISON = PORT_OPERATIONS_ROOT . '/outputs/manifests/model_comparison_summary.json';
const PORT_OPERATIONS_BASELINE_SPLIT = PORT_OPERATIONS_ROOT . '/outputs/manifests/custom_cnn_split_manifest.json';
const PORT_OPERATIONS_TRANSFER_SPLIT = PORT_OPERATIONS_ROOT . '/outputs/manifests/transfer_learning_split_manifest.json';
const PORT_OPERATIONS_DEMO_METADATA = 'assets/models/automating-port-operations-transfer/metadata.json';
const PORT_OPERATIONS_BASELINE_MATRIX = PORT_OPERATIONS_ROOT . '/outputs/plots/custom_cnn_confusion_matrix.png';
const PORT_OPERATIONS_BASELINE_REPORT = PORT_OPERATIONS_ROOT . '/outputs/manifests/custom_cnn_classification_report.txt';

function port_operations_read_json(string $path): array
{
    if (!is_file($path) || !is_readable($path)) {
        return [];
    }

    $contents = file_get_contents($path);
    $data = $contents === false ? null : json_decode($contents, true);
    return is_array($data) ? $data : [];
}

function port_operations_accuracy(mixed $value): ?string
{
    if ((!is_float($value) && !is_int($value)) || !is_finite($value) || $value < 0 || $value > 1) {
        return null;
    }

    return number_format($value * 100, 2, '.', '') . '%';
}

function port_operations_comparison(): ?array
{
    try {
        $summary = port_operations_read_json(project_artifact_fs_path(PORT_OPERATIONS_COMPARISON));
    } catch (RuntimeException) {
        return null;
    }

    $baseline = port_operations_accuracy($summary['custom_cnn']['accuracy'] ?? null);
    $transfer = port_operations_accuracy($summary['transfer_learning']['accuracy'] ?? null);
    return $baseline !== null && $transfer !== null ? ['baseline' => $baseline, 'transfer' => $transfer] : null;
}

function port_operations_read_split(string $artifact): ?array
{
    try {
        $split = port_operations_read_json(project_artifact_fs_path($artifact));
    } catch (RuntimeException) {
        return null;
    }

    $counts = [];
    if (!is_array($split['class_counts'] ?? null) || count($split['class_counts']) !== 9) {
        return null;
    }
    foreach ($split['class_counts'] as $label => $row) {
        if (!is_string($label) || !is_array($row) || !is_int($row['test'] ?? null) || $row['test'] <= 0) {
            return null;
        }
        $counts[$label] = $row['test'];
    }
    $total = array_sum($counts);
    if ($total !== ($split['test_total'] ?? null)) {
        return null;
    }
    return ['total' => $total, 'counts' => $counts];
}

function port_operations_baseline_predictions(?array $split, ?string $accuracy): ?array
{
    // Transcribed from the published heatmap. A replacement image needs its own verified counts.
    $expectedImageHash = '846c025c38c3207fff29bf72426ada140b43a3a8e9ebfb0ee8b27ffe889cb246';
    $predictions = [
        'buoy' => ['cruise_ship' => 1, 'gondola' => 3, 'sailboat' => 7],
        'cruise_ship' => ['cruise_ship' => 3, 'gondola' => 12, 'sailboat' => 24],
        'ferry_boat' => ['cruise_ship' => 1, 'gondola' => 3, 'sailboat' => 9],
        'freight_boat' => ['gondola' => 1, 'kayak' => 1, 'sailboat' => 3],
        'gondola' => ['cruise_ship' => 3, 'gondola' => 33, 'sailboat' => 3],
        'inflatable_boat' => ['cruise_ship' => 1, 'gondola' => 2, 'sailboat' => 1],
        'kayak' => ['cruise_ship' => 2, 'gondola' => 21, 'sailboat' => 18],
        'paper_boat' => ['cruise_ship' => 1, 'gondola' => 2, 'sailboat' => 4],
        'sailboat' => ['cruise_ship' => 2, 'gondola' => 18, 'sailboat' => 58],
    ];
    if ($split === null || count(array_diff_key($predictions, $split['counts'])) !== 0) {
        return null;
    }
    $correct = 0;
    $classesCorrect = 0;
    foreach ($predictions as $actual => $counts) {
        if (array_sum($counts) !== $split['counts'][$actual]) {
            return null;
        }
        $matches = $counts[$actual] ?? 0;
        $correct += $matches;
        $classesCorrect += (int) ($matches > 0);
    }
    if (port_operations_accuracy($correct / $split['total']) !== $accuracy) {
        return null;
    }

    try {
        $image = project_artifact_fs_path(PORT_OPERATIONS_BASELINE_MATRIX);
    } catch (RuntimeException) {
        return null;
    }
    if (!is_file($image) || !is_readable($image) || hash_file('sha256', $image) !== $expectedImageHash) {
        return null;
    }
    return ['correct' => $correct, 'classesCorrect' => $classesCorrect, 'predictions' => $predictions];
}
