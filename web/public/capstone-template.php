<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/site-origin.php';

$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
header('Location: ' . portfolio_site_origin() . '/incremental-capstone.php' . ($query !== '' ? '?' . $query : ''), true, 301);
exit;
