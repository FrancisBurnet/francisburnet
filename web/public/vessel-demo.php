<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Live Demos';
$currentSubPage = 'Vessel Classifier';
$compactHeader = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$demoAssetUrl = 'assets/demos/automating-port-operations-detector.html';
$projectPageUrl = 'automating-port-operations.php';
$demoFrameTitle = 'Vessel classifier controls';
$demoIntro = 'MobileNetV2 vessel classification from built-in reference images, your own image or video, or a camera.';
require __DIR__ . '/../includes/live-demo-panel.php';
require_once __DIR__ . '/../includes/footer.php';
