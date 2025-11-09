<?php
/**
 * Logout Page - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'includes/config.php';

// Destroy session
session_unset();
session_destroy();

// Redirect to login page with logout message
flash_message('info', 'Anda telah berhasil keluar dari sistem.');
redirect('index.php');
?>