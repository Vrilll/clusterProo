# ClusterPro - Sistem Klasterisasi Produk PT Adi Bakti

ClusterPro adalah sistem klasterisasi produk berbasis web yang dikembangkan untuk PT Adi Bakti. Sistem ini menggunakan algoritma K-Medoids untuk mengelompokkan produk pasir dan split berdasarkan data penjualan.

## 🚀 Fitur Utama

### 📊 Dashboard
- Ringkasan statistik penjualan
- Grafik penjualan per produk
- Data terbaru
- Riwayat clustering

### 📤 Upload Data
- Upload file CSV/Excel
- Input manual data
- Validasi format data
- Preview data sebelum menyimpan

### ⚙️ Proses Clustering
- Algoritma K-Medoids
- Konfigurasi jumlah cluster
- Progress indicator
- Davies-Bouldin Index evaluation

### 📈 Hasil Clustering
- Visualisasi hasil (Pie Chart, Scatter Plot)
- Statistik per cluster
- Filter data
- Export PDF/Excel

## 🛠️ Teknologi

### Backend
- **PHP 7.4+** - Server-side scripting
- **MySQL/MariaDB** - Database management
- **Algoritma K-Medoids** - Clustering algorithm

### Frontend
- **Bootstrap 5** - UI Framework
- **jQuery 3.6** - JavaScript library
- **Chart.js** - Data visualization
- **DataTables.js** - Interactive tables

### Security
- Password hashing (bcrypt)
- CSRF protection
- SQL injection prevention
- Session management
- File upload validation

## 📋 Persyaratan Sistem

### Server Requirements
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau MariaDB 10.2
- Web server (Apache/Nginx)
- PHP extensions: mysqli, gd, zip

### Client Requirements
- Modern web browser (Chrome, Firefox, Safari, Edge)
- JavaScript enabled
- Internet connection

## 🚀 Instalasi

### 1. Ekstrak File
```bash
# Ekstrak folder clusterPro ke:
# - XAMPP: C:/xampp/htdocs/
# - cPanel: public_html/
```

### 2. Database Setup
```sql
# Import database.sql ke MySQL
# Melalui phpMyAdmin:
# 1. Buat database "db_clusterPro"
# 2. Import file database.sql
```

### 3. Konfigurasi
```php
# Edit includes/config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_clusterPro');
```

### 4. Akses Aplikasi
```
# XAMPP: http://localhost/clusterPro
# cPanel: http://yourdomain.com/clusterPro
```

### 5. Login Default
```
Username: admin
Password: admin123
```

## 📖 Panduan Penggunaan

### 1. Login
1. Buka aplikasi di browser
2. Masukkan username dan password
3. Klik tombol Login

### 2. Upload Data
#### Metode 1: Upload File CSV
1. Klik menu "Upload Data"
2. Pilih tab "Upload File"
3. Pilih file CSV (format: tanggal,produk,quantity,harga)
4. Klik "Upload File"
5. Review data dan klik "Simpan Semua Data"

#### Metode 2: Input Manual
1. Klik menu "Upload Data"
2. Pilih tab "Input Manual"
3. Isi form data penjualan
4. Klik "Simpan Data"

### 3. Proses Clustering
1. Klik menu "Proses Clustering"
2. Tentukan jumlah cluster (2-10)
3. Klik "Mulai Clustering"
4. Tunggu proses selesai
5. Akan dialihkan ke halaman hasil

### 4. Lihat Hasil
1. Klik menu "Hasil Clustering"
2. Lihat grafik distribusi cluster
3. Analisis statistik per cluster
4. Filter data berdasarkan cluster
5. Export hasil ke PDF/Excel

## 📁 Struktur Folder

