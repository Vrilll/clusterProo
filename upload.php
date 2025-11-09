<?php
/**
 * Upload Data Page - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = 'Upload Data';
$breadcrumb = [
    ['text' => 'Dashboard', 'link' => 'dashboard.php', 'active' => false],
    ['text' => 'Upload Data', 'link' => '#', 'active' => true]
];

$uploaded_data = [];
$errors = [];
$success = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_file'])) {
    $csrf_token = $_POST['csrf_token'];
    
    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Token CSRF tidak valid. Silakan coba lagi.';
    } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload gagal. Silakan coba lagi.';
    } else {
        $file = $_FILES['csv_file'];
        $file_name = $file['name'];
        $file_size = $file['size'];
        $file_tmp = $file['tmp_name'];
        $file_type = $file['type'];
        
        // Validate file
        $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (!in_array($file_extension, ['csv', 'xlsx', 'xls'])) {
            $errors[] = 'File tidak valid. Hanya file CSV, XLS, atau XLSX yang diperbolehkan.';
        } elseif ($file_size > MAX_FILE_SIZE) {
            $errors[] = 'File terlalu besar. Maksimal ukuran file adalah 2MB.';
        } else {
            // Process file
            if ($file_extension === 'csv') {
                $uploaded_data = process_csv_file($file_tmp);
            } else {
                $errors[] = 'File Excel belum didukung. Silakan gunakan file CSV.';
            }
            
            if (empty($errors) && !empty($uploaded_data)) {
                $success = 'File berhasil diupload. Silakan review data sebelum menyimpan.';
            }
        }
    }
}

// Handle manual data submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_manual'])) {
    $csrf_token = $_POST['csrf_token'];
    
    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Token CSRF tidak valid. Silakan coba lagi.';
    } else {
        $tanggal = sanitize_input($_POST['tanggal']);
        $produk = sanitize_input($_POST['produk']);
        $quantity = intval($_POST['quantity']);
        $harga = floatval($_POST['harga']);
        
        // Validate input
        if (empty($tanggal) || empty($produk) || $quantity <= 0 || $harga <= 0) {
            $errors[] = 'Semua field harus diisi dengan benar.';
        } elseif (!in_array($produk, ['Fine Sand', 'Coarse Sand', 'Fine Split', 'Coarse Split'])) {
            $errors[] = 'Produk tidak valid.';
        } else {
            // Save to database
            $stmt = $conn->prepare("INSERT INTO data_penjualan (tanggal, produk, quantity, harga) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssid", $tanggal, $produk, $quantity, $harga);
            
            if ($stmt->execute()) {
                flash_message('success', 'Data berhasil disimpan!');
                redirect('upload.php');
            } else {
                $errors[] = 'Gagal menyimpan data. Silakan coba lagi.';
            }
        }
    }
}

// Handle save uploaded data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_uploaded'])) {
    $csrf_token = $_POST['csrf_token'];
    $data_to_save = json_decode($_POST['data_to_save'], true);
    
    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Token CSRF tidak valid. Silakan coba lagi.';
    } elseif (empty($data_to_save)) {
        $errors[] = 'Tidak ada data untuk disimpan.';
    } else {
        $success_count = 0;
        $error_count = 0;
        
        foreach ($data_to_save as $row) {
            $tanggal = sanitize_input($row['tanggal']);
            $produk = sanitize_input($row['produk']);
            $quantity = intval($row['quantity']);
            $harga = floatval($row['harga']);
            
            if (!empty($tanggal) && !empty($produk) && $quantity > 0 && $harga > 0) {
                $stmt = $conn->prepare("INSERT INTO data_penjualan (tanggal, produk, quantity, harga) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssid", $tanggal, $produk, $quantity, $harga);
                
                if ($stmt->execute()) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            } else {
                $error_count++;
            }
        }
        
        if ($success_count > 0) {
            flash_message('success', "$success_count data berhasil disimpan!" . ($error_count > 0 ? " $error_count data gagal." : ""));
            redirect('upload.php');
        } else {
            $errors[] = 'Gagal menyimpan data. Silakan periksa format data Anda.';
        }
    }
}

/**
 * Process CSV file
 */
