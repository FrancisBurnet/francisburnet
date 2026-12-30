<?php

declare(strict_types=1);

$bundle = match ($_GET['asset'] ?? '') {
    'css' => ['assets/css/bootstrap-5-3-3.css', 'text/css'],
    'js' => ['assets/js/bootstrap-5-3-3.js', 'application/javascript'],
    default => null,
};
if ($bundle === null) {
    http_response_code(404);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

[$filename, $contentType] = $bundle;
$path = __DIR__ . '/' . $filename;
if (!is_readable($path)) {
    http_response_code(503);
    exit;
}

header('Content-Type: ' . $contentType . '; charset=UTF-8');
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
header('Vary: Accept-Encoding');
if ($method === 'HEAD') {
    exit;
}

// Plesk serves the source files uncompressed; negotiate compression for the page bundles.
if (function_exists('ob_gzhandler') && !filter_var(ini_get('zlib.output_compression'), FILTER_VALIDATE_BOOLEAN)) {
    ob_start('ob_gzhandler');
}
readfile($path);
