<?php
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $no_telp = $_POST['no_telp'];
    $alamat = $_POST['alamat'];
    
    // Role otomatis 'user'
    $role = 'user';
    
    // Cek email sudah terdaftar
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) {
        $error = 'Email sudah terdaftar!';
    } else {
        // Cek username sudah terdaftar (Username Spesial / Unik)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Username sudah terpakai! Silakan gunakan username lain.';
        } else {
            $sql = "INSERT INTO users (nama, username, email, password, role, no_telp, alamat, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif', NOW())";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$nama, $username, $email, $password, $role, $no_telp, $alamat])) {
                // Set session untuk notifikasi
                session_start();
                $_SESSION['register_success'] = "Registrasi berhasil! Silakan login dengan akun Anda.";
                
                // Redirect ke halaman login
                header('Location: login.php');
                exit();
            } else {
                $error = 'Registrasi gagal!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MobilKu Platform</title>
    
    <!-- BOOTSTRAP 5 & BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #00a884;
            --primary-dark: #008f6b;
            --bg-dark: #0f0f1a;
            --bg-card: #11141a;
            --bg-input: #1a1f2c;
            --text-primary: #e0e0e0;
            --text-secondary: #718096;
            --border-color: #1f2633;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: linear-gradient(135deg, #0a0a14 0%, #12121f 50%, #1a1a2e 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 15px;
            transition: background 0.3s ease, color 0.3s ease;
            position: relative;
        }

        /* LIGHT MODE TEMA */
        body.light-mode {
            --bg-card: #ffffff;
            --bg-input: #f8f9fa;
            --text-primary: #1a1a2e;
            --text-secondary: #6c757d;
            --border-color: #e0e0e0;
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 50%, #cbd5e1 100%);
        }

        /* CARD REGISTER MODERN */
        .register-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            transition: all 0.3s ease;
            width: 100%;
            max-width: 520px;
        }
        
        .card-header-custom {
            padding: 35px 25px 20px;
            text-align: center;
            background: transparent;
            border-bottom: 1px solid var(--border-color);
        }

        .car-icon-animated {
            font-size: 38px;
            color: var(--primary);
            display: inline-block;
            filter: drop-shadow(0 0 8px rgba(0, 168, 132, 0.4));
            animation: moveCar 3s ease-in-out infinite;
        }
        
        @keyframes moveCar {
            0% { transform: translateX(0px) scale(1); }
            50% { transform: translateX(6px) scale(1.08); }
            100% { transform: translateX(0px) scale(1); }
        }

        .logo-text {
            font-size: 26px;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: 0.5px;
            margin-top: 8px;
        }
        
        .logo-text span {
            color: var(--primary);
            text-shadow: 0 0 5px rgba(0, 168, 132, 0.4);
        }

        .subtitle {
            color: var(--text-secondary);
            font-size: 13px;
        }

        .card-body-custom {
            padding: 30px;
        }

        /* FORM INPUT STYLING */
        .form-label {
            color: var(--text-primary);
            font-weight: 600;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .input-group-text {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            border-right: none;
            color: var(--primary);
            border-top-left-radius: 14px;
            border-bottom-left-radius: 14px;
        }

        .form-control {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 12px 16px;
            border-top-right-radius: 14px;
            border-bottom-right-radius: 14px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        textarea.form-control {
            border-border-radius: 14px;
        }

        .form-control:focus {
            background: var(--bg-input);
            color: var(--text-primary);
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(0, 168, 132, 0.15);
        }

        .form-control::placeholder {
            color: var(--text-secondary);
            opacity: 0.7;
        }

        /* BUTTON STYLING */
        .btn-register {
            background: var(--primary);
            border: none;
            color: white;
            padding: 12px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 168, 132, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-register:hover {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 168, 132, 0.4);
        }

        .link-login {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.2s;
        }

        .link-login:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* TOGGLE THEME BUTTON */
        .theme-toggle-fixed {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 10px 12px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .theme-toggle-fixed:hover {
            background: rgba(0, 168, 132, 0.2);
            border-color: var(--primary);
            transform: scale(1.08);
        }

        .btn-back {
            position: absolute;
            top: 20px;
            left: 20px;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid var(--border-color);
            padding: 8px 16px;
            border-radius: 30px;
            transition: all 0.3s;
        }

        .btn-back:hover {
            color: var(--primary);
            border-color: var(--primary);
            background: rgba(0, 168, 132, 0.1);
        }
    </style>
</head>
<body>

    <!-- TOMBOL KEMBALI KE BERANDA & TOGGLE TEMA -->
    <a href="index.php" class="btn-back">
        <i class="bi bi-arrow-left"></i> Beranda
    </a>

    <button class="theme-toggle-fixed" id="themeToggle" type="button" title="Ganti Mode Tema">
        <i class="bi bi-moon-fill"></i>
    </button>

    <!-- CARD REGISTER -->
    <div class="register-card">
        <div class="card-header-custom">
            <i class="bi bi-person-plus-fill car-icon-animated"></i>
            <div class="logo-text">Mobil<span>Ku</span></div>
            <div class="subtitle mt-1">Buat akun baru untuk mulai bertransaksi</div>
        </div>
        
        <div class="card-body-custom">
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-3 small border-0 shadow-sm mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Lengkap</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                            <input type="text" name="nama" class="form-control" required placeholder="Nama lengkap">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Username (Unik)</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-at"></i></span>
                            <input type="text" name="username" class="form-control" required placeholder="Username unik">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control" required placeholder="Alamat email">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" required placeholder="Min. 4 karakter">
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">No. Telepon</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                            <input type="text" name="no_telp" class="form-control" placeholder="Contoh: 08123456789">
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="alamat" class="form-control" rows="2" placeholder="Masukkan alamat domisili lengkap Anda" style="border-top-left-radius: 14px; border-bottom-left-radius: 14px;"></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-register w-100 mt-4">
                    <i class="bi bi-person-check-fill"></i> Daftar Sekarang
                </button>
            </form>
            
            <hr class="my-4" style="border-color: var(--border-color);">
            
            <div class="text-center">
                <p class="mb-1 small text-muted">Sudah punya akun? <a href="login.php" class="link-login">Login di sini</a></p>
                <small class="text-muted micro-text" style="font-size: 11px;">Dengan mendaftar, Anda menyetujui Ketentuan Layanan MobilKu</small>
            </div>
        </div>
    </div>

    <!-- SCRIPT DARK / LIGHT MODE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const themeToggle = document.getElementById('themeToggle');
        const icon = themeToggle.querySelector('i');
        
        function setTheme(theme) {
            if (theme === 'light') {
                document.body.classList.add('light-mode');
                icon.classList.remove('bi-moon-fill');
                icon.classList.add('bi-sun-fill');
                localStorage.setItem('theme', 'light');
            } else {
                document.body.classList.remove('light-mode');
                icon.classList.remove('bi-sun-fill');
                icon.classList.add('bi-moon-fill');
                localStorage.setItem('theme', 'dark');
            }
        }
        
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            setTheme('light');
        } else {
            setTheme('dark');
        }
        
        themeToggle.addEventListener('click', () => {
            if (document.body.classList.contains('light-mode')) {
                setTheme('dark');
            } else {
                setTheme('light');
            }
        });
    </script>
</body>
</html>