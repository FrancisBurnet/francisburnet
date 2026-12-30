<?php

declare(strict_types=1);

$legalItems = $legalItems ?? [];
$pageScripts = $pageScripts ?? '';
$mainJsPath = __DIR__ . (is_file(__DIR__ . '/../public/assets/js/main.js')
    ? '/../public/assets/js/main.js' : '/../httpdocs/assets/js/main.js');
$mainJsVersion = is_file($mainJsPath) ? (string) filemtime($mainJsPath) : '1';
?>
<footer class="footer-shell mt-5">
    <div class="container py-4">
        <div class="row g-4">
            <div class="col-md-6">
                <h2 class="footer-title">Contact</h2>
                <ul class="policy-list mb-1">
                    <li><a href="/contact.php">Contact Francis Burnet</a></li>
                    <li><a href="<?php echo htmlspecialchars($contactLinkedInUrl, ENT_QUOTES, 'UTF-8'); ?>">Francis Burnet on LinkedIn</a></li>
                </ul>
                <p class="mb-0">Mailing Address: <?php echo htmlspecialchars($contactMailingAddress, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="col-md-6">
                <h2 class="footer-title">Policy Links</h2>
                <ul class="policy-list mb-0">
                    <?php foreach ($legalItems as $item): ?>
                        <li>
                            <a href="<?php echo htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</footer>
<script src="/bootstrap-5-3-3.php?asset=js" defer></script>
<script src="assets/js/main.js?v=<?php echo rawurlencode($mainJsVersion); ?>" defer></script>
<?php echo $pageScripts; ?>
</body>
</html>
