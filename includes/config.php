<?php
/**
 * File Konfigurasi ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_clusterProo');

// Site Configuration
define('SITE_NAME', 'ClusterPro');
define('SITE_URL', 'http://localhost/clusterProo');
define('SITE_VERSION', '1.0.0');

// Session Configuration
ini_set('session.gc_maxlifetime', 1800); // 30 menit
ini_set('session.cookie_lifetime', 1800); // 30 menit
session_start();

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Security Configuration
define('CSRF_TOKEN_LENGTH', 32);
define('MAX_FILE_SIZE', 2097152); // 2MB
define('ALLOWED_FILE_TYPES', ['csv', 'xlsx', 'xls']);

// Create database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

    // Create database if not exists
    $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db(DB_NAME);
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Helper Functions
function sanitize_input($data) {
    global $conn;
    return htmlspecialchars(trim($conn->real_escape_string($data)));
}

function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: " . SITE_URL . "/" . $url);
    exit();
}

function flash_message($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function get_flash_message($type) {
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}

// Format currency
function format_currency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Format date
function format_date($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

// Check session timeout
function check_session_timeout() {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        session_unset();
        session_destroy();
        redirect('index.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}

// Auto-check session timeout
check_session_timeout();
?>