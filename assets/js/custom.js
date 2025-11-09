/**
 * ClusterPro Custom JavaScript
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

// Global variables
let clusterData = [];
let chartInstances = {};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize application
 */
function initializeApp() {
    // Initialize tooltips
    initializeTooltips();
    
    // Initialize file upload
    initializeFileUpload();
    
    // Initialize charts
    if (document.getElementById('salesChart')) {
        initializeSalesChart();
    }
    
    if (document.getElementById('clusterPieChart')) {
        initializeClusterPieChart();
    }
    
    if (document.getElementById('clusterScatterChart')) {
        initializeClusterScatterChart();
    }
    
    // Initialize form validation
    initializeFormValidation();
    
    // Initialize data tables
    initializeDataTables();
    
    // Initialize progress bar
    initializeProgressBar();
}

/**
 * Initialize Bootstrap tooltips
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Initialize file upload functionality
 */
function initializeFileUpload() {
    const fileUpload = document.getElementById('fileUpload');
    const fileInput = document.getElementById('csvFile');
    const dropZone = document.getElementById('dropZone');
    
    if (!fileUpload || !fileInput) return;
    
    // File input change event
    fileInput.addEventListener('change', function(e) {
        handleFileSelect(e.target.files[0]);
    });
    
    // Drag and drop events
    if (dropZone) {
        dropZone.addEventListener('dragover', function(e) {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        
        dropZone.addEventListener('dragleave', function(e) {
            e.preventDefault();
            dropZone.classList.remove('dragover');
        });
        
        dropZone.addEventListener('drop', function(e) {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelect(files[0]);
            }
        });
    }
}

/**
 * Handle file selection
 */
function handleFileSelect(file) {
    if (!file) return;
    
    // Validate file type
    const allowedTypes = ['text/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
    const fileExtension = file.name.split('.').pop().toLowerCase();
    
    if (!allowedTypes.includes(file.type) && !['csv', 'xlsx', 'xls'].includes(fileExtension)) {
        showAlert('danger', 'File tidak valid. Hanya file CSV, XLS, atau XLSX yang diperbolehkan.');
        return;
    }
    
    // Validate file size (2MB max)
    if (file.size > 2097152) {
        showAlert('danger', 'File terlalu besar. Maksimal ukuran file adalah 2MB.');
        return;
    }
    
    // Show file info
    const fileInfo = document.getElementById('fileInfo');
    if (fileInfo) {
        fileInfo.innerHTML = `
            <div class="alert alert-info">
                <strong>File yang dipilih:</strong> ${file.name}<br>
                <strong>Ukuran:</strong> ${formatFileSize(file.size)}<br>
                <strong>Tipe:</strong> ${file.type || fileExtension}
            </div>
        `;
    }
    
    // Read file for preview
    if (fileExtension === 'csv') {
        readCSVFile(file);
    } else {
        showAlert('info', 'File Excel dipilih. Klik "Upload" untuk memproses file.');
    }
}

/**
 * Read CSV file for preview
 */
function readCSVFile(file) {
    const reader = new FileReader();
    
    reader.onload = function(e) {
        const csv = e.target.result;
        const lines = csv.split('\n');
        const headers = lines[0].split(',').map(h => h.trim());
        
        let previewHtml = '<div class="table-responsive"><table class="table table-striped"><thead><tr>';
        headers.forEach(header => {
            previewHtml += `<th>${header}</th>`;
        });
        previewHtml += '</tr></thead><tbody>';
        
        // Show first 5 rows
        for (let i = 1; i < Math.min(6, lines.length); i++) {
            if (lines[i].trim()) {
                const values = lines[i].split(',').map(v => v.trim());
                previewHtml += '<tr>';
                values.forEach(value => {
                    previewHtml += `<td>${value}</td>`;
                });
                previewHtml += '</tr>';
            }
        }
        
        previewHtml += '</tbody></table></div>';
        
        if (lines.length > 6) {
            previewHtml += `<p class="text-muted">... dan ${lines.length - 6} baris lagi</p>`;
        }
        
        const previewDiv = document.getElementById('csvPreview');
        if (previewDiv) {
            previewDiv.innerHTML = previewHtml;
        }
    };
    
    reader.readAsText(file);
}

/**
 * Initialize sales chart
 */
function initializeSalesChart() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    // Get data from server or use sample data
    const salesData = getSalesData();
    
    chartInstances.salesChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: salesData.labels,
            datasets: [{
                label: 'Total Penjualan',
                data: salesData.values,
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
                    display: true,
                    text: 'Statistik Penjualan per Produk'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return formatCurrency(value);
                        }
                    }
                }
            }
        }
    });
}

