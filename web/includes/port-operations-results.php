<?php

declare(strict_types=1);

require_once __DIR__ . '/artifact-helpers.php';

const PORT_OPERATIONS_ROOT = 'Projects/Deep Learning Specialization/Automating Port Operations';
const PORT_OPERATIONS_COMPARISON = PORT_OPERATIONS_ROOT . '/outputs/manifests/model_comparison_summary.json';
const PORT_OPERATIONS_DEMO_METADATA = 'assets/models/automating-port-operations-transfer/metadata.json';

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
