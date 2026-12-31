<?php

declare(strict_types=1);

const PORTFOLIO_LIVE_ORIGIN = 'https://francisburnet.com';

function portfolio_request_uses_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function portfolio_site_origin(): string
{
    $configured = getenv('SITE_BASE_URL');
    if ($configured !== false && $configured !== '') {
        return rtrim($configured, '/');
    }

    // Accept only this project's fixed local hostname, never a general Host override.
    $localHerd = PHP_OS_FAMILY === 'Windows'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    if ($localHerd && strcasecmp((string) ($_SERVER['HTTP_HOST'] ?? ''), 'francisburnet.test') === 0) {
        return (portfolio_request_uses_https() ? 'https' : 'http') . '://francisburnet.test';
    }

    return PORTFOLIO_LIVE_ORIGIN;
}

function portfolio_request_path(): string
{
    return explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0];
}

function portfolio_redirect_page_alias(string $siteBaseUrl, string $canonicalPath): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return;
    }
    $wwwHost = strcasecmp((string) ($_SERVER['HTTP_HOST'] ?? ''), 'www.francisburnet.com') === 0;
    if (!$wwwHost && portfolio_request_path() === $canonicalPath) {
        return;
    }

    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . $siteBaseUrl . $canonicalPath . ($query !== '' ? '?' . $query : ''), true, 301);
    exit;
}
