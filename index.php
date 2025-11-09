<?php
/**
 * Login Page - ClusterPro
 * Sistem Klasterisasi Produk PT Adi Bakti
 */

require_once 'includes/config.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    redirect('dashboard.php');
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    $csrf_token = $_POST['csrf_token'];
    
    // Validate CSRF token
    if (!verify_csrf_token($csrf_token)) {
        flash_message('danger', 'Token CSRF tidak valid. Silakan coba lagi.');
    } elseif (empty($username) || empty($password)) {
        flash_message('danger', 'Username dan password harus diisi.');
    } else {
        // Check user credentials
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['last_activity'] = time();
                
                flash_message('success', 'Selamat datang, ' . $user['username'] . '!');
                redirect('dashboard.php');
            } else {
                flash_message('danger', 'Password salah.');
            }
        } else {
            flash_message('danger', 'Username tidak ditemukan.');
        }
    }
}

// Check for session timeout
if (isset($_GET['timeout']) && $_GET['timeout'] == 1) {
    flash_message('warning', 'Sesi Anda telah berakhir. Silakan login kembali.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ClusterPro</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo SITE_URL; ?>/assets/css/custom.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-card fade-in">
            <!-- Login Header -->
            <div class="login-header">
                <div class="login-logo">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <h2 class="mb-0">ClusterPro</h2>
                <p class="mb-0 mt-2">Sistem Klasterisasi Produk</p>
                <small>PT Adi Bakti</small>
            </div>
            
            <!-- Login Body -->
            <div class="login-body">
                <!-- Flash Messages -->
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
                
                <!-- Login Form -->
                <form method="POST" action="" class="needs-validation" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <!-- Username Field -->
                    <div class="form-group mb-3">
                        <label for="username" class="form-label">
                            <i class="fas fa-user me-2"></i>Username
                        </label>
                        <input type="text" class="form-control" id="username" name="username" 
                               placeholder="Masukkan username" required>
                        <div class="invalid-feedback">
                            Username harus diisi.
                        </div>
                    </div>
                    
                    <!-- Password Field -->
                    <div class="form-group mb-4">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock me-2"></i>Password
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Masukkan password" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">
                            Password harus diisi.
                        </div>
                    </div>
                    
                    <!-- Remember Me -->
                    <div class="form-group mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="rememberMe">
                            <label class="form-check-label" for="rememberMe">
                                Ingat saya
                            </label>
                        </div>
                    </div>
                    
                    <!-- Login Button -->
                    <div class="form-group mb-3">
                        <button type="submit" class="btn btn-primary w-100 btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>
                    </div>
                    
                    <!-- Links -->
                    <div class="text-center">
                        <small class="text-muted">
                            <a href="#" class="text-decoration-none">Lupa password?</a> | 
                            <a href="#" class="text-decoration-none">Bantuan</a>
                        </small>
                    </div>
                </form>
            </div>
            
            <!-- Login Footer -->
            <div class="card-footer text-center py-3">
                <small class="text-muted">
                    <i class="fas fa-shield-alt me-1"></i>
                    Login aman dengan enkripsi password
                </small>
            </div>
        </div>
        
        <!-- Information Card -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card text-white bg-dark">
                    <div class="card-body text-center">
                        <h5 class="card-title">
                            <i class="fas fa-info-circle me-2"></i>Informasi Login
                        </h5>
                        <p class="card-text mb-2">
                            <strong>Username:</strong> admin<br>
                            <strong>Password:</strong> admin123
                        </p>
                        <small class="text-muted">
                            Gunakan akun default untuk login pertama kali
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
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
        
        // Auto-focus on username field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>