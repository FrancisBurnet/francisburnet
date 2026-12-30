<?php

declare(strict_types=1);

require_once __DIR__ . '/artifact-helpers.php';

const MASK_CAPSTONE_ROOT = 'Incremental Capstones/Deep Learning Specialization/Capstone Session 10';
const MASK_CAPSTONE_SUMMARY = MASK_CAPSTONE_ROOT . '/outputs/session_10_summary.json';
const DRIVING_CAPSTONE_ROOT = 'Projects/Deep Learning Specialization/Autonomous Driving Capstone';
const DRIVING_YOLO_RESULTS = DRIVING_CAPSTONE_ROOT . '/outputs/tables/2c_yolo_model_metrics.csv';

function portfolio_result_path(string $relativePath): ?string
{
    try {
        $path = project_artifact_fs_path($relativePath);
    } catch (RuntimeException) {
        return null;
    }
    return is_file($path) && is_readable($path) ? $path : null;
}

function mask_capstone_summary(): array
{
    $path = portfolio_result_path(MASK_CAPSTONE_SUMMARY);
    $contents = $path === null ? false : file_get_contents($path);
    $summary = $contents === false ? null : json_decode($contents, true);
    return is_array($summary) ? $summary : [];
}

function mask_capstone_split(array $summary): ?array
{
    $counts = $summary['generated_counts'] ?? [];
    $totals = ['train' => 0, 'test' => 0];
    foreach (['with_mask', 'without_mask', 'mask_worn_incorrect'] as $label) {
        foreach (array_keys($totals) as $split) {
            $count = $counts[$label][$split] ?? null;
            if (!is_int($count) || $count < 1) {
                return null;
            }
            $totals[$split] += $count;
        }
    }
    return $totals;
}

function mask_capstone_accuracy(array $summary): ?string
{
    $accuracy = $summary['best_model']['test_accuracy'] ?? null;
    if (($summary['best_model']['model'] ?? null) !== 'ResNet50' || !is_numeric($accuracy)
        || !is_finite((float) $accuracy) || $accuracy < 0 || $accuracy > 1) {
        return null;
    }
    return number_format((float) $accuracy * 100, 2) . '%';
}

function driving_yolo_results(): array
{
    $path = portfolio_result_path(DRIVING_YOLO_RESULTS);
    $stream = $path === null ? false : fopen($path, 'r');
    if ($stream === false) {
        return [];
    }

    $results = [];
    try {
        if (fgetcsv($stream, 0, ',', '"', '') !== ['metric', 'value']) {
            return [];
        }
        while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            if (count($row) === 2 && is_numeric($row[1]) && $row[1] >= 0 && $row[1] <= 1) {
                $results[$row[0]] = (float) $row[1];
            }
        }
    } finally {
        fclose($stream);
    }
    return $results;
}
