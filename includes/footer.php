<?php
/**
 * Shared Page Footer
 * EWU Smart Parking Management System
 */
?>
        </main>

        <footer class="app-footer">
            <div>
                <strong><?= e(APP_FULL_NAME) ?></strong>
                <span class="text-muted"> · CSE302 Database Systems Final Project</span>
            </div>
            <div class="text-muted small">v<?= e(APP_VERSION) ?> · <?= e(APP_UNIVERSITY) ?></div>
        </footer>
    </div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($extraScripts)) {
    echo $extraScripts;
} ?>
</body>
</html>
