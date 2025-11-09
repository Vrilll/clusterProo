<?php
/**
 * Export Page - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    redirect('index.php');
}

$type = isset($_GET['type']) ? $_GET['type'] : '';
$result_id = isset($_GET['id']) ? intval($_GET['id']) : null;

if ($type === 'pdf' && $result_id) {
    export_to_pdf($result_id);
} elseif ($type === 'excel' && $result_id) {
    export_to_excel($result_id);
} elseif ($type === 'all') {
    export_all_data();
} else {
    redirect('result.php');
}

/**
 * Export to PDF
 */
function export_to_pdf($result_id) {
    global $conn;
    
    // Get clustering result
    $stmt = $conn->prepare("SELECT * FROM hasil_clustering WHERE id = ?");
    $stmt->bind_param("i", $result_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $clustering_result = $result->fetch_assoc();
    
    if (!$clustering_result) {
        die('Data tidak ditemukan');
    }
    
    // Get clustered data
    $stmt = $conn->prepare("SELECT * FROM data_penjualan WHERE cluster_id IS NOT NULL ORDER BY cluster_id, id");
    $stmt->execute();
    $clustered_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Create PDF content (simplified)
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="clustering-result-' . $result_id . '.pdf"');
    
    // For demo purposes, we'll create a simple text-based PDF
    // In production, use TCPDF or FPDF library
    echo "ClusterPro - Hasil Clustering\n";
    echo "================================\n\n";
    echo "Tanggal: " . date('d/m/Y H:i') . "\n";
    echo "Jumlah Cluster: " . $clustering_result['jumlah_cluster'] . "\n";
    echo "Nilai DBI: " . number_format($clustering_result['nilai_dbi'], 4) . "\n";
    echo "Keterangan: " . $clustering_result['keterangan'] . "\n\n";
    
    echo "Data Clustering:\n";
    echo "----------------\n";
    echo "No\tTanggal\tProduk\t\tQuantity\tHarga\t\tTotal\t\tCluster\n";
    echo "----------------------------------------------------------------------------------------\n";
    
    foreach ($clustered_data as $index => $data) {
        echo ($index + 1) . "\t";
        echo date('d/m/Y', strtotime($data['tanggal'])) . "\t";
        echo substr($data['produk'], 0, 12) . "\t\t";
        echo $data['quantity'] . "\t\t";
        echo number_format($data['harga'], 0, ',', '.') . "\t\t";
        echo number_format($data['total'], 0, ',', '.') . "\t\t";
        echo "Cluster " . $data['cluster_id'] . "\n";
    }
    
    exit();
}

/**
 * Export to Excel
 */
function export_to_excel($result_id) {
    global $conn;
    
    // Get clustering result
    $stmt = $conn->prepare("SELECT * FROM hasil_clustering WHERE id = ?");
    $stmt->bind_param("i", $result_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $clustering_result = $result->fetch_assoc();
    
    if (!$clustering_result) {
        die('Data tidak ditemukan');
    }
    
    // Get clustered data
    $stmt = $conn->prepare("SELECT * FROM data_penjualan WHERE cluster_id IS NOT NULL ORDER BY cluster_id, id");
    $stmt->execute();
    $clustered_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Create CSV content
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="clustering-result-' . $result_id . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['ClusterPro - Hasil Clustering']);
    fputcsv($output, ['Tanggal: ' . date('d/m/Y H:i')]);
    fputcsv($output, ['Jumlah Cluster: ' . $clustering_result['jumlah_cluster']]);
    fputcsv($output, ['Nilai DBI: ' . number_format($clustering_result['nilai_dbi'], 4)]);
    fputcsv($output, ['Keterangan: ' . $clustering_result['keterangan']]);
    fputcsv($output, []);
    
    // Data headers
    fputcsv($output, ['No', 'Tanggal', 'Produk', 'Quantity', 'Harga', 'Total', 'Cluster']);
    
    // Data rows
    foreach ($clustered_data as $index => $data) {
        fputcsv($output, [
            $index + 1,
            date('d/m/Y', strtotime($data['tanggal'])),
            $data['produk'],
            $data['quantity'],
            $data['harga'],
            $data['total'],
            'Cluster ' . $data['cluster_id']
        ]);
    }
    
    fclose($output);
    exit();
}

/**
 * Export all data
 */
function export_all_data() {
    global $conn;
    
    // Get all data
    $stmt = $conn->prepare("SELECT * FROM data_penjualan ORDER BY id");
    $stmt->execute();
    $all_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Create CSV content
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="all-data-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['ClusterPro - All Data']);
    fputcsv($output, ['Export Date: ' . date('d/m/Y H:i')]);
    fputcsv($output, []);
    
    // Data headers
    fputcsv($output, ['No', 'Tanggal', 'Produk', 'Quantity', 'Harga', 'Total', 'Cluster']);
    
    // Data rows
    foreach ($all_data as $index => $data) {
        fputcsv($output, [
            $index + 1,
            date('d/m/Y', strtotime($data['tanggal'])),
            $data['produk'],
            $data['quantity'],
            $data['harga'],
            $data['total'],
            $data['cluster_id'] !== null ? 'Cluster ' . $data['cluster_id'] : 'Belum di-cluster'
        ]);
    }
    
    fclose($output);
    exit();
}
?>