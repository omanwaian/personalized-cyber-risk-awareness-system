<?php
/**
 * PCRAS - Shared HTML Footer
 * -----------------------------------------------------------------------------
 * Closes the page layout and loads Bootstrap JS, Chart.js and the application
 * script. Pages that render charts can set $pageScripts (raw <script> HTML)
 * before including this file.
 */
?>
</main>

<footer class="pcras-footer mt-auto py-4">
    <div class="container text-center">
        <p class="mb-1 fw-semibold"><?= e(APP_NAME) ?></p>
        <p class="mb-0 small text-muted"><?= e(APP_FULL_NAME) ?> &middot; v<?= e(APP_VERSION) ?></p>
        <p class="mb-0 small text-muted">&copy; <?= date('Y') ?> &mdash; Final Year Project. For academic use.</p>
    </div>
</footer>

<!-- Bootstrap bundle (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<!-- Application script -->
<script src="<?= e(BASE_URL) ?>/assets/js/main.js"></script>
<?= $pageScripts ?? '' ?>
</body>
</html>
