<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_input = trim($_POST['email']); // Mendukung input Email atau Username
    $password = $_POST['password'];
    
    // Cek pengguna berdasarkan Email ATAU Username (Pembeli/Penjual/Admin)
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$login_input, $login_input]);
    $user = $stmt->fetch();
    
    // Cek password (support MD5 dan password_hash)
    if ($user) {
        $password_valid = false;
        
        // Cek MD5
        if ($user['password'] == md5($password)) {
            $password_valid = true;
        }
        // Cek password_hash
        elseif (password_verify($password, $user['password'])) {
            $password_valid = true;
        }
        
        if ($password_valid) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama'] = $user['username']; // Pakai username sebagai nama
            
            if ($user['role'] == 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: user/dashboard.php');
            }
            exit();
        } else {
            $error = 'Password salah!';
        }
    } else {
        $error = 'Email atau Username tidak ditemukan!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MobilKu Platform</title>
    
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
            padding: 20px 0;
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

        /* CARD LOGIN MODERN */
        .login-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            transition: all 0.3s ease;
            width: 100%;
            max-width: 420px;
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
        .btn-login {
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

        .btn-login:hover {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 168, 132, 0.4);
        }

        .link-register {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            transition: all 0.2s;
        }

        .link-register:hover {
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

    <!-- CARD LOGIN -->
    <div class="login-card">
        <div class="card-header-custom">
            <i class="bi bi-car-front-fill car-icon-animated"></i>
            <div class="logo-text">Mobil<span>Ku</span></div>
            <div class="subtitle mt-1">Silakan masuk ke akun Anda</div>
        </div>
        
        <div class="card-body-custom">
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-3 small border-0 shadow-sm mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Email atau Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="email" class="form-control" required placeholder="Masukkan email atau username">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" required placeholder="Masukkan password anda">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right"></i> Login Sekarang
                </button>
            </form>
            
            <hr class="my-4" style="border-color: var(--border-color);">
            
            <div class="text-center">
                <p class="mb-0 small text-muted">Belum punya akun? <a href="register.php" class="link-register">Daftar Sekarang</a></p>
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