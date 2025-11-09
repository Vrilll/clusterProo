<?php
/**
 * Footer Template - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

$current_page = basename($_SERVER['PHP_SELF']);
?>
    </main>
    
    <?php if ($current_page !== 'index.php'): ?>
    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="text-white">ClusterPro</h5>
                    <p class="text-white">Sistem Klasterisasi Produk PT Adi Bakti</p>
                    <p class="small text-white">
                        <i class="fas fa-code me-1"></i> Versi <?php echo SITE_VERSION; ?> |
                        <i class="fas fa-calendar me-1"></i> <?php echo date('Y'); ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <h5 class="text-white">Kontak</h5>
                    <p class="small text-white">
                        <i class="fas fa-building me-2"></i> PT Adi Bakti<br>
                        <i class="fas fa-envelope me-2"></i> info@adibakti.co.id<br>
                        <i class="fas fa-phone me-2"></i> +62 21 1234 5678
                    </p>
                </div>
            </div>
            <hr class="bg-secondary">
            <div class="row">
                <div class="col-12 text-center">
                    <p class="small text-white mb-0">
                        &copy; <?php echo date('Y'); ?> PT Adi Bakti. All rights reserved.
                    </p>
                </div>
            </div>
        </div>
    </footer>
    <?php endif; ?>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- jsPDF for PDF export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/custom.js"></script>
    
    <!-- Page-specific scripts -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?php echo SITE_URL; ?>/assets/js/<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline scripts -->
    <?php if (isset($inline_script)): ?>
        <script>
            <?php echo $inline_script; ?>
        </script>
    <?php endif; ?>
    
    <!-- Analytics (if needed) -->
    <!-- <script>
        // Add analytics code here
    </script> -->
</body>
</html>