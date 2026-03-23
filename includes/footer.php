<?php
/**
 * Shared HTML footer — closes <main>, renders footer, includes JS
 */
declare(strict_types=1);

$_reqPath  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$_depth    = substr_count(trim($_reqPath, '/'), '/');
$basePath  = $_depth > 0 ? str_repeat('../', $_depth) : './';

?>
</main><!-- /main-content -->

<!-- ============ FOOTER ============ -->
<footer class="footer">
    <div class="footer-inner">
        <span class="footer-logo">🔥 <?= __('app_name') ?></span>
        <span class="footer-copy">© <?= date('Y') ?> <?= __('all_rights') ?></span>
    </div>
</footer>

<!-- Toast notification -->
<div class="toast" id="toast" role="alert" aria-live="polite"></div>

<!-- Confetti canvas -->
<canvas id="confettiCanvas" class="confetti-canvas" aria-hidden="true"></canvas>

<!-- Scripts -->
<script src="<?= $basePath ?>assets/js/app.js" defer></script>
<script src="<?= $basePath ?>assets/js/heatmap.js" defer></script>
</body>
</html>
