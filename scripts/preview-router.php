<?php

declare(strict_types=1);

require_once __DIR__ . '/../web/includes/site-origin.php';

$public = realpath(__DIR__ . '/../web/public');
if ($public === false) {
    http_response_code(500);
    exit;
}
$path = rawurldecode(portfolio_request_path());
$parts = [];
if (str_starts_with($path, '/') && !preg_match('/[\x00-\x1f\\\\:]/', $path)) {
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            array_pop($parts);
        } else {
            $parts[] = $part;
        }
    }
    if (!array_filter($parts, static fn(string $part): bool => str_starts_with($part, '.') || str_ends_with($part, '.') || str_ends_with($part, ' '))) {
        $candidate = $public . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $parts);
        $withinPublic = static function (string $file) use ($public): bool {
            $resolved = realpath($file);
            return $resolved !== false && is_file($resolved)
                && str_starts_with($resolved, $public . DIRECTORY_SEPARATOR);
        };

        if ($withinPublic($candidate)
            || (is_dir($candidate) && ($withinPublic($candidate . '/index.php') || $withinPublic($candidate . '/index.html')))) {
            return false;
        }

        // Keep PHP path-info aliases available for the site's canonical redirect tests.
        while (count($parts) > 1) {
            array_pop($parts);
            if (str_ends_with(end($parts), '.php') && $withinPublic($public . '/' . implode('/', $parts))) {
                return false;
            }
        }
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, follow');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') {
    readfile(__DIR__ . '/../web/error_docs/not_found.html');
}