```
clusterPro/
├── index.php                 # Halaman login
├── dashboard.php             # Dashboard utama
├── upload.php                # Upload data
├── process.php               # Proses clustering
├── result.php                # Hasil clustering
├── logout.php                # Logout
├── database.sql              # File database
├── sample.csv                # Contoh data CSV
├── README.md                 # Dokumentasi
├── assets/
│   ├── css/
│   │   └── custom.css        # Custom CSS
│   ├── js/
│   │   └── custom.js         # Custom JavaScript
│   └── img/                  # Assets gambar
└── includes/
    ├── config.php            # Konfigurasi
    ├── functions.php         # Fungsi clustering
    ├── header.php            # Header template
    └── footer.php            # Footer template
```

## 🔧 Konfigurasi

### Database
```php
// includes/config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'username');
define('DB_PASS', 'password');
define('DB_NAME', 'db_clusterPro');
```

### Session
```php
// Timeout 30 menit
ini_set('session.gc_maxlifetime', 1800);
ini_set('session.cookie_lifetime', 1800);
```

### Upload
```php
// Maksimal file size 2MB
define('MAX_FILE_SIZE', 2097152);
// File types allowed
define('ALLOWED_FILE_TYPES', ['csv', 'xlsx', 'xls']);
```

## 📊 Algoritma K-Medoids

### Langkah-langkah:
1. **Normalisasi Data** - Min-Max Scaling (0-1)
2. **Inisialisasi Medoid** - Random selection
3. **Assignment** - Euclidean distance
4. **Update Medoid** - Minimize total distance
5. **Konvergensi** - Until stable or max iteration

### Evaluasi:
- **Davies-Bouldin Index (DBI)**
- < 0.5: Bagus
- 0.5-1.0: Cukup
- > 1.0: Kurang

## 🐛 Troubleshooting

### Common Issues

#### 1. Login Gagal
```bash
# Cek database connection
# Pastikan database sudah diimport
# Verifikasi username/password
```

#### 2. Upload File Error
```bash
# Cek file size (max 2MB)
# Pastikan format file benar (CSV/XLS/XLSX)
# Cek permission folder uploads
```

#### 3. Clustering Error
```bash
# Pastikan ada cukup data
# Cek format data penjualan
# Verifikasi parameter clustering
```

#### 4. Chart Tidak Muncul
```bash
# Pastikan JavaScript enabled
# Cek console untuk error
# Refresh halaman
```

### Error Messages

| Error | Solusi |
|-------|--------|
| "Koneksi database gagal" | Cek konfigurasi database di config.php |
| "File tidak valid" | Pastikan format file CSV/XLS/XLSX |
| "Token CSRF tidak valid" | Refresh halaman dan coba lagi |
| "Session timeout" | Login kembali |

## 🔒 Keamanan

### Implementasi:
- ✅ Password hashing (bcrypt)
- ✅ CSRF token protection
- ✅ SQL injection prevention
- ✅ XSS protection
- ✅ Session timeout
- ✅ File upload validation
- ✅ Input sanitization

### Best Practices:
- Ganti password default
- Regular backup database
- Update PHP version
- Monitor access logs
- Use HTTPS in production

## 📈 Performance

### Optimization:
- Lazy loading untuk tabel besar
- Pagination (50 data/halaman)
- Caching hasil clustering
- Compress CSS/JS
- Database indexing

### Recommendations:
- Max 1000 data per clustering
- Use SSD for database
- Enable Gzip compression
- Optimize images

## 📞 Support

### Contact Information
- **Email**: info@adibakti.co.id
- **Phone**: +62 21 1234 5678
- **Website**: www.adibakti.co.id

### Documentation
- User manual: [Link]
- Video tutorial: [Link]
- FAQ: [Link]

## 📝 Changelog

### Version 1.0.0 (2024-01-01)
- Initial release
- Basic clustering functionality
- Dashboard and reporting
- User authentication

## 📄 License

This project is proprietary software for PT Adi Bakti internal use.

## 🙏 Credits

- **Development Team**: PT Adi Bakti IT Department
- **Algorithm**: K-Medoids clustering
- **Design**: Bootstrap 5 framework
- **Charts**: Chart.js library

---

**© 2024 PT Adi Bakti. All rights reserved.**