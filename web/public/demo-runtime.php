<?php

declare(strict_types=1);

$asset = $_GET['asset'] ?? '';
$contentType = match ($asset) {
    'ort-1-31-1-bundle', 'tfjs-4-22-0', 'teachable-machine-0-8-5' => 'application/javascript',
    'tfjs-wasm-4-22-0' => 'application/javascript',
    'pdfjs-4-4-168', 'pdfjs-4-4-168-worker' => 'application/javascript',
    'ort-1-31-1-wasm' => 'application/wasm',
    'tfjs-wasm-4-22-0-basic', 'tfjs-wasm-4-22-0-simd', 'tfjs-wasm-4-22-0-threaded-simd' => 'application/wasm',
    default => null,
};
if ($contentType === null) {
    http_response_code(404);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$path = __DIR__ . '/assets/js/' . $asset . '.gz';
if (!is_readable($path)) {
    http_response_code(503);
    exit;
}

$encodings = [];
foreach (explode(',', strtolower($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '')) as $entry) {
    [$name, $quality] = array_pad(explode(';', trim($entry), 2), 2, 'q=1');
    $encodings[rtrim($name)] = preg_match('/^\s*q\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)\s*$/', $quality, $match)
        ? (float) $match[1] : 0.0;
}
$gzip = ($encodings['gzip'] ?? $encodings['*'] ?? 0.0) > 0;
header('Vary: Accept-Encoding');
if (!$gzip && ($encodings['identity'] ?? $encodings['*'] ?? 1.0) <= 0) {
    http_response_code(406);
    exit;
}

// Stream precompressed files without invoking PHP compression on every model load.
ini_set('zlib.output_compression', '0');
header('Content-Type: ' . $contentType);
header('Cache-Control: public, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
if ($gzip) {
    header('Content-Encoding: gzip');
    header('Content-Length: ' . filesize($path));
}
if ($method === 'HEAD') {
    exit;
}
if ($gzip) {
    readfile($path);
} else {
    readgzfile($path);
}
