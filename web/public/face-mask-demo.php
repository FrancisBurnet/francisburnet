<?php
require_once __DIR__ . '/../includes/config.php';

$currentPage = 'Live Demos';
$currentSubPage = 'Face Mask';
$compactHeader = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';

$useCapstoneModel = ($_GET['engine'] ?? '') === 'capstone';
$maskAssetPath = 'assets/demos/session-10-maskdetector.html';
$demoAssetUrl = $maskAssetPath . ($useCapstoneModel ? '?engine=capstone' : '?engine=tm');
$projectPageUrl = 'capstone-session-10.php';
$demoFrameTitle = $useCapstoneModel ? 'ResNet50 face mask classifier controls' : 'Teachable Machine face mask classifier controls';
$demoIntro = 'Both models classify three mask states. Teachable Machine is the lightweight benchmark; ResNet50 is the trained capstone export.';
$demoModelChoices = [
    ['label' => 'Teachable Machine (2 MB)', 'href' => 'face-mask-demo.php', 'current' => !$useCapstoneModel],
    ['label' => 'ResNet50 (47 MB)', 'href' => 'face-mask-demo.php?engine=capstone', 'current' => $useCapstoneModel],
];
require __DIR__ . '/../includes/live-demo-panel.php';
require_once __DIR__ . '/../includes/footer.php';
