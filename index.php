<?php
require_once 'config.php';

// Cek apakah user sudah login
requireLogin();

$user = getUserInfo();

// Get dokumen user dengan search/filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

try {
    $query = "SELECT * FROM dokumen WHERE user_id = ?";
    $params = [$_SESSION['user_id']];
    
    // Tambah filter search
    if (!empty($search)) {
        $query .= " AND (judul LIKE ? OR deskripsi LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    // Tambah filter status
    if (!empty($status_filter)) {
        $query .= " AND status = ?";
        $params[] = $status_filter;
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $dokumen_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $dokumen_list = [];
}

// Proses Upload/Tambah Dokumen
$upload_success = '';
$upload_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {
    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    
    if (empty($judul)) {
        $upload_error = 'Judul dokumen harus diisi!';
    } else {
        try {
            // Buat entry dokumen
            $stmt = $db->prepare("INSERT INTO dokumen (user_id, judul, deskripsi, file_path, status) VALUES (?, ?, ?, ?, 'Pending')");
            
            $file_path = '';
            
            // Handle file upload jika ada
            if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $filename = time() . '_' . basename($_FILES['file']['name']);
                $target = UPLOAD_DIR . $filename;
                
                if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
                    $file_path = 'uploads/' . $filename;
                }
            }
            
            $stmt->execute([$_SESSION['user_id'], $judul, $deskripsi, $file_path]);
            $upload_success = 'Dokumen berhasil ditambahkan!';
            
            // Refresh dokumen list
            $stmt = $db->prepare("SELECT * FROM dokumen WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$_SESSION['user_id']]);
            $dokumen_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $upload_error = 'Error: ' . $e->getMessage();
        }
    }
}

// Proses Edit Dokumen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $doc_id = $_POST['doc_id'] ?? '';
    $judul = $_POST['judul'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    
    if (empty($judul)) {
        $upload_error = 'Judul dokumen harus diisi!';
    } else {
        try {
            $stmt = $db->prepare("UPDATE dokumen SET judul = ?, deskripsi = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$judul, $deskripsi, $doc_id, $_SESSION['user_id']]);
            
            $upload_success = 'Dokumen berhasil diperbarui!';
            
            // Refresh list
            $stmt = $db->prepare("SELECT * FROM dokumen WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$_SESSION['user_id']]);
            $dokumen_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $upload_error = 'Error: ' . $e->getMessage();
        }
    }
}

// Proses Delete Dokumen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $doc_id = $_POST['doc_id'] ?? '';
    
    try {
        // Get file path untuk dihapus
        $stmt = $db->prepare("SELECT file_path, ttd_path FROM dokumen WHERE id = ? AND user_id = ?");
        $stmt->execute([$doc_id, $_SESSION['user_id']]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($doc) {
            // Hapus file fisik
            if (!empty($doc['file_path']) && file_exists($doc['file_path'])) {
                unlink($doc['file_path']);
            }
            
            // Hapus TTD fisik
            if (!empty($doc['ttd_path']) && file_exists($doc['ttd_path'])) {
                unlink($doc['ttd_path']);
            }
            
            // Hapus dari database
            $stmt = $db->prepare("DELETE FROM dokumen WHERE id = ? AND user_id = ?");
            $stmt->execute([$doc_id, $_SESSION['user_id']]);
            
            $upload_success = 'Dokumen berhasil dihapus!';
            
            // Refresh list
            $stmt = $db->prepare("SELECT * FROM dokumen WHERE user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$_SESSION['user_id']]);
            $dokumen_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $upload_error = 'Error: ' . $e->getMessage();
    }
}

// Proses Upload TTD (Tanda Tangan Digital)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_ttd') {
    $doc_id = $_POST['doc_id'] ?? '';
    $signature_data = $_POST['signature'] ?? '';
    
    if (empty($signature_data)) {
        $upload_error = 'Tanda tangan tidak boleh kosong!';
    } else {
        try {
            // Decode base64 image
            $image_data = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $signature_data));
            
            if ($image_data === false) {
                $upload_error = 'Format tanda tangan tidak valid!';
            } else {
                $filename = 'ttd_' . time() . '_' . $doc_id . '.png';
                $target = UPLOAD_DIR . $filename;
                
                if (file_put_contents($target, $image_data)) {
                    // Update dokumen dengan path TTD dan ubah status
                    $stmt = $db->prepare("UPDATE dokumen SET ttd_path = ?, status = 'Approved' WHERE id = ? AND user_id = ?");
                    $stmt->execute(['uploads/' . $filename, $doc_id, $_SESSION['user_id']]);
                    
                    $upload_success = 'Tanda tangan berhasil disimpan dan status dokumen diperbarui!';
                    
                    // Refresh list
                    $stmt = $db->prepare("SELECT * FROM dokumen WHERE user_id = ? ORDER BY created_at DESC");
                    $stmt->execute([$_SESSION['user_id']]);
                    $dokumen_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $upload_error = 'Gagal menyimpan tanda tangan!';
                }
            }
        } catch (Exception $e) {
            $upload_error = 'Error: ' . $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Manajemen Dokumen</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
    
    <!-- SignaturePad Library untuk Canvas TTD -->
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.js"></script>
    
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
        }
        
        body {
            background: radial-gradient(circle at top left, rgba(99, 102, 241, 0.18), transparent 28%),
                        radial-gradient(circle at bottom right, rgba(124, 58, 237, 0.16), transparent 28%),
                        linear-gradient(180deg, #f8fafc 0%, #e2e8f0 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #0f172a;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.16);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.35rem;
            letter-spacing: 0.5px;
        }
        
        .card {
            border: none;
            border-radius: 24px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            background: #ffffff;
        }
        
        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 24px 24px 0 0;
            font-weight: 700;
        }
        
        .btn-primary, .btn-success, .btn-danger {
            border: none;
            border-radius: 16px;
            font-weight: 600;
            transition: all 0.25s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            box-shadow: 0 18px 30px rgba(102, 126, 234, 0.18);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 22px 40px rgba(102, 126, 234, 0.24);
        }
        
        .status-pending, .status-approved, .status-rejected {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 90px;
            padding: 0.55rem 0.95rem;
            border-radius: 999px;
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        
        .status-pending {
            background-color: #fde68a;
            color: #92400e;
        }
        
        .status-approved {
            background-color: #d1fae5;
            color: #166534;
        }
        
        .status-rejected {
            background-color: #fecaca;
            color: #991b1b;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .welcome-text {
            color: white;
            font-weight: 600;
        }
        
        .btn-logout {
            background-color: #ef4444 !important;
            transition: all 0.25s ease;
            box-shadow: 0 12px 28px rgba(239, 68, 68, 0.18);
        }
        
        .btn-logout:hover {
            background-color: #dc2626 !important;
            transform: translateY(-2px);
            box-shadow: 0 16px 32px rgba(220, 38, 38, 0.22);
        }

        .hero-card {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            border-radius: 28px;
            padding: 36px 32px;
            box-shadow: 0 28px 80px rgba(79, 70, 229, 0.18);
        }

        .hero-card h5 {
            font-size: 1.8rem;
            font-weight: 800;
            margin-bottom: 0.85rem;
            line-height: 1.1;
        }

        .hero-card p {
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.75;
            margin-bottom: 1.8rem;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .feature-item {
            display: flex;
            gap: 14px;
            align-items: flex-start;
            margin-bottom: 18px;
        }

        .feature-badge {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.18);
            box-shadow: inset 0 1px 2px rgba(255, 255, 255, 0.16);
            font-size: 1rem;
        }

        .feature-item strong {
            display: block;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .feature-item span {
            color: rgba(255, 255, 255, 0.82);
            font-size: 0.95rem;
        }

        .widget-card {
            border-radius: 24px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            background: #ffffff;
        }

        .widget-card .card-body {
            padding: 28px;
        }

        .widget-card h5 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 22px;
        }

        .video-container {
            background: #0f172a;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.18);
        }

        video {
            width: 100%;
            height: auto;
            display: block;
        }

        .table-responsive {
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
        }
        
        table thead {
            background-color: #eef2ff;
        }
        
        table thead th {
            color: #475569;
            border-bottom: none;
            font-weight: 700;
            letter-spacing: 0.03em;
        }
        
        table tbody tr {
            background: #ffffff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        table tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
            background: #f8fafc;
        }
        
        .badge-light-custom {
            background: rgba(15, 23, 42, 0.06);
            color: #475569;
            border-radius: 999px;
            padding: 0.45rem 0.85rem;
            font-size: 0.92rem;
            font-weight: 600;
        }
        
        /* Signature Pad Canvas */
        #signaturePad {
            border: 1px solid rgba(148, 163, 184, 0.24);
            border-radius: 18px;
            cursor: crosshair;
            background-color: #f8fafc;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">📋 Sistem Persetujuan Dokumen</a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <div class="user-info">
                <span class="welcome-text">👤 <?php echo htmlspecialchars($user['nama_lengkap'] ?? 'User'); ?></span>
            </div>
            <a href="logout.php" class="btn btn-logout btn-sm" onclick="return confirm('Anda yakin ingin logout?');">🚪 Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4">
    <!-- Alert Messages -->
    <?php if ($upload_success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>✅ Sukses!</strong> <?php echo htmlspecialchars($upload_success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($upload_error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>⚠️ Error!</strong> <?php echo htmlspecialchars($upload_error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Info Cards -->
    <div class="row mb-4">
        <div class="col-lg-7 mb-3 mb-lg-0">
            <div class="hero-card">
                <h5>✨ Selamat Datang di Sistem Dokumen</h5>
                <p>Kelola dokumen, unggah file, dan tanda tangani secara digital dalam satu dashboard yang simpel dan cepat.</p>
                <ul class="feature-list">
                    <li class="feature-item">
                        <span class="feature-badge">🚀</span>
                        <div>
                            <strong>Antarmuka modern</strong><br>
                            Desain lebih bersih dan mudah digunakan.
                        </div>
                    </li>
                    <li class="feature-item">
                        <span class="feature-badge">🗂️</span>
                        <div>
                            <strong>Manajemen dokumen</strong><br>
                            Tambah, edit, dan lacak status dokumen Anda.
                        </div>
                    </li>
                    <li class="feature-item">
                        <span class="feature-badge">✅</span>
                        <div>
                            <strong>Status otomatis</strong><br>
                            Dokumen berubah menjadi Approved setelah tanda tangan.
                        </div>
                    </li>
                </ul>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="widget-card card shadow-sm">
                <div class="card-body">
                    <h5 class="text-center">🎬 Video Panduan</h5>
                    <div class="video-container mt-3">
                        <video controls preload="metadata">
                            <source src="https://www.w3schools.com/html/mov_bbb.mp4" type="video/mp4">
                            Browser Anda tidak mendukung elemen video.
                        </video>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bagian CRUD Dokumen -->
    <div class="row mb-3">
        <div class="col-md-8">
            <h4>📄 Daftar Dokumen Anda</h4>
        </div>
        <div class="col-md-4 text-end">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahData">
                ➕ Tambah Dokumen
            </button>
        </div>
    </div>
    
    <!-- Form Search & Filter -->
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="🔍 Cari judul atau deskripsi..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-control">
                        <option value="">📊 Semua Status</option>
                        <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Approved" <?php echo $status_filter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="Rejected" <?php echo $status_filter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">🔎 Cari</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Tabel Dokumen -->
    <div class="card shadow-sm mb-5">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Judul Dokumen</th>
                            <th>Deskripsi</th>
                            <th>File</th>
                            <th>TTD</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($dokumen_list) > 0): ?>
                            <?php foreach ($dokumen_list as $index => $doc): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><strong><?php echo htmlspecialchars($doc['judul']); ?></strong></td>
                                    <td><?php echo htmlspecialchars(substr($doc['deskripsi'] ?? '', 0, 50)); ?></td>
                                    <td>
                                        <?php if (!empty($doc['file_path'])): ?>
                                            <a href="<?php echo $doc['file_path']; ?>" target="_blank" class="btn btn-sm btn-info">📥 Download</a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($doc['ttd_path'])): ?>
                                            <a href="<?php echo $doc['ttd_path']; ?>" target="_blank" class="btn btn-sm btn-success">🖼️ Lihat</a>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Belum TTD</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $status = $doc['status'];
                                        $status_class = 'status-' . strtolower($status);
                                        ?>
                                        <span class="<?php echo $status_class; ?>"><?php echo $status; ?></span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($doc['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEdit" onclick="editDokumen(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['judul']); ?>', '<?php echo htmlspecialchars($doc['deskripsi']); ?>')">✏️ Edit</button>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#modalTTD" onclick="openTTD(<?php echo $doc['id']; ?>)">✍️ TTD</button>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="doc_id" value="<?php echo $doc['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus?')">🗑️ Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    📭 Belum ada dokumen. Klik "Tambah Dokumen" untuk membuat yang baru.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Dokumen -->
<div class="modal fade" id="modalTambahData" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">➕ Tambah Dokumen Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="tambah">
                    
                    <div class="mb-3">
                        <label for="judul" class="form-label">Judul Dokumen *</label>
                        <input type="text" class="form-control" id="judul" name="judul" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="file" class="form-label">Upload File</label>
                        <input type="file" class="form-control" id="file" name="file">
                        <small class="text-muted">Biarkan kosong jika tidak ada file</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">✓ Simpan Dokumen</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Dokumen -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">✏️ Edit Dokumen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="doc_id" id="edit_doc_id">
                    
                    <div class="mb-3">
                        <label for="edit_judul" class="form-label">Judul Dokumen *</label>
                        <input type="text" class="form-control" id="edit_judul" name="judul" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_deskripsi" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">✓ Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tanda Tangan Digital (TTD) -->
<div class="modal fade" id="modalTTD" tabindex="-1" size="lg">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">✍️ Tanda Tangan Digital</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="formTTD">
                <div class="modal-body">
                    <input type="hidden" name="action" value="upload_ttd">
                    <input type="hidden" name="doc_id" id="ttd_doc_id">
                    <input type="hidden" name="signature" id="signatureInput">
                    
                    <div class="mb-3">
                        <label class="form-label">🖊️ Tanda Tangan Anda (Tanda tangan di bawah):</label>
                        <canvas id="signaturePad" width="500" height="200"></canvas>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" onclick="clearSignature()">🗑️ Hapus</button>
                        <button type="button" class="btn btn-info" onclick="downloadSignature()">📥 Download TTD</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">✓ Simpan Tanda Tangan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Inisialisasi SignaturePad
let signaturePad;

// Setup Signature Pad ketika modal dibuka
document.getElementById('modalTTD').addEventListener('show.bs.modal', function() {
    const canvas = document.getElementById('signaturePad');
    
    // Clear canvas
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    
    // Inisialisasi signature pad jika belum
    if (!signaturePad) {
        signaturePad = new SignaturePad(canvas, {
            backgroundColor: 'rgb(250, 250, 250)',
            penColor: 'rgb(0, 0, 0)'
        });
    }
});

// Fungsi Edit Dokumen
function editDokumen(docId, judul, deskripsi) {
    document.getElementById('edit_doc_id').value = docId;
    document.getElementById('edit_judul').value = judul;
    document.getElementById('edit_deskripsi').value = deskripsi;
}

// Fungsi Open TTD Modal
function openTTD(docId) {
    document.getElementById('ttd_doc_id').value = docId;
    if (signaturePad) {
        signaturePad.clear();
    }
}

// Fungsi Clear Signature
function clearSignature() {
    if (signaturePad) {
        signaturePad.clear();
    }
}

// Fungsi Download Signature
function downloadSignature() {
    if (signaturePad && !signaturePad.isEmpty()) {
        const link = document.createElement('a');
        link.href = signaturePad.toDataURL();
        link.download = 'tanda_tangan_' + new Date().getTime() + '.png';
        link.click();
    } else {
        alert('Silakan tanda tangan terlebih dahulu!');
    }
}

// Handle Form Submit TTD
document.getElementById('formTTD').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (signaturePad.isEmpty()) {
        alert('Silakan tanda tangan terlebih dahulu!');
        return;
    }
    
    // Simpan signature ke hidden input
    document.getElementById('signatureInput').value = signaturePad.toDataURL();
    
    // Submit form
    this.submit();
});
</script>

</body>
</html>