function process_csv_file($file_path) {
    $data = [];
    $handle = fopen($file_path, 'r');
    
    if ($handle === FALSE) {
        return [];
    }
    
    // Skip header row
    $header = fgetcsv($handle, 1000, ',');
    
    if ($header === FALSE) {
        fclose($handle);
        return [];
    }
    
    // Validate header
    $expected_header = ['tanggal', 'produk', 'quantity', 'harga'];
    $header_lower = array_map('strtolower', $header);
    
    if (!empty(array_diff($expected_header, $header_lower))) {
        fclose($handle);
        return [];
    }
    
    // Read data rows
    $row_count = 0;
    while (($row = fgetcsv($handle, 1000, ',')) !== FALSE) {
        if ($row_count >= 100) { // Limit to 100 rows
            break;
        }
        
        if (count($row) >= 4) {
            $data[] = [
                'tanggal' => trim($row[0]),
                'produk' => trim($row[1]),
                'quantity' => trim($row[2]),
                'harga' => trim($row[3])
            ];
        }
        $row_count++;
    }
    
    fclose($handle);
    return $data;
}

include 'includes/header.php';
?>

<!-- Upload Options -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-upload me-2"></i>Upload Data Penjualan
                </h5>
            </div>
            <div class="card-body">
                <!-- Tab Navigation -->
                <ul class="nav nav-tabs" id="uploadTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="file-tab" data-bs-toggle="tab" data-bs-target="#file" type="button" role="tab">
                            <i class="fas fa-file-upload me-2"></i>Upload File
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="manual-tab" data-bs-toggle="tab" data-bs-target="#manual" type="button" role="tab">
                            <i class="fas fa-keyboard me-2"></i>Input Manual
                        </button>
                    </li>
                </ul>
                
                <!-- Tab Content -->
                <div class="tab-content mt-3" id="uploadTabContent">
                    <!-- File Upload Tab -->
                    <div class="tab-pane fade show active" id="file" role="tabpanel">
                        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group mb-3">
                                        <label for="csv_file" class="form-label">Pilih File CSV/Excel</label>
                                        <input type="file" class="form-control" id="csv_file" name="csv_file" 
                                               accept=".csv,.xlsx,.xls" required>
                                        <div class="form-text">
                                            Format file: CSV, XLS, XLSX (Maks. 2MB)
                                        </div>
                                        <div class="invalid-feedback">
                                            File harus dipilih.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group mb-3">
                                        <label class="form-label">&nbsp;</label><br>
                                        <button type="submit" name="upload_file" class="btn btn-primary">
                                            <i class="fas fa-upload me-2"></i>Upload File
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">
                                            <i class="fas fa-redo me-2"></i>Reset
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        
                        <!-- File Format Guide -->
                        <div class="alert alert-info">
                            <h6><i class="fas fa-info-circle me-2"></i>Format File CSV:</h6>
                            <p class="mb-2">File CSV harus memiliki format sebagai berikut:</p>
                            <code>tanggal,produk,quantity,harga</code>
                            <br><br>
                            <strong>Contoh:</strong>
                            <pre class="mb-0">tanggal,produk,quantity,harga
