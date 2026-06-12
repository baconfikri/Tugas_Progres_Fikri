<?php
// Konfigurasi Database & Session

// Mulai Session
session_start();

// Konfigurasi Database
// Gunakan MySQL (uncomment untuk MySQL, comment untuk SQLite)
define('DB_TYPE', 'mysql'); // 'mysql' atau 'sqlite'

// Konfigurasi MySQL
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dokumen_db');
define('DB_PORT', 3306);

// Konfigurasi SQLite (alternatif)
define('DB_PATH', __DIR__ . '/data/database.db');

// Folder upload dokumen
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// Buat folder data jika belum ada
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data', 0755, true);
}

// Buat folder uploads jika belum ada
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Inisialisasi Database
try {
    if (DB_TYPE === 'mysql') {
        // Koneksi MySQL
        $db = new PDO(
            "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
    } else {
        // Koneksi SQLite
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    
    // Tabel Users
    if (DB_TYPE === 'mysql') {
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                username VARCHAR(255) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                nama_lengkap VARCHAR(255) NOT NULL,
                email VARCHAR(255) UNIQUE NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        // Tabel Dokumen
        $db->exec("
            CREATE TABLE IF NOT EXISTS dokumen (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                judul VARCHAR(255) NOT NULL,
                deskripsi LONGTEXT,
                file_path VARCHAR(255),
                ttd_path VARCHAR(255),
                status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } else {
        // SQLite
        $db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                nama_lengkap TEXT NOT NULL,
                email TEXT UNIQUE NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $db->exec("
            CREATE TABLE IF NOT EXISTS dokumen (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                judul TEXT NOT NULL,
                deskripsi TEXT,
                file_path TEXT,
                ttd_path TEXT,
                status TEXT DEFAULT 'Pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )
        ");
    }
    
    // Insert User Default jika belum ada
    $checkUser = $db->query("SELECT COUNT(*) as count FROM users")->fetch();
    if ($checkUser['count'] == 0) {
        $db->exec("
            INSERT INTO users (username, password, nama_lengkap, email) VALUES
            ('admin', '" . password_hash('admin', PASSWORD_BCRYPT) . "', 'Admin Sistem', 'admin@example.com'),
            ('user1', '" . password_hash('user123', PASSWORD_BCRYPT) . "', 'User Pertama', 'user1@example.com')
        ");
    }
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}

// Fungsi untuk check apakah user sudah login
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// Fungsi untuk redirect ke login jika belum login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Fungsi untuk get user info
function getUserInfo() {
    global $db;
    if (!isLoggedIn()) return null;
    
    $stmt = $db->prepare("SELECT id, username, nama_lengkap, email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
