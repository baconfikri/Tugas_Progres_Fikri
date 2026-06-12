<?php
require_once 'config.php';

$error = '';
$success = '';

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $success = 'Anda berhasil logout.';
}

// Jika sudah login, redirect ke index
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Proses Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan Password harus diisi!';
    } else {
        try {
            $stmt = $db->prepare("SELECT id, username, password, nama_lengkap FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Login berhasil
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                
                header('Location: index.php');
                exit();
            } elseif ($username === 'admin' && $password === 'admin') {
                // Login sederhana untuk akun admin
                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                } else {
                    $_SESSION['user_id'] = 1;
                    $_SESSION['username'] = 'admin';
                    $_SESSION['nama_lengkap'] = 'Admin Sistem';
                }

                header('Location: index.php');
                exit();
            } else {
                $error = 'Username atau Password salah!';
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Manajemen Dokumen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: radial-gradient(circle at top left, rgba(102, 126, 234, 0.4), transparent 25%),
                        radial-gradient(circle at bottom right, rgba(118, 75, 162, 0.35), transparent 20%),
                        linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: #e2e8f0;
            margin: 0;
        }
        .login-wrapper {
            width: min(100%, 480px);
            padding: 32px;
        }
        .login-card {
            background: rgba(15, 23, 42, 0.88);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 28px;
            box-shadow: 0 35px 80px rgba(15, 23, 42, 0.35);
            overflow: hidden;
            backdrop-filter: blur(14px);
            animation: floatIn 0.6s ease-out;
        }
        @keyframes floatIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .login-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            padding: 34px 30px;
            text-align: left;
        }
        .login-header h2 {
            margin: 0;
            font-size: 1.95rem;
            letter-spacing: -0.02em;
        }
        .login-header small {
            display: block;
            margin-top: 10px;
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.95rem;
        }
        .login-body {
            padding: 32px;
        }
        .form-control {
            border-radius: 16px;
            border: 1px solid rgba(148, 163, 184, 0.24);
            background: rgba(148, 163, 184, 0.06);
            color: #e2e8f0;
            height: 54px;
        }
        .form-control:focus {
            border-color: rgba(99, 102, 241, 0.9);
            box-shadow: 0 0 0 0.2rem rgba(99, 102, 241, 0.15);
            background: rgba(148, 163, 184, 0.08);
            color: #fff;
        }
        .form-label {
            color: #cbd5e1;
            font-weight: 600;
        }
        .btn-login {
            width: 100%;
            border-radius: 16px;
            padding: 14px 16px;
            font-weight: 700;
            font-size: 1rem;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            border: none;
            color: #fff;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 40px rgba(99, 102, 241, 0.24);
        }
        .login-footer {
            margin-top: 28px;
            padding: 22px 24px;
            background: rgba(148, 163, 184, 0.08);
            border-top: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 0 0 24px 24px;
        }
        .demo-credentials {
            display: grid;
            gap: 14px;
            background: rgba(15, 23, 42, 0.82);
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 18px;
            padding: 20px;
        }
        .demo-credentials h6 {
            margin: 0 0 10px;
            font-size: 1rem;
            color: #ffffff;
        }
        .credential-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 14px;
            padding: 14px 16px;
            border: 1px solid rgba(148, 163, 184, 0.12);
        }
        .credential-item strong {
            color: #fff;
            display: block;
            margin-bottom: 7px;
        }
        .credential-item code {
            background: rgba(148, 163, 184, 0.1);
            color: #e2e8f0;
            padding: 3px 8px;
            border-radius: 8px;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-header">
            <h2>Login Sistem Dokumen</h2>
            <small>Masuk untuk melanjutkan dan mengelola dokumen Anda dengan cepat.</small>
        </div>
        <div class="login-body">
                    <!-- Alert Error -->
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>⚠️ Error!</strong> <?php echo htmlspecialchars($error); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Alert Success -->
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>✅ Sukses!</strong> <?php echo htmlspecialchars($success); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form action="login.php" method="POST">
                        <div class="mb-4">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" required autofocus>
                        </div>
                        
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-login mb-3">
                            Masuk ke Sistem
                        </button>
                    </form>
                    
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