/**
 * Initialize cluster pie chart
 */
function initializeClusterPieChart() {
    const ctx = document.getElementById('clusterPieChart').getContext('2d');
    
    const clusterData = getClusterData();
    
    chartInstances.clusterPieChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: clusterData.labels,
            datasets: [{
                data: clusterData.values,
                backgroundColor: [
                    '#E74C3C',
                    '#3498DB',
                    '#2ECC71',
                    '#F39C12',
                    '#9B59B6'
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
                },
                title: {
                    display: true,
                    text: 'Distribusi Cluster'
                }
            }
        }
    });
}

/**
 * Initialize cluster scatter chart
 */
function initializeClusterScatterChart() {
    const ctx = document.getElementById('clusterScatterChart').getContext('2d');
    
    const scatterData = getScatterData();
    
    chartInstances.clusterScatterChart = new Chart(ctx, {
        type: 'scatter',
        data: {
            datasets: scatterData.datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                title: {
                    display: true,
                    text: 'Scatter Plot Data per Cluster'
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
                    }
                }
            }
        }
    });
}

/**
 * Initialize form validation
 */
function initializeFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        });
    });
}

/**
 * Initialize data tables
 */
function initializeDataTables() {
    const tables = document.querySelectorAll('.datatable');
    
    tables.forEach(table => {
        new DataTable(table, {
            responsive: true,
            pageLength: 10,
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data per halaman",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                paginate: {
                    first: "Pertama",
                    last: "Terakhir",
                    next: "Selanjutnya",
                    previous: "Sebelumnya"
                }
            }
        });
    });
}

/**
 * Initialize progress bar for clustering process
 */
function initializeProgressBar() {
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    
    if (progressBar && progressText) {
        // Simulate progress (in real app, this would be updated from server)
        let progress = 0;
        const interval = setInterval(() => {
            progress += Math.random() * 10;
            if (progress > 100) progress = 100;
            
            progressBar.style.width = progress + '%';
            progressText.textContent = Math.round(progress) + '%';
            
            if (progress >= 100) {
                clearInterval(interval);
                setTimeout(() => {
                    window.location.href = 'result.php';
                }, 1000);
            }
        }, 500);
    }
}

/**
 * Show alert message
 */
function showAlert(type, message) {
    const alertContainer = document.getElementById('alertContainer');
    if (!alertContainer) return;
    
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    alertContainer.innerHTML = alertHtml;
    
    // Auto dismiss after 5 seconds
    setTimeout(() => {
        const alert = alertContainer.querySelector('.alert');
        if (alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }
    }, 5000);
}

/**
 * Format file size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
}

/**
 * Get sales data (sample data)
 */
function getSalesData() {
    return {
        labels: ['Fine Sand', 'Coarse Sand', 'Fine Split', 'Coarse Split'],
        values: [12500000, 8800000, 15600000, 9800000]
    };
}

/**
 * Get cluster data (sample data)
 */
function getClusterData() {
    return {
        labels: ['Cluster 0', 'Cluster 1', 'Cluster 2'],
        values: [8, 7, 5]
    };
}

/**
 * Get scatter data (sample data)
 */
