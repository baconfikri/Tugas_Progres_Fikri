<?php
require_once 'config.php';

// Cek apakah user sudah login
requireLogin();

$user = getUserInfo();

// Get dokumen user dengan search/filter
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Export data ke CSV jika tombol export diklik
if (isset($_GET['export_csv']) && $_GET['export_csv'] === '1') {
    try {
        $exportQuery = "SELECT judul, deskripsi, file_path, ttd_path, status, created_at FROM dokumen WHERE user_id = ?";
        $exportParams = [$_SESSION['user_id']];

        if (!empty($search)) {
            $exportQuery .= " AND (judul LIKE ? OR deskripsi LIKE ?)";
            $exportParams[] = "%$search%";
            $exportParams[] = "%$search%";
        }

        if (!empty($status_filter)) {
            $exportQuery .= " AND status = ?";
            $exportParams[] = $status_filter;
        }

        $exportQuery .= " ORDER BY created_at DESC";

        $stmt = $db->prepare($exportQuery);
        $stmt->execute($exportParams);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="dokumen_export_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Judul', 'Deskripsi', 'File Path', 'TTD Path', 'Status', 'Tanggal']);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['judul'],
                $row['deskripsi'],
                $row['file_path'],
                $row['ttd_path'],
                $row['status'],
                $row['created_at'],
            ]);
        }

        fclose($output);
        exit;
    } catch (Exception $e) {
        $upload_error = 'Error saat export CSV: ' . $e->getMessage();
    }
}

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
    <link href="assets/css/index.css" rel="stylesheet">
    
    <!-- SignaturePad Library untuk Canvas TTD -->
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.js"></script>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">📋 Aplikasi Persetujuan Dokumen</a>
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
    <div class="row mb-4 justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="widget-card card shadow-sm">
                <div class="card-body">
                    <div class="video-container">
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
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="🔍 Cari judul atau deskripsi..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-control">
                        <option value="">📊 Semua Status</option>
                        <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Approved" <?php echo $status_filter === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="Rejected" <?php echo $status_filter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary w-100">🔎 Cari</button>
                </div>
                <div class="col-md-3 d-grid">
                    <button type="submit" name="export_csv" value="1" class="btn btn-secondary w-100">📄 Export CSV</button>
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
<script src="assets/js/index.js"></script>

</body>
</html>
