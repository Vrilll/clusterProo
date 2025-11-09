<?php
/**
 * Dashboard Page - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Dashboard';
$breadcrumb = [
    ['text' => 'Dashboard', 'link' => '#', 'active' => true]
];

// Get dashboard statistics
$total_products = 0;
$total_sales = 0;
$total_quantity = 0;
$total_data = 0;

// Get total products
$stmt = $conn->prepare("SELECT COUNT(DISTINCT produk) as total FROM data_penjualan");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_products = $row['total'];

// Get total sales amount
$stmt = $conn->prepare("SELECT SUM(total) as total FROM data_penjualan");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_sales = $row['total'] ?? 0;

// Get total quantity
$stmt = $conn->prepare("SELECT SUM(quantity) as total FROM data_penjualan");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_quantity = $row['total'] ?? 0;

// Get total data records
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM data_penjualan");
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$total_data = $row['total'];

// Get sales by product
$stmt = $conn->prepare("SELECT produk, SUM(quantity) as total_qty, SUM(total) as total_sales FROM data_penjualan GROUP BY produk ORDER BY total_sales DESC");
$stmt->execute();
$sales_by_product = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get latest clustering result
$stmt = $conn->prepare("SELECT * FROM hasil_clustering ORDER BY tanggal_proses DESC LIMIT 1");
$stmt->execute();
$latest_clustering = $stmt->get_result()->fetch_assoc();

// Get recent data
$stmt = $conn->prepare("SELECT * FROM data_penjualan ORDER BY created_at DESC LIMIT 10");
$stmt->execute();
$recent_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get clustering history
$stmt = $conn->prepare("SELECT * FROM hasil_clustering ORDER BY tanggal_proses DESC LIMIT 5");
$stmt->execute();
$clustering_history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-2">Total Produk</h6>
                        <h3 class="mb-0"><?php echo $total_products; ?></h3>
                    </div>
                    <div class="text-primary">
                        <i class="fas fa-box fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-2">Total Penjualan</h6>
                        <h3 class="mb-0"><?php echo format_currency($total_sales); ?></h3>
                    </div>
                    <div class="text-success">
                        <i class="fas fa-dollar-sign fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-2">Total Quantity</h6>
                        <h3 class="mb-0"><?php echo number_format($total_quantity, 0, ',', '.'); ?></h3>
                    </div>
                    <div class="text-info">
                        <i class="fas fa-cubes fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-grow-1">
                        <h6 class="text-muted mb-2">Total Data</h6>
                        <h3 class="mb-0"><?php echo $total_data; ?></h3>
                    </div>
                    <div class="text-warning">
                        <i class="fas fa-database fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4">
    <div class="col-md-8 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>Statistik Penjualan per Produk
                </h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>Informasi Clustering
                </h5>
            </div>
            <div class="card-body">
                <?php if ($latest_clustering): ?>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Cluster:</label>
                        <span class="badge bg-primary"><?php echo $latest_clustering['jumlah_cluster']; ?></span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nilai DBI:</label>
                        <span class="badge bg-<?php echo $latest_clustering['nilai_dbi'] < 0.5 ? 'success' : ($latest_clustering['nilai_dbi'] < 1.0 ? 'warning' : 'danger'); ?>">
                            <?php echo number_format($latest_clustering['nilai_dbi'], 4); ?> 
                            (<?php echo interpret_dbi($latest_clustering['nilai_dbi']); ?>)
                        </span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Proses:</label>
                        <div><?php echo format_date($latest_clustering['tanggal_proses'], 'd/m/Y H:i'); ?></div>
                    </div>
                    <div class="text-center">
                        <a href="result.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-eye me-1"></i>Lihat Hasil
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted">
                        <i class="fas fa-chart-pie fa-3x mb-3"></i>
                        <p>Belum ada data clustering</p>
                        <a href="process.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-play me-1"></i>Mulai Clustering
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Data and History -->
<div class="row">
    <div class="col-md-8 mb-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>Data Terbaru
                </h5>
                <a href="upload.php" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-plus me-1"></i>Tambah Data
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Produk</th>
                                <th>Quantity</th>
                                <th>Harga</th>
                                <th>Total</th>
                                <th>Cluster</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recent_data)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p>Belum ada data</p>
                                        <a href="upload.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-upload me-1"></i>Upload Data
                                        </a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_data as $data): ?>
                                    <tr>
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
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-3">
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
                    <div class="timeline">
                        <?php foreach ($clustering_history as $history): ?>
                            <div class="timeline-item mb-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">
                                            <?php echo $history['jumlah_cluster']; ?> Cluster
                                        </h6>
                                        <small class="text-muted">
                                            DBI: <?php echo number_format($history['nilai_dbi'], 4); ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted">
                                            <?php echo format_date($history['tanggal_proses'], 'd/m H:i'); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-bolt me-2"></i>Aksi Cepat
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <a href="upload.php" class="btn btn-outline-primary w-100">
                            <i class="fas fa-upload me-2"></i>Upload Data
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="process.php" class="btn btn-outline-success w-100">
                            <i class="fas fa-cogs me-2"></i>Proses Clustering
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <a href="result.php" class="btn btn-outline-info w-100">
                            <i class="fas fa-chart-bar me-2"></i>Lihat Hasil
                        </a>
                    </div>
                    <div class="col-md-3 mb-2">
                        <button class="btn btn-outline-warning w-100" onclick="exportData()">
                            <i class="fas fa-download me-2"></i>Export Data
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
// Prepare data for charts
$sales_labels = [];
$sales_values = [];
foreach ($sales_by_product as $product) {
    $sales_labels[] = $product['produk'];
    $sales_values[] = $product['total_sales'];
}

$inline_script = "
// Initialize sales chart
const salesCtx = document.getElementById('salesChart').getContext('2d');
new Chart(salesCtx, {
    type: 'bar',
    data: {
        labels: " . json_encode($sales_labels) . ",
        datasets: [{
            label: 'Total Penjualan',
            data: " . json_encode($sales_values) . ",
            backgroundColor: [
                '#E74C3C',
                '#3498DB',
                '#2ECC71',
                '#F39C12'
            ],
            borderColor: [
                '#C0392B',
                '#2980B9',
                '#27AE60',
                '#E67E22'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            title: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                    }
                }
            }
        }
    }
});

// Export data function
function exportData() {
    if (confirm('Apakah Anda ingin mengekspor semua data?')) {
        window.location.href = 'export.php?type=all';
    }
}
";

include 'includes/footer.php'; ?>