function getScatterData() {
    return {
        datasets: [
            {
                label: 'Cluster 0',
                data: [
                    {x: 500, y: 50000},
                    {x: 600, y: 52000},
                    {x: 550, y: 51000},
                    {x: 650, y: 53000},
                    {x: 580, y: 51500}
                ],
                backgroundColor: '#E74C3C',
                borderColor: '#C0392B'
            },
            {
                label: 'Cluster 1',
                data: [
                    {x: 300, y: 55000},
                    {x: 350, y: 56000},
                    {x: 320, y: 54000},
                    {x: 400, y: 57000},
                    {x: 330, y: 54500}
                ],
                backgroundColor: '#3498DB',
                borderColor: '#2980B9'
            },
            {
                label: 'Cluster 2',
                data: [
                    {x: 400, y: 65000},
                    {x: 450, y: 66000},
                    {x: 380, y: 64000},
                    {x: 420, y: 67000},
                    {x: 460, y: 68000}
                ],
                backgroundColor: '#2ECC71',
                borderColor: '#27AE60'
            }
        ]
    };
}

/**
 * Export to PDF
 */
function exportToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    
    // Add title
    doc.setFontSize(20);
    doc.text('Hasil Clustering ClusterPro', 20, 20);
    
    // Add date
    doc.setFontSize(12);
    doc.text('Tanggal: ' + new Date().toLocaleDateString('id-ID'), 20, 30);
    
    // Add table (simplified)
    doc.setFontSize(10);
    doc.text('Cluster Data:', 20, 40);
    
    let yPosition = 50;
    const clusterData = getClusterData();
    
    clusterData.labels.forEach((label, index) => {
        doc.text(`${label}: ${clusterData.values[index]} data`, 20, yPosition);
        yPosition += 10;
    });
    
    // Save the PDF
    doc.save('clustering-result.pdf');
}

/**
 * Export to Excel
 */
function exportToExcel() {
    // This would typically use a library like SheetJS
    // For now, we'll create a simple CSV
    const clusterData = getClusterData();
    
    let csvContent = "Cluster,Jumlah Data\n";
    clusterData.labels.forEach((label, index) => {
        csvContent += `${label},${clusterData.values[index]}\n`;
    });
    
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'clustering-result.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

/**
 * Filter data by cluster
 */
function filterByCluster(clusterId) {
    const rows = document.querySelectorAll('#dataTable tbody tr');
    
    rows.forEach(row => {
        if (clusterId === 'all') {
            row.style.display = '';
        } else {
            const rowCluster = row.getAttribute('data-cluster');
            row.style.display = rowCluster === clusterId ? '' : 'none';
        }
    });
}

/**
 * Refresh data
 */
function refreshData() {
    location.reload();
}

/**
 * Logout function
 */
function logout() {
    if (confirm('Apakah Anda yakin ingin keluar?')) {
        window.location.href = 'logout.php';
    }
}

/**
 * Validate clustering form
 */
function validateClusteringForm() {
    const k = document.getElementById('jumlahCluster').value;
    
    if (!k || k < 2 || k > 10) {
        showAlert('danger', 'Jumlah cluster harus antara 2 dan 10');
        return false;
    }
    
    return true;
}

/**
 * Start clustering process
 */
function startClustering() {
    if (!validateClusteringForm()) {
        return;
    }
    
    const k = document.getElementById('jumlahCluster').value;
    
    // Show progress modal
    const progressModal = new bootstrap.Modal(document.getElementById('progressModal'));
    progressModal.show();
    
    // Start clustering (in real app, this would be an AJAX call)
    setTimeout(() => {
        // Redirect to result page
        window.location.href = 'result.php?k=' + k;
    }, 2000);
}

/**
 * Initialize tooltips and popovers
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

// Global functions for onclick handlers
window.exportToPDF = exportToPDF;
window.exportToExcel = exportToExcel;
window.filterByCluster = filterByCluster;
window.refreshData = refreshData;
window.logout = logout;
window.startClustering = startClustering;