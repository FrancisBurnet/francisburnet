<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Live Demos';
$currentSubPage = 'Face Mask';
$compactHeader = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$demoAssetUrl = 'assets/demos/session-10-maskdetector.html';
$projectPageUrl = 'capstone-session-10.php';
$demoFrameTitle = 'Face mask classifier controls';
$demoIntro = 'ResNet50 classifies three mask states. The first run downloads about 47 MB of model files; the separate Teachable Machine benchmark uses about 2 MB.';
$lightweightDemoUrl = $demoAssetUrl . '?engine=tm';
require __DIR__ . '/../includes/live-demo-panel.php';
require_once __DIR__ . '/../includes/footer.php';
