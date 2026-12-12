<?php
/**
 * Shared Footer Layout
 */
require_once dirname(__DIR__) . '/config/config.php';
?>
            </div> <!-- End main-content -->
            
            <footer class="footer mt-auto py-3 bg-light border-top text-center text-secondary bg-secondary border-color" style="transition: background-color 0.3s, border-color 0.3s;">
                <div class="container-fluid">
                    <span class="small">&copy; <?php echo date('Y'); ?> CORNER. All rights reserved.</span>
                </div>
            </footer>
        </div> <!-- End content -->
    </div> <!-- End wrapper -->

    <!-- JQuery (Required for DataTables) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Core Application JS -->
    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>

    <?php if (isset($extraJs)): ?>
        <?php foreach ($extraJs as $jsFile): ?>
            <script src="<?php echo BASE_URL; ?>/assets/js/<?php echo $jsFile; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