2024-01-15,Fine Sand,500,50000
2024-01-15,Coarse Sand,300,55000
2024-01-16,Fine Split,400,65000
2024-01-16,Coarse Split,250,70000</pre>
                        </div>
                        
                        <!-- Download Sample -->
                        <div class="text-center">
                            <a href="sample.csv" class="btn btn-outline-success">
                                <i class="fas fa-download me-2"></i>Download Sample CSV
                            </a>
                        </div>
                    </div>
                    
                    <!-- Manual Input Tab -->
                    <div class="tab-pane fade" id="manual" role="tabpanel">
                        <form method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="tanggal" class="form-label">Tanggal</label>
                                        <input type="date" class="form-control" id="tanggal" name="tanggal" required>
                                        <div class="invalid-feedback">
                                            Tanggal harus diisi.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="produk" class="form-label">Produk</label>
                                        <select class="form-select" id="produk" name="produk" required>
                                            <option value="">Pilih Produk</option>
                                            <option value="Fine Sand">Fine Sand</option>
                                            <option value="Coarse Sand">Coarse Sand</option>
                                            <option value="Fine Split">Fine Split</option>
                                            <option value="Coarse Split">Coarse Split</option>
                                        </select>
                                        <div class="invalid-feedback">
                                            Produk harus dipilih.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="quantity" class="form-label">Quantity</label>
                                        <input type="number" class="form-control" id="quantity" name="quantity" 
                                               min="1" required>
                                        <div class="invalid-feedback">
                                            Quantity harus diisi dan lebih dari 0.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="harga" class="form-label">Harga</label>
                                        <input type="number" class="form-control" id="harga" name="harga" 
                                               min="1" step="0.01" required>
                                        <div class="invalid-feedback">
                                            Harga harus diisi dan lebih dari 0.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" name="save_manual" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Simpan Data
                                </button>
                                <button type="reset" class="btn btn-outline-secondary">
                                    <i class="fas fa-redo me-2"></i>Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Data Preview -->
<?php if (!empty($uploaded_data)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-eye me-2"></i>Preview Data
                </h5>
                <span class="badge bg-info"><?php echo count($uploaded_data); ?> data</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Produk</th>
                                <th>Quantity</th>
                                <th>Harga</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($uploaded_data as $index => $row): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($row['tanggal']); ?></td>
                                    <td><?php echo htmlspecialchars($row['produk']); ?></td>
                                    <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                                    <td><?php echo htmlspecialchars($row['harga']); ?></td>
                                    <td>
                                        <?php 
                                        $total = floatval($row['quantity']) * floatval($row['harga']);
                                        echo format_currency($total);
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $is_valid = !empty($row['tanggal']) && 
                                                   !empty($row['produk']) && 
                                                   is_numeric($row['quantity']) && 
                                                   is_numeric($row['harga']) &&
                                                   in_array($row['produk'], ['Fine Sand', 'Coarse Sand', 'Fine Split', 'Coarse Split']);
                                        ?>
                                        <span class="badge bg-<?php echo $is_valid ? 'success' : 'danger'; ?>">
                                            <?php echo $is_valid ? 'Valid' : 'Invalid'; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <form method="POST" id="saveForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="data_to_save" value="<?php echo htmlspecialchars(json_encode($uploaded_data)); ?>">
                    
                    <div class="text-center">
                        <button type="submit" name="save_uploaded" class="btn btn-success btn-lg">
                            <i class="fas fa-save me-2"></i>Simpan Semua Data
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-lg" onclick="resetUpload()">
                            <i class="fas fa-times me-2"></i>Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Recent Uploads -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Data Terbaru
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Produk</th>
                                <th>Quantity</th>
                                <th>Harga</th>
                                <th>Total</th>
                                <th>Tanggal Input</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $conn->prepare("SELECT * FROM data_penjualan ORDER BY created_at DESC LIMIT 50");
                            $stmt->execute();
                            $recent_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                            
                            if (empty($recent_data)):
                            ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2"></i>
                                        <p>Belum ada data</p>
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
                                        <td><?php echo format_date($data['created_at'], 'd/m/Y H:i'); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-danger" onclick="deleteData(<?php echo $data['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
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
</div>

<?php
$inline_script = "
// Reset form
function resetForm() {
    document.getElementById('csv_file').value = '';
    document.querySelector('.needs-validation').classList.remove('was-validated');
}

// Reset upload
function resetUpload() {
    window.location.href = 'upload.php';
}

// Delete data
function deleteData(id) {
    if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
        // Create form for deletion
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type=\"hidden\" name=\"delete_id\" value=\"' + id + '\"><input type=\"hidden\" name=\"csrf_token\" value=\"" . generate_csrf_token() . "\">';
        document.body.appendChild(form);
        form.submit();
    }
}

// Form validation
(function() {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
})();
";

include 'includes/footer.php'; ?>