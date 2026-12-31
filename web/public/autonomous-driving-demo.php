<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Live Demos';
$currentSubPage = 'Autonomous Driving Demo';
$compactHeader = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$demoAssetUrl = 'assets/demos/autonomous-driving-classifier.html';
$projectPageUrl = 'autonomous-driving-capstone.php';
$demoFrameTitle = 'Vehicle classifier controls';
$demoIntro = 'Road-scene vehicle classification from built-in samples, images, video, or a camera. It reports vehicle classes, not YOLO bounding boxes.';
require __DIR__ . '/../includes/live-demo-panel.php';
require_once __DIR__ . '/../includes/footer.php';
