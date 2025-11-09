<?php
/**
 * Process Clustering Page - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Proses Clustering';
$breadcrumb = [
    ['text' => 'Dashboard', 'link' => 'dashboard.php', 'active' => false],
    ['text' => 'Proses Clustering', 'link' => '#', 'active' => true]
];

$errors = [];
$success = '';
$clustering_result = null;

// Handle clustering request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start_clustering'])) {
    $csrf_token = $_POST['csrf_token'];
    $k = intval($_POST['jumlah_cluster']);
    
    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Token CSRF tidak valid. Silakan coba lagi.';
    } elseif ($k < 2 || $k > 10) {
        $errors[] = 'Jumlah cluster harus antara 2 dan 10.';
    } else {
        // Get data from database
        $stmt = $conn->prepare("SELECT quantity, harga FROM data_penjualan ORDER BY id");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows < $k) {
            $errors[] = 'Jumlah data tidak mencukupi untuk clustering dengan ' . $k . ' cluster.';
        } else {
            // Prepare data for clustering
            $data = [];
            while ($row = $result->fetch_assoc()) {
                $data[] = [$row['quantity'], $row['harga']];
            }
            
            // Perform clustering
            $clustering_result = kmedoids($data, $k);
            
            if ($clustering_result === false) {
                $errors[] = 'Gagal melakukan clustering. Silakan periksa data Anda.';
            } else {
                // Calculate DBI
                $dbi = calculate_dbi($clustering_result['normalized_data'], 
                                   $clustering_result['clusters'], 
                                   $clustering_result['medoids']);
                
                // Save result to database
                $result_id = save_clustering_result($k, $dbi, $clustering_result['clusters']);
                
                $success = "Clustering berhasil diselesaikan dengan $k cluster! " .
                          "DBI: " . number_format($dbi, 4) . " (" . interpret_dbi($dbi) . "). " .
                          "Iterasi: " . $clustering_result['iterations'];
                
                // Redirect to result page
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'result.php?id=$result_id';
                    }, 2000);
                </script>";
            }
        }
    }
}

// Get data statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total_data FROM data_penjualan");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_data = $row['total_data'];

// Get clustering history
$stmt = $conn->prepare("SELECT * FROM hasil_clustering ORDER BY tanggal_proses DESC LIMIT 5");
$stmt->execute();
$clustering_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>

<!-- Clustering Configuration -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>Konfigurasi Clustering
                </h5>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Error:</h6>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        <div class="mt-2">
                            <small>Anda akan dialihkan ke halaman hasil...</small>
                        </div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="jumlah_cluster" class="form-label">
                                    <i class="fas fa-layer-group me-2"></i>Jumlah Cluster (k)
                                </label>
                                <input type="number" class="form-control" id="jumlah_cluster" 
                                       name="jumlah_cluster" min="2" max="10" value="3" required>
                                <div class="form-text">
                                    Jumlah cluster yang diinginkan (2-10)
                                </div>
                                <div class="invalid-feedback">
                                    Jumlah cluster harus antara 2 dan 10.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label class="form-label">
                                    <i class="fas fa-database me-2"></i>Total Data
                                </label>
                                <input type="text" class="form-control" value="<?php echo $total_data; ?> data" readonly>
                                <div class="form-text">
                                    Jumlah data yang akan diproses
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" name="start_clustering" class="btn btn-primary btn-lg" 
                                onclick="return confirm('Apakah Anda yakin ingin memulai proses clustering?')">
                            <i class="fas fa-play me-2"></i>Mulai Clustering
                        </button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-redo me-2"></i>Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>Informasi Algoritma
                </h5>
            </div>
            <div class="card-body">
                <h6>Algoritma: K-Medoids</h6>
                <p class="text-muted">
                    K-Medoids adalah algoritma clustering yang menggunakan medoid (objek yang paling representatif) sebagai pusat cluster.
                </p>
                
                <h6 class="mt-3">Keunggulan:</h6>
                <ul class="text-muted">
                    <li>Robust terhadap outlier</li>
                    <li>Hasil yang lebih stabil</li>
                    <li>Mudah diinterpretasikan</li>
                </ul>
                
                <h6 class="mt-3">Parameter:</h6>
                <ul class="text-muted">
                    <li>Jarak: Euclidean</li>
                    <li>Normalisasi: Min-Max Scaling</li>
                    <li>Maksimum iterasi: 100</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Algorithm Explanation -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-book me-2"></i>Cara Kerja Algoritma K-Medoids
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6><i class="fas fa-list-ol me-2"></i>Langkah-langkah:</h6>
                        <ol>
                            <li><strong>Normalisasi Data:</strong> Mengubah skala data ke rentang 0-1 menggunakan Min-Max Scaling</li>
                            <li><strong>Inisialisasi Medoid:</strong> Memilih k medoid awal secara random dari data</li>
                            <li><strong>Assignment:</strong> Mengelompokkan setiap data ke medoid terdekat berdasarkan jarak Euclidean</li>
                            <li><strong>Update Medoid:</strong> Mencari medoid baru yang meminimalkan jarak total dalam cluster</li>
                            <li><strong>Konvergensi:</strong> Mengulang langkah 3-4 hingga medoid tidak berubah atau mencapai maksimum iterasi</li>
                        </ol>
                    </div>
                    <div class="col-md-6">
                        <h6><i class="fas fa-chart-line me-2"></i>Metrik Evaluasi:</h6>
                        <p><strong>Davies-Bouldin Index (DBI):</strong></p>
                        <ul>
                            <li>Mengukur rasio antara jarak intra-cluster dan jarak antar-cluster</li>
                            <li>Nilai < 0.5: <span class="badge bg-success">Bagus</span></li>
                            <li>Nilai 0.5-1.0: <span class="badge bg-warning">Cukup</span></li>
                            <li>Nilai > 1.0: <span class="badge bg-danger">Kurang</span></li>
                            <li>Semakin kecil nilai DBI, semakin baik hasil clustering</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Data Preview -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-table me-2"></i>Preview Data
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Produk</th>
                                <th>Quantity</th>
                                <th>Harga</th>
                                <th>Total</th>
                                <th>Cluster</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT * FROM data_penjualan ORDER BY id LIMIT 10");
                            $stmt->execute();
                            $preview_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                            
                            if (empty($preview_data)):
                            ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p>Belum ada data. <a href="upload.php">Upload data terlebih dahulu</a>.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($preview_data as $data): ?>
                                    <tr>
                                        <td><?php echo $data['id']; ?></td>
                                        <td><?php echo format_date($data['tanggal']); ?></td>
                                        <td><?php echo htmlspecialchars($data['produk']); ?></td>
                                        <td><?php echo number_format($data['quantity'], 0, ',', '.'); ?></td>
                                        <td><?php echo format_currency($data['harga']); ?></td>
                                        <td><?php echo format_currency($data['total']); ?></td>
                                        <td>
                                            <?php if ($data['cluster_id'] !== null): ?>
                                                <span class="badge cluster-<?php echo $data['cluster_id']; ?>">
                                                    Cluster <?php echo $data['cluster_id']; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Belum di-cluster</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($total_data > 10): ?>
                    <div class="text-center">
                        <small class="text-muted">Menampilkan 10 dari <?php echo $total_data; ?> data</small>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Clustering History -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Riwayat Clustering
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($clustering_history)): ?>
                    <div class="text-center text-muted">
                        <i class="fas fa-history fa-2x mb-2"></i>
                        <p>Belum ada riwayat clustering</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Jumlah Cluster</th>
                                    <th>Nilai DBI</th>
                                    <th>Keterangan</th>
                                    <th>Tanggal Proses</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clustering_history as $history): ?>
                                    <tr>
                                        <td><?php echo $history['id']; ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $history['jumlah_cluster']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $history['nilai_dbi'] < 0.5 ? 'success' : ($history['nilai_dbi'] < 1.0 ? 'warning' : 'danger'); ?>">
                                                <?php echo number_format($history['nilai_dbi'], 4); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($history['keterangan']); ?></td>
                                        <td><?php echo format_date($history['tanggal_proses'], 'd/m/Y H:i'); ?></td>
                                        <td>
                                            <a href="result.php?id=<?php echo $history['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> Lihat
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Progress Modal -->
<div class="modal fade" id="progressModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-cogs me-2"></i>Proses Clustering
                </h5>
            </div>
            <div class="modal-body text-center">
                <div class="spinner mb-3"></div>
                <h6>Sedang memproses clustering...</h6>
                <p class="text-muted">Mohon tunggu, proses ini memerlukan beberapa saat.</p>
                <div class="progress">
                    <div class="progress-bar" id="progressBar" role="progressbar" style="width: 0%"></div>
                </div>
                <small id="progressText">0%</small>
            </div>
        </div>
    </div>
</div>

<?php
$inline_script = "
// Form validation
(function() {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            } else {
                // Show progress modal
                const modal = new bootstrap.Modal(document.getElementById('progressModal'));
                modal.show();
                
                // Simulate progress
                let progress = 0;
                const progressBar = document.getElementById('progressBar');
                const progressText = document.getElementById('progressText');
                
                const interval = setInterval(() => {
                    progress += Math.random() * 15;
                    if (progress > 90) progress = 90;
                    
                    progressBar.style.width = progress + '%';
                    progressText.textContent = Math.round(progress) + '%';
                    
                    if (progress >= 90) {
                        clearInterval(interval);
                    }
                }, 500);
            }
            
            form.classList.add('was-validated');
        }, false);
    });
})();
";

include 'includes/footer.php'; ?>