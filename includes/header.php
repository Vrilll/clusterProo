<?php
/**
 * Header Template - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'config.php';

// Check if user is logged in (except for login page)
$current_page = basename($_SERVER['PHP_SELF']);
if ($current_page !== 'index.php' && !is_logged_in()) {
    redirect('index.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>ClusterPro - Sistem Klasterisasi Produk</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo SITE_URL; ?>/assets/css/custom.css?v=<?php echo time(); ?>" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL; ?>/assets/img/favicon.ico">
    
    <!-- Meta Tags -->
    <meta name="description" content="ClusterPro - Sistem Klasterisasi Produk PT Adi Bakti">
    <meta name="keywords" content="clustering, k-medoids, produk, analisis data">
    <meta name="author" content="PT Adi Bakti">
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="<?php echo generate_csrf_token(); ?>">
</head>
<body>
    <?php if ($current_page !== 'index.php'): ?>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>/dashboard.php">
                <i class="fas fa-chart-pie me-2"></i>
                <strong>ClusterPro</strong>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>" 
                           href="<?php echo SITE_URL; ?>/dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'upload.php' ? 'active' : ''; ?>" 
                           href="<?php echo SITE_URL; ?>/upload.php">
                            <i class="fas fa-upload me-1"></i> Upload Data
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'process.php' ? 'active' : ''; ?>" 
                           href="<?php echo SITE_URL; ?>/process.php">
                            <i class="fas fa-cogs me-1"></i> Proses Clustering
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'result.php' ? 'active' : ''; ?>" 
                           href="<?php echo SITE_URL; ?>/result.php">
                            <i class="fas fa-chart-bar me-1"></i> Hasil Clustering
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                           data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i> 
                            <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin'; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#"><i class="fas fa-user-cog me-2"></i> Pengaturan</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-question-circle me-2"></i> Bantuan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/logout.php" 
                                   onclick="return confirm('Apakah Anda yakin ingin keluar?')">
                                   <i class="fas fa-sign-out-alt me-2"></i> Keluar</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php endif; ?>
    
    <!-- Flash Messages -->
    <div class="container mt-3">
        <div id="alertContainer">
            <?php
            $flash_types = ['success', 'warning', 'danger', 'info'];
            foreach ($flash_types as $type) {
                $message = get_flash_message($type);
                if ($message) {
                    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">';
                    echo $message;
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                    echo '</div>';
                }
            }
            ?>
        </div>
    </div>
    
    <!-- Main Content -->
    <main class="<?php echo $current_page === 'index.php' ? '' : 'container py-4'; ?>">
        <?php if ($current_page !== 'index.php'): ?>
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h1 class="h2 mb-0">
                            <?php echo isset($page_title) ? $page_title : 'ClusterPro'; ?>
                        </h1>
                        <div class="breadcrumb">
                            <nav aria-label="breadcrumb">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item">
                                        <a href="<?php echo SITE_URL; ?>/dashboard.php">Home</a>
                                    </li>
                                    <?php if (isset($breadcrumb)): ?>
                                        <?php foreach ($breadcrumb as $item): ?>
                                            <li class="breadcrumb-item <?php echo $item['active'] ? 'active' : ''; ?>">
                                                <?php if ($item['active']): ?>
                                                    <?php echo $item['text']; ?>
                                                <?php else: ?>
                                                    <a href="<?php echo $item['link']; ?>"><?php echo $item['text']; ?></a>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ol>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>