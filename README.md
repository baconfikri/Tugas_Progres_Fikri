# 📋 Sistem Manajemen & Persetujuan Dokumen

Aplikasi PHP Native untuk mengelola, menyetujui, dan menandatangani dokumen secara digital dengan fitur lengkap.

## 📦 Fitur Utama

✅ **Autentikasi & Login**
- Session-based authentication
- Password encryption dengan BCRYPT
- Akun demo pre-loaded

✅ **CRUD Dokumen Lengkap**
- Create (Tambah dokumen baru)
- Read (Tampil daftar dokumen)
- Update (Edit judul & deskripsi)
- Delete (Hapus dokumen)

✅ **Search & Filter Tabel**
- Cari berdasarkan judul/deskripsi
- Filter berdasarkan status (Pending/Approved/Rejected)
- Hasil real-time

✅ **Canvas Tanda Tangan Digital (TTD)**
- Signature Pad dengan teknologi JavaScript
- Simpan TTD dalam format PNG
- Preview TTD di tabel

✅ **Media & Animasi**
- Audio player (panduan sistem)
- Video player (tutorial)
- CSS animations & transitions
- Bootstrap 5 responsive design

✅ **Modal Interaktif**
- Modal tambah dokumen
- Modal edit dokumen
- Modal tanda tangan digital

✅ **Database Support**
- MySQL (Primary)
- SQLite (Alternative)

---

## 🚀 Instalasi & Setup

### Prasyarat
- PHP 7.4+ dengan PDO extension
- MySQL Server (atau gunakan SQLite)
- Browser modern (Chrome, Firefox, Edge)

### 1️⃣ Setup MySQL Database

**Opsi A: Menggunakan phpMyAdmin**

1. Buka `http://localhost/phpmyadmin`
2. Buat database baru bernama `dokumen_db`
3. Import file `database.sql`:
   - Select database `dokumen_db`
   - Tab "Import"
   - Pilih file `database.sql`
   - Click "Go"

**Opsi B: Menggunakan Command Line**

```bash
mysql -u root -p < database.sql
```

**Opsi C: Menggunakan PHP Script (Automatic)**

Jika ingin setup otomatis, hapus comment di `config.php`:
```php
define('DB_TYPE', 'mysql'); // Ubah dari 'sqlite' ke 'mysql'
```

### 2️⃣ Konfigurasi Database di `config.php`

Edit file `config.php` dan sesuaikan konfigurasi MySQL:

```php
define('DB_TYPE', 'mysql');      // Tipe database
define('DB_HOST', 'localhost');  // Host MySQL
define('DB_USER', 'root');       // Username MySQL
define('DB_PASS', '');           // Password MySQL (kosongkan jika tidak ada)
define('DB_NAME', 'dokumen_db'); // Nama database
define('DB_PORT', 3306);         // Port MySQL
```

### 3️⃣ Jalankan Server PHP

```bash
cd d:\Pemrograman\HTML-CSS-JS\ProjekWebDasar
php -S localhost:8000
```

### 4️⃣ Akses Aplikasi

- **Login Page**: `http://localhost:8000/login.php`
- **Dashboard**: `http://localhost:8000/index.php` (after login)

---

## 👤 Akun Demo

Gunakan akun berikut untuk login:

| Username | Password | Role |
|----------|----------|------|
| admin | admin | Administrator |
| user1 | user123 | User Biasa |

---

## 📁 Struktur File

```
ProjekWebDasar/
├── config.php              # Konfigurasi database & session
├── login.php               # Halaman login
├── index.php               # Dashboard (protected)
├── logout.php              # Proses logout
├── database.sql            # SQL setup MySQL
├── uploads/                # Folder penyimpanan file dokumen & TTD
└── data/                   # Folder database SQLite (auto-created)
```

---

## 🎯 Cara Menggunakan

### 1. Login
- Masukkan username & password
- Klik "Masuk Ke Sistem"

### 2. Tambah Dokumen Baru
- Klik tombol **"➕ Tambah Dokumen"**
- Isi judul dokumen (wajib)
- Isi deskripsi (opsional)
- Upload file (opsional)
- Klik **"✓ Simpan Dokumen"**

### 3. Cari & Filter Dokumen
- Gunakan form search di atas tabel
- Cari berdasarkan **judul/deskripsi**
- Filter berdasarkan **status dokumen**
- Klik **"🔎 Cari"**

### 4. Edit Dokumen
- Klik tombol **"✏️ Edit"** di baris dokumen
- Edit judul dan/atau deskripsi
- Klik **"✓ Simpan Perubahan"**

### 5. Tanda Tangan Digital (TTD)
- Klik tombol **"✍️ TTD"** di baris dokumen
- Tanda tangan di canvas yang disediakan
- Opsi:
  - **🗑️ Hapus**: Hapus tanda tangan
  - **📥 Download TTD**: Download gambar tanda tangan
  - **✓ Simpan Tanda Tangan**: Simpan ke dokumen
- Tanda tangan akan tersimpan dan bisa dilihat di kolom "TTD"

### 6. Hapus Dokumen
- Klik tombol **"🗑️ Hapus"** di baris dokumen
- Konfirmasi penghapusan
- File dokumen & TTD akan otomatis dihapus

### 7. Download File
- Klik **"📥 Download"** di kolom File untuk download dokumen
- Klik **"🖼️ Lihat"** di kolom TTD untuk lihat tanda tangan

### 8. Logout
- Klik **"🚪 Logout"** di navbar
- Session akan dihancurkan

---

## 🔧 Troubleshooting

### Error: "Database Error"
**Solusi:**
- Pastikan MySQL Server berjalan
- Cek konfigurasi di `config.php` (host, user, pass, name)
- Pastikan database `dokumen_db` sudah dibuat
- Cek user MySQL punya akses ke database

### Error: "Class PDO not found"
**Solusi:**
- Pastikan PHP versi 7.4+ terinstall
- Enable extension `pdo_mysql` di `php.ini`
- Restart Apache/Server

### File Upload Tidak Bekerja
**Solusi:**
- Pastikan folder `uploads/` ada dan writable
- Cek permission folder: `chmod 755 uploads/`
- Pastikan `php.ini` izinkan upload (upload_max_filesize)

### TTD Canvas Tidak Terlihat
**Solusi:**
- Buka DevTools (F12) cek console errors
- Pastikan browser support canvas
- Clear browser cache
- Coba browser lain

### Signature Pad Library Tidak Loaded
**Solusi:**
- Cek koneksi internet (library dari CDN)
- Buka Developer Tools > Network tab
- Pastikan file `index.php` import CDN signature_pad dengan benar

---

## 📝 Database Schema

### Tabel Users
```sql
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)
```

### Tabel Dokumen
```sql
CREATE TABLE dokumen (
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
)
```

---

## 🎨 Teknologi yang Digunakan

- **Backend**: PHP 7.4+ (Native, no framework)
- **Database**: MySQL 5.7+ / SQLite
- **Frontend**: HTML5, CSS3, Bootstrap 5
- **Canvas TTD**: Signature Pad.js
- **Media**: HTML5 Audio/Video
- **Icons**: Unicode Emojis

---

## ⚖️ Lisensi

Proyek ini bebas untuk digunakan dan dimodifikasi.

---

## 📞 Support

Jika ada pertanyaan atau masalah, silakan periksa:
1. File `database.sql` untuk schema database
2. File `config.php` untuk konfigurasi
3. Console browser (F12) untuk error messages

---

**Happy Coding! 🚀**
