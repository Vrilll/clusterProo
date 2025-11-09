<?php
/**
 * Result Page - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Hasil Clustering';
$breadcrumb = [
    ['text' => 'Dashboard', 'link' => 'dashboard.php', 'active' => false],
    ['text' => 'Hasil Clustering', 'link' => '#', 'active' => true]
];

// Get clustering result
$result_id = isset($_GET['id']) ? intval($_GET['id']) : null;
$clustering_result = null;

if ($result_id) {
    $stmt = $conn->prepare("SELECT * FROM hasil_clustering WHERE id = ?");
    $stmt->bind_param("i", $result_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $clustering_result = $result->fetch_assoc();
}

// If no specific result, get the latest
if (!$clustering_result) {
    $stmt = $conn->prepare("SELECT * FROM hasil_clustering ORDER BY tanggal_proses DESC LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();
    $clustering_result = $result->fetch_assoc();
}

// Get clustered data
$clustered_data = [];
$cluster_statistics = [];

if ($clustering_result) {
    // Get all data with cluster information
    $stmt = $conn->prepare("SELECT * FROM data_penjualan WHERE cluster_id IS NOT NULL ORDER BY cluster_id, id");
    $stmt->execute();
    $clustered_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Get cluster statistics
    $cluster_statistics = get_cluster_statistics();
}

// Get all products for filter
$stmt = $conn->prepare("SELECT DISTINCT produk FROM data_penjualan ORDER BY produk");
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>

<!-- Result Header -->
<?php if ($clustering_result): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-primary">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>Hasil Clustering
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted">Jumlah Cluster</h6>
                            <h3 class="text-primary"><?php echo $clustering_result['jumlah_cluster']; ?></h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted">Nilai DBI</h6>
                            <h3 class="text-<?php echo $clustering_result['nilai_dbi'] < 0.5 ? 'success' : ($clustering_result['nilai_dbi'] < 1.0 ? 'warning' : 'danger'); ?>">
                                <?php echo number_format($clustering_result['nilai_dbi'], 4); ?>
                            </h3>
                            <span class="badge bg-<?php echo $clustering_result['nilai_dbi'] < 0.5 ? 'success' : ($clustering_result['nilai_dbi'] < 1.0 ? 'warning' : 'danger'); ?>">
                                <?php echo interpret_dbi($clustering_result['nilai_dbi']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted">Tanggal Proses</h6>
                            <h6><?php echo format_date($clustering_result['tanggal_proses'], 'd/m/Y H:i'); ?></h6>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-center">
                            <h6 class="text-muted">Aksi</h6>
                            <div class="btn-group" role="group">
                                <button class="btn btn-outline-primary btn-sm" onclick="exportToPDF()">
                                    <i class="fas fa-file-pdf"></i> PDF
                                </button>
                                <button class="btn btn-outline-success btn-sm" onclick="exportToExcel()">
                                    <i class="fas fa-file-excel"></i> Excel
                                </button>
                                <a href="process.php" class="btn btn-outline-warning btn-sm">
                                    <i class="fas fa-redo"></i> Ulang
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center">
                <i class="fas fa-chart-pie fa-3x text-muted mb-3"></i>
                <h5>Belum Ada Hasil Clustering</h5>
                <p class="text-muted">Silakan lakukan proses clustering terlebih dahulu.</p>
                <a href="process.php" class="btn btn-primary">
                    <i class="fas fa-play me-2"></i>Mulai Clustering
                </a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($clustered_data)): ?>
<!-- Charts Row -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>Distribusi Cluster
                </h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="clusterPieChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-scatter me-2"></i>Scatter Plot
                </h5>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="clusterScatterChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cluster Statistics -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-table me-2"></i>Statistik per Cluster
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Cluster</th>
                                <th>Jumlah Data</th>
                                <th>Rata-rata Quantity</th>
                                <th>Rata-rata Harga</th>
                                <th>Min Quantity</th>
                                <th>Max Quantity</th>
                                <th>Min Harga</th>
                                <th>Max Harga</th>
                                <th>Total Penjualan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cluster_statistics as $stat): ?>
                                <tr>
                                    <td>
                                        <span class="badge cluster-<?php echo $stat['cluster_id']; ?>">
                                            Cluster <?php echo $stat['cluster_id']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $stat['jumlah_data']; ?></td>
                                    <td><?php echo number_format($stat['rata_quantity'], 0, ',', '.'); ?></td>
                                    <td><?php echo format_currency($stat['rata_harga']); ?></td>
                                    <td><?php echo number_format($stat['min_quantity'], 0, ',', '.'); ?></td>
                                    <td><?php echo number_format($stat['max_quantity'], 0, ',', '.'); ?></td>
                                    <td><?php echo format_currency($stat['min_harga']); ?></td>
                                    <td><?php echo format_currency($stat['max_harga']); ?></td>
                                    <td><?php echo format_currency($stat['total_penjualan']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter and Data Table -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-list me-2"></i>Data Clustering
                </h5>
                <div class="d-flex gap-2">
                    <select class="form-select form-select-sm" id="clusterFilter" onchange="filterByCluster(this.value)">
                        <option value="all">Semua Cluster</option>
                        <?php for ($i = 0; $i < $clustering_result['jumlah_cluster']; $i++): ?>
                            <option value="<?php echo $i; ?>">Cluster <?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                    <select class="form-select form-select-sm" id="productFilter" onchange="filterByProduct(this.value)">
                        <option value="all">Semua Produk</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['produk']; ?>"><?php echo $product['produk']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable" id="dataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Produk</th>
                                <th>Quantity</th>
                                <th>Harga</th>
                                <th>Total</th>
                                <th>Cluster</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clustered_data as $index => $data): ?>
                                <tr data-cluster="<?php echo $data['cluster_id']; ?>" data-product="<?php echo $data['produk']; ?>">
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo format_date($data['tanggal']); ?></td>
                                    <td><?php echo htmlspecialchars($data['produk']); ?></td>
                                    <td><?php echo number_format($data['quantity'], 0, ',', '.'); ?></td>
                                    <td><?php echo format_currency($data['harga']); ?></td>
                                    <td><?php echo format_currency($data['total']); ?></td>
                                    <td>
                                        <span class="badge cluster-<?php echo $data['cluster_id']; ?>">
                                            Cluster <?php echo $data['cluster_id']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-info" onclick="viewDetail(<?php echo $data['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cluster Characteristics -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-microscope me-2"></i>Karakteristik Cluster
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php for ($i = 0; $i < $clustering_result['jumlah_cluster']; $i++): ?>
                        <?php
                        $cluster_data = array_filter($clustered_data, function($item) use ($i) {
                            return $item['cluster_id'] == $i;
                        });
                        
                        $product_counts = [];
                        foreach ($cluster_data as $item) {
                            if (!isset($product_counts[$item['produk']])) {
                                $product_counts[$item['produk']] = 0;
                            }
                            $product_counts[$item['produk']]++;
                        }
                        
                        $dominant_product = !empty($product_counts) ? array_keys($product_counts, max($product_counts))[0] : 'N/A';
                        ?>
                        <div class="col-md-4 mb-3">
                            <div class="card border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0">Cluster <?php echo $i; ?></h6>
                                </div>
                                <div class="card-body">
                                    <p><strong>Jumlah Data:</strong> <?php echo count($cluster_data); ?></p>
                                    <p><strong>Produk Dominan:</strong> <?php echo $dominant_product; ?></p>
                                    <p><strong>Distribusi Produk:</strong></p>
                                    <ul>
                                        <?php foreach ($product_counts as $product => $count): ?>
                                            <li><?php echo $product; ?>: <?php echo $count; ?> data</li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Data</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php
if (!empty($clustered_data)) {
    // Prepare data for charts
    $cluster_counts = [];
    for ($i = 0; $i < $clustering_result['jumlah_cluster']; $i++) {
        $cluster_counts[$i] = 0;
    }
    
    foreach ($clustered_data as $data) {
        $cluster_counts[$data['cluster_id']]++;
    }
    
    $cluster_labels = [];
    $cluster_values = [];
    for ($i = 0; $i < $clustering_result['jumlah_cluster']; $i++) {
        $cluster_labels[] = "Cluster " . $i;
        $cluster_values[] = $cluster_counts[$i];
    }
    
    // Prepare scatter data
    $scatter_datasets = [];
    for ($i = 0; $i < $clustering_result['jumlah_cluster']; $i++) {
        $cluster_data = array_filter($clustered_data, function($item) use ($i) {
            return $item['cluster_id'] == $i;
        });
        
        $scatter_data = [];
        foreach ($cluster_data as $item) {
            $scatter_data[] = ['x' => $item['quantity'], 'y' => $item['harga']];
        }
        
        $scatter_datasets[] = [
            'label' => "Cluster " . $i,
            'data' => $scatter_data,
            'backgroundColor' => get_cluster_color($i),
            'borderColor' => get_cluster_color($i)
        ];
    }
    
    $inline_script = "
    // Initialize pie chart
    const pieCtx = document.getElementById('clusterPieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: " . json_encode($cluster_labels) . ",
            datasets: [{
                data: " . json_encode($cluster_values) . ",
                backgroundColor: [
                    '#E74C3C',
                    '#3498DB',
                    '#2ECC71',
                    '#F39C12',
                    '#9B59B6',
                    '#1ABC9C',
                    '#E67E22',
                    '#16A085',
                    '#D35400',
                    '#8E44AD',
                    '#C0392B',
                    '#2980B9',
                    '#27AE60',
                    '#F1C40F',
                    '#7F8C8D',
                    '#34495E'
                ],
                borderColor: '#fff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Initialize scatter chart
    const scatterCtx = document.getElementById('clusterScatterChart').getContext('2d');
    new Chart(scatterCtx, {
        type: 'scatter',
        data: {
            datasets: " . json_encode($scatter_datasets) . "
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Quantity'
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: 'Harga'
                    },
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                        }
                    }
                }
            }
        }
    });
    
    // Filter functions
    function filterByCluster(clusterId) {
        const rows = document.querySelectorAll('#dataTable tbody tr');
        
        rows.forEach(row => {
            const rowCluster = row.getAttribute('data-cluster');
            const rowProduct = row.getAttribute('data-product');
            const productFilter = document.getElementById('productFilter').value;
            
            let showRow = true;
            
            if (clusterId !== 'all' && rowCluster !== clusterId) {
                showRow = false;
            }
            
            if (productFilter !== 'all' && rowProduct !== productFilter) {
                showRow = false;
            }
            
            row.style.display = showRow ? '' : 'none';
        });
    }
    
    function filterByProduct(product) {
        const rows = document.querySelectorAll('#dataTable tbody tr');
        
        rows.forEach(row => {
            const rowCluster = row.getAttribute('data-cluster');
            const rowProduct = row.getAttribute('data-product');
            const clusterFilter = document.getElementById('clusterFilter').value;
            
            let showRow = true;
            
            if (product !== 'all' && rowProduct !== product) {
                showRow = false;
            }
            
            if (clusterFilter !== 'all' && rowCluster !== clusterFilter) {
                showRow = false;
            }
            
            row.style.display = showRow ? '' : 'none';
        });
    }
    
    // View detail
    function viewDetail(id) {
        // In real implementation, this would fetch data from server
        const modal = new bootstrap.Modal(document.getElementById('detailModal'));
        document.getElementById('detailContent').innerHTML = `
            <div class='text-center'>
                <i class='fas fa-spinner fa-spin'></i>
                <p>Memuat detail data...</p>
            </div>
        `;
        modal.show();
        
        // Simulate loading
        setTimeout(() => {
            document.getElementById('detailContent').innerHTML = `
                <p><strong>ID:</strong> \${id}</p>
                <p><strong>Detail lengkap akan ditampilkan di sini.</strong></p>
            `;
        }, 500);
    }
    
    // Export functions
    function exportToPDF() {
        if (confirm('Apakah Anda ingin mengekspor hasil clustering ke PDF?')) {
            window.open('export.php?type=pdf&id=" . $clustering_result['id'] . "', '_blank');
        }
    }
    
    function exportToExcel() {
        if (confirm('Apakah Anda ingin mengekspor hasil clustering ke Excel?')) {
            window.open('export.php?type=excel&id=" . $clustering_result['id'] . "', '_blank');
        }
    }
    ";
} else {
    $inline_script = "";
}

include 'includes/footer.php'; ?>