<?php
/**
 * File Fungsi ClusterPro
 * Berisi implementasi algoritma K-Medoids dan Davies-Bouldin Index
 */

require_once 'config.php';

/**
 * Menghitung jarak Euclidean antara dua titik
 * @param array $point1 Titik pertama
 * @param array $point2 Titik kedua
 * @return float Jarak Euclidean
 */
function euclidean_distance($point1, $point2) {
    $distance = 0;
    for ($i = 0; $i < count($point1); $i++) {
        $distance += pow($point1[$i] - $point2[$i], 2);
    }
    return sqrt($distance);
}

/**
 * Normalisasi data menggunakan Min-Max Scaling
 * @param array $data Data yang akan dinormalisasi
 * @return array Data yang sudah dinormalisasi
 */
function normalize_data($data) {
    if (empty($data)) return $data;
    
    $num_features = count($data[0]);
    $normalized = [];
    
    // Cari min dan max untuk setiap fitur
    $mins = array_fill(0, $num_features, PHP_FLOAT_MAX);
    $maxs = array_fill(0, $num_features, PHP_FLOAT_MIN);
    
    foreach ($data as $point) {
        for ($i = 0; $i < $num_features; $i++) {
            if ($point[$i] < $mins[$i]) $mins[$i] = $point[$i];
            if ($point[$i] > $maxs[$i]) $maxs[$i] = $point[$i];
        }
    }
    
    // Normalisasi setiap titik
    foreach ($data as $point) {
        $normalized_point = [];
        for ($i = 0; $i < $num_features; $i++) {
            if ($maxs[$i] - $mins[$i] == 0) {
                $normalized_point[] = 0;
            } else {
                $normalized_point[] = ($point[$i] - $mins[$i]) / ($maxs[$i] - $mins[$i]);
            }
        }
        $normalized[] = $normalized_point;
    }
    
    return $normalized;
}

/**
 * Implementasi algoritma K-Medoids
 * @param array $data Data untuk clustering
 * @param int $k Jumlah cluster
 * @param int $max_iter Maksimum iterasi
 * @return array Hasil clustering
 */
function kmedoids($data, $k, $max_iter = 100) {
    if (empty($data) || $k <= 0 || $k > count($data)) {
        return false;
    }
    
    // Normalisasi data
    $normalized_data = normalize_data($data);
    
    // Inisialisasi medoid secara random
    $medoid_indices = array_rand($normalized_data, $k);
    $medoids = [];
    foreach ($medoid_indices as $index) {
        $medoids[] = $normalized_data[$index];
    }
    
    $clusters = [];
    $iteration = 0;
    
    while ($iteration < $max_iter) {
        // Assign setiap data ke medoid terdekat
        $new_clusters = array_fill(0, $k, []);
        
        foreach ($normalized_data as $index => $point) {
            $min_distance = PHP_FLOAT_MAX;
            $closest_cluster = 0;
            
            foreach ($medoids as $cluster_index => $medoid) {
                $distance = euclidean_distance($point, $medoid);
                if ($distance < $min_distance) {
                    $min_distance = $distance;
                    $closest_cluster = $cluster_index;
                }
            }
            
            $new_clusters[$closest_cluster][] = $index;
        }
        
        // Update medoid untuk setiap cluster
        $new_medoids = [];
        foreach ($new_clusters as $cluster_index => $cluster_points) {
            if (empty($cluster_points)) {
                $new_medoids[] = $medoids[$cluster_index];
                continue;
            }
            
            $best_medoid = null;
            $min_total_distance = PHP_FLOAT_MAX;
            
            // Cari medoid baru yang meminimalkan jarak total
            foreach ($cluster_points as $candidate_index) {
                $candidate_point = $normalized_data[$candidate_index];
                $total_distance = 0;
                
                foreach ($cluster_points as $point_index) {
                    $total_distance += euclidean_distance($candidate_point, $normalized_data[$point_index]);
                }
                
                if ($total_distance < $min_total_distance) {
                    $min_total_distance = $total_distance;
                    $best_medoid = $candidate_point;
                }
            }
            
            $new_medoids[] = $best_medoid;
        }
        
        // Cek konvergensi
        $converged = true;
        for ($i = 0; $i < $k; $i++) {
            if (euclidean_distance($medoids[$i], $new_medoids[$i]) > 0.0001) {
                $converged = false;
                break;
            }
        }
        
        $medoids = $new_medoids;
        $clusters = $new_clusters;
        
        if ($converged) {
            break;
        }
        
        $iteration++;
    }
    
    return [
        'clusters' => $clusters,
        'medoids' => $medoids,
        'iterations' => $iteration + 1,
        'normalized_data' => $normalized_data
    ];
}

/**
 * Menghitung Davies-Bouldin Index
 * @param array $data Data asli
 * @param array $clusters Hasil clustering
 * @param array $medoids Medoid dari setiap cluster
 * @return float Nilai DBI
 */
function calculate_dbi($data, $clusters, $medoids) {
    $k = count($clusters);
    if ($k <= 1) return 0;
    
    // Hitung rata-rata jarak intra-cluster (Si)
    $si = [];
    foreach ($clusters as $cluster_index => $cluster_points) {
        if (empty($cluster_points)) {
            $si[] = 0;
            continue;
        }
        
        $total_distance = 0;
        $count = 0;
        
        foreach ($cluster_points as $point_index) {
            $total_distance += euclidean_distance($data[$point_index], $medoids[$cluster_index]);
            $count++;
        }
        
        $si[] = $count > 0 ? $total_distance / $count : 0;
    }
    
    // Hitung jarak antar medoid (Mij)
    $dbi_sum = 0;
    for ($i = 0; $i < $k; $i++) {
        $max_rij = 0;
        for ($j = 0; $j < $k; $j++) {
            if ($i != $j) {
                $distance = euclidean_distance($medoids[$i], $medoids[$j]);
                if ($distance > 0) {
                    $rij = ($si[$i] + $si[$j]) / $distance;
                    if ($rij > $max_rij) {
                        $max_rij = $rij;
                    }
                }
            }
        }
        $dbi_sum += $max_rij;
    }
    
    return $dbi_sum / $k;
}

/**
 * Mendapatkan interpretasi nilai DBI
 * @param float $dbi Nilai DBI
 * @return string Interpretasi
 */
function interpret_dbi($dbi) {
    if ($dbi < 0.5) {
        return 'Bagus';
    } elseif ($dbi < 1.0) {
        return 'Cukup';
    } else {
        return 'Kurang';
    }
}

/**
 * Mendapatkan warna untuk cluster
 * @param int $cluster_id ID cluster
 * @return string Warna hex
 */
function get_cluster_color($cluster_id) {
    $colors = [
        '#E74C3C',  // Cluster 0 - Red
        '#3498DB',  // Cluster 1 - Blue
        '#2ECC71',  // Cluster 2 - Green
        '#F39C12',  // Cluster 3 - Orange
        '#9B59B6',  // Cluster 4 - Purple
        '#1ABC9C',  // Cluster 5 - Turquoise
        '#E67E22',  // Cluster 6 - Dark Orange
        '#16A085',  // Cluster 7 - Dark Turquoise
        '#D35400',  // Cluster 8 - Pumpkin
        '#8E44AD',  // Cluster 9 - Wisteria
        '#C0392B',  // Cluster 10 - Dark Red
        '#2980B9',  // Cluster 11 - Belize Blue
        '#27AE60',  // Cluster 12 - Nephritis
        '#F1C40F',  // Cluster 13 - Sun Flower
        '#7F8C8D',  // Cluster 14 - Asbestos
        '#34495E'   // Cluster 15 - Wet Asphalt
    ];
    return $colors[$cluster_id % count($colors)];
}

/**
 * Menyimpan hasil clustering ke database
 * @param int $k Jumlah cluster
 * @param float $dbi Nilai DBI
 * @param array $clusters Hasil clustering
 * @return int ID hasil clustering
 */
function save_clustering_result($k, $dbi, $clusters) {
    global $conn;
    
    $keterangan = "Clustering dengan $k cluster, DBI: " . number_format($dbi, 4) . 
                  " (" . interpret_dbi($dbi) . ")";
    
    $stmt = $conn->prepare("INSERT INTO hasil_clustering (jumlah_cluster, nilai_dbi, keterangan) VALUES (?, ?, ?)");
    $stmt->bind_param("ids", $k, $dbi, $keterangan);
    $stmt->execute();
    
    $result_id = $conn->insert_id;
    
    // Update cluster_id pada data_penjualan
    $stmt = $conn->prepare("UPDATE data_penjualan SET cluster_id = NULL");
    $stmt->execute();
    
    foreach ($clusters as $cluster_index => $cluster_points) {
        foreach ($cluster_points as $point_index) {
            // Get actual data ID from database (assuming sequential order)
            $stmt = $conn->prepare("SELECT id FROM data_penjualan ORDER BY id LIMIT 1 OFFSET ?");
            $stmt->bind_param("i", $point_index);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            if ($row) {
                $update_stmt = $conn->prepare("UPDATE data_penjualan SET cluster_id = ? WHERE id = ?");
                $update_stmt->bind_param("ii", $cluster_index, $row['id']);
                $update_stmt->execute();
            }
        }
    }
    
    return $result_id;
}

/**
 * Mendapatkan statistik cluster
 * @param int $cluster_id ID cluster
 * @return array Statistik cluster
 */
function get_cluster_statistics($cluster_id = null) {
    global $conn;
    
    $sql = "SELECT 
                cluster_id,
                COUNT(*) as jumlah_data,
                AVG(quantity) as rata_quantity,
                AVG(harga) as rata_harga,
                MIN(quantity) as min_quantity,
                MAX(quantity) as max_quantity,
                MIN(harga) as min_harga,
                MAX(harga) as max_harga,
                SUM(quantity * harga) as total_penjualan
            FROM data_penjualan";
    
    if ($cluster_id !== null) {
        $sql .= " WHERE cluster_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $cluster_id);
    } else {
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $statistics = [];
    while ($row = $result->fetch_assoc()) {
        $statistics[] = $row;
    }
    
    return $statistics;
}

/**
 * Export data ke CSV
 * @param string $filename Nama file
 * @param array $data Data yang akan diexport
 * @param array $headers Header kolom
 */
function export_to_csv($filename, $data, $headers) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}
?>