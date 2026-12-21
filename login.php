<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';

// Ambil tujuan redirect jika ada (hanya izinkan URL relatif lokal agar aman)
$redirect = $_GET['redirect'] ?? ($_POST['redirect'] ?? '');
if (!empty($redirect) && (preg_match('/^https?:\/\//i', $redirect) || strpos($redirect, '//') === 0)) {
    $redirect = '';
}
$back_url = !empty($redirect) ? $redirect : 'index.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin/dashboard.php');
    } elseif ($_SESSION['role'] == 'kurir') {
        header('Location: kurir/dashboard.php');
    } elseif (!empty($redirect)) {
        header('Location: ' . $redirect);
    } else {
        header('Location: user/dashboard.php');
    }
    exit();
}

$error = '';
$register_success = $_SESSION['register_success'] ?? '';
unset($_SESSION['register_success']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_input = trim($_POST['email']); // Mendukung input Email atau Username
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$login_input, $login_input]);
    $user = $stmt->fetch();
    
    if ($user) {
        $password_valid = false;
        
        if ($user['password'] == md5($password)) {
            $password_valid = true;
        } elseif (password_verify($password, $user['password'])) {
            $password_valid = true;
        }
        
        if ($password_valid) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama'] = $user['username'];
            
            if ($user['role'] == 'admin') {
                header('Location: admin/dashboard.php');
            } elseif ($user['role'] == 'kurir') {
                $stmt_kurir = $pdo->prepare("SELECT id, nama_lengkap FROM kurir WHERE user_id = ?");
                $stmt_kurir->execute([$user['user_id']]);
                $data_kurir = $stmt_kurir->fetch();

                if ($data_kurir) {
                    $_SESSION['kurir_id'] = $data_kurir['id'];
                    $_SESSION['nama'] = $data_kurir['nama_lengkap'];
                } else {
                    $stmt_ins = $pdo->prepare("
                        INSERT INTO kurir (user_id, nama_lengkap, no_telepon, kendaraan, plat_nomor, status) 
                        VALUES (?, ?, ?, 'Mobil Towing', '-', 'aktif')
                    ");
                    $stmt_ins->execute([$user['user_id'], $user['username'], $user['no_telp'] ?? '-']);
                    $_SESSION['kurir_id'] = $pdo->lastInsertId();
                }

                header('Location: kurir/dashboard.php');
            } elseif (!empty($redirect)) {
                header('Location: ' . $redirect);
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
    <title>Login — MobilKu Prestige Showroom</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            background-color: #07080c;
            background-image:
                radial-gradient(circle at 18% 25%, rgba(239, 68, 68, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(59, 130, 246, 0.10) 0%, transparent 45%);
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 18px;
        }
        .auth-shell {
            width: 100%; max-width: 1060px; min-height: 640px; background: #101219;
            border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 32px; padding: 14px;
            display: grid; grid-template-columns: 1.05fr 0.95fr; box-shadow: 0 32px 70px rgba(0, 0, 0, 0.65);
            animation: shellFade 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes shellFade { 0% { opacity: 0; transform: translateY(20px); } 100% { opacity: 1; transform: translateY(0); } }
        .auth-visual-panel {
            position: relative; border-radius: 24px; overflow: hidden; background-color: #0b0d13;
            display: flex; flex-direction: column; justify-content: flex-end; padding: 28px; user-select: none;
        }
        .auth-visual-bg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center; pointer-events: none; z-index: 0; }
        .auth-visual-panel::before {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(180deg, rgba(7, 9, 14, 0.25) 0%, rgba(7, 9, 14, 0.15) 55%, rgba(7, 9, 14, 0.90) 100%);
            pointer-events: none; z-index: 1;
        }
        .visual-bottom-bar { position: relative; z-index: 2; display: flex; align-items: center; justify-content: space-between; }
        .curator-info { display: flex; align-items: center; gap: 12px; }
        .curator-avatar {
            width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.25); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 17px; flex-shrink: 0;
        }
        .curator-name { font-size: 14px; font-weight: 700; color: #ffffff; line-height: 1.2; }
        .curator-role { font-size: 11.5px; color: rgba(255, 255, 255, 0.65); margin-top: 2px; }
        .visual-arrows { display: flex; gap: 8px; }
        .circle-arrow-btn {
            width: 36px; height: 36px; border-radius: 50%; border: 1px solid rgba(255, 255, 255, 0.32);
            background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(6px); color: #fff;
            display: inline-flex; align-items: center; justify-content: center; text-decoration: none; font-size: 14px; transition: all 0.2s ease;
        }
        .circle-arrow-btn:hover { border-color: #fff; background: rgba(255, 255, 255, 0.16); color: #fff; }
        .auth-form-panel { padding: 34px 46px; display: flex; flex-direction: column; justify-content: space-between; }
        .form-top-brand { display: flex; align-items: center; justify-content: space-between; }
        .brand-logo-wrap { display: inline-flex; align-items: center; gap: 11px; text-decoration: none; }
        .brand-crest-sm {
            width: 38px; height: 38px; border-radius: 11px;
            background: radial-gradient(circle at 25% 20%, rgba(239, 68, 68, 0.28) 0%, rgba(22, 25, 35, 0.96) 78%);
            border: 1px solid rgba(239, 68, 68, 0.42); display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .brand-mark-text { font-size: 18px; font-weight: 800; letter-spacing: 1.8px; color: #fff; text-transform: uppercase; line-height: 1; }
        .brand-mark-text span { color: #ef4444; }
        .brand-sub-mini { font-size: 8.5px; font-weight: 700; letter-spacing: 2px; color: #64748b; text-transform: uppercase; margin-top: 4px; display: block; }
        .home-pill-btn {
            font-size: 12px; font-weight: 600; color: #cbd5e1; text-decoration: none; padding: 6px 14px;
            border-radius: 999px; border: 1px solid rgba(255, 255, 255, 0.14); background: #161923; transition: all 0.2s ease;
        }
        .home-pill-btn:hover { border-color: rgba(255, 255, 255, 0.35); color: #fff; }
        .form-center-wrap { width: 100%; max-width: 360px; margin: 24px auto; }
        .auth-heading { font-size: 32px; font-weight: 800; letter-spacing: -0.6px; color: #fff; text-align: center; margin-bottom: 6px; }
        .auth-subtitle { font-size: 13px; color: #94a3b8; text-align: center; margin-bottom: 28px; }
        .input-dark-group { position: relative; margin-bottom: 15px; }
        .input-dark {
            width: 100%; background: #161923; border: 1px solid #262b3b; border-radius: 12px;
            padding: 13px 42px 13px 16px; color: #f8fafc; font-size: 13.5px; font-weight: 500; outline: none; transition: all 0.25s ease;
        }
        .input-dark::placeholder { color: #64748b; }
        .input-dark:focus { background: #1a1e2b; border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15); }
        .input-icon-end { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: #64748b; background: none; border: none; padding: 0; font-size: 15px; cursor: pointer; }
        .input-icon-end:hover { color: #e2e8f0; }
        .helper-row { display: flex; align-items: center; margin-bottom: 22px; font-size: 12px; color: #94a3b8; }
        .btn-accent-pill {
            width: 100%; padding: 13px 20px; border-radius: 999px; border: none;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: #fff;
            font-size: 14px; font-weight: 700; letter-spacing: 0.3px; box-shadow: 0 10px 24px rgba(239, 68, 68, 0.28);
            transition: all 0.25s ease; cursor: pointer;
        }
        .btn-accent-pill:hover { background: linear-gradient(135deg, #f87171 0%, #ef4444 100%); transform: translateY(-1.5px); }
        .divider-or { display: flex; align-items: center; gap: 12px; margin: 20px 0; color: #475569; font-size: 11.5px; font-weight: 600; }
        .divider-or::before, .divider-or::after { content: ''; flex: 1; height: 1px; background: #1f2433; }
        .btn-secondary-pill {
            width: 100%; padding: 11px 18px; border-radius: 999px; border: 1px solid #262b3b;
            background: #161923; color: #e2e8f0; font-size: 13px; font-weight: 600; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s ease;
        }
        .btn-secondary-pill:hover { border-color: #475569; background: #1d2130; color: #fff; }
        .switch-auth-text { text-align: center; font-size: 12.5px; color: #94a3b8; margin-top: 22px; }
        .switch-auth-text a { color: #ef4444; font-weight: 700; text-decoration: none; }
        .switch-auth-text a:hover { text-decoration: underline; }
        .form-bottom-bar { text-align: center; font-size: 11.5px; color: #475569; }
        @media (max-width: 880px) {
            .auth-shell { grid-template-columns: 1fr; max-width: 480px; }
            .auth-visual-panel { display: none; }
            .auth-form-panel { padding: 32px 26px; }
        }
    </style>
</head>
<body>
    <div class="auth-shell">
        <div class="auth-visual-panel" oncontextmenu="return false;">
            <img src="assets/img/bmw-7541937_1280.jpg" alt="MobilKu Showroom" class="auth-visual-bg" draggable="false">
            <div class="visual-bottom-bar">
                <div class="curator-info">
                    <div class="curator-avatar"><i class="bi bi-car-front-fill"></i></div>
                    <div>
                        <div class="curator-name">MobilKu Garage</div>
                        <div class="curator-role">Luxury &amp; Performance Showroom</div>
                    </div>
                </div>
                <div class="visual-arrows">
                    <a href="<?= htmlspecialchars($back_url) ?>" class="circle-arrow-btn" title="Kembali"><i class="bi bi-arrow-left"></i></a>
                    <a href="register.php" class="circle-arrow-btn" title="Buat Akun Baru"><i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>

        <div class="auth-form-panel">
            <div class="form-top-brand">
                <a href="index.php" class="brand-logo-wrap">
                    <div class="brand-crest-sm">
                        <svg width="22" height="22" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="mkLoginMetal" x1="4" y1="6" x2="28" y2="26" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#FFFFFF"/>
                                    <stop offset="60%" stop-color="#FCA5A5"/>
                                    <stop offset="100%" stop-color="#EF4444"/>
                                </linearGradient>
                            </defs>
                            <path d="M16 2.5L27.5 9.2V22.8L16 29.5L4.5 22.8V9.2L16 2.5Z" stroke="url(#mkLoginMetal)" stroke-width="1.4" stroke-opacity="0.6"/>
                            <path d="M8.5 21V11.2L16 17.4L23.5 11.2V21" stroke="url(#mkLoginMetal)" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M7.5 24.2H24.5" stroke="#EF4444" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="brand-mark-text">MOBIL<span>KU</span></div>
                        <span class="brand-sub-mini">Prestige Showroom</span>
                    </div>
                </a>
                <a href="<?= htmlspecialchars($back_url) ?>" class="home-pill-btn">
                    <i class="bi <?= !empty($redirect) ? 'bi-arrow-left' : 'bi-house-door' ?> me-1"></i>
                    <?= !empty($redirect) ? 'Kembali ke Unit' : 'Beranda' ?>
                </a>
            </div>

            <div class="form-center-wrap">
                <h1 class="auth-heading">Selamat Datang</h1>
                <p class="auth-subtitle">
                    <?= !empty($redirect) ? 'Login terlebih dahulu untuk melanjutkan pemesanan unit' : 'Masuk ke akun MobilKu Anda untuk melanjutkan' ?>
                </p>

                <?php if($register_success): ?>
                    <div class="alert alert-success rounded-3 py-2 px-3 small border-0 mb-3" style="background: rgba(34, 197, 94, 0.16); color: #86efac;">
                        <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($register_success) ?>
                    </div>
                <?php endif; ?>

                <?php if($error): ?>
                    <div class="alert alert-danger rounded-3 py-2 px-3 small border-0 mb-3" style="background: rgba(239, 68, 68, 0.16); color: #fca5a5;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

                    <div class="input-dark-group">
                        <input type="text" name="email" class="input-dark" required placeholder="Email atau Username" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        <span class="input-icon-end"><i class="bi bi-person"></i></span>
                    </div>

                    <div class="input-dark-group">
                        <input type="password" name="password" id="loginPassword" class="input-dark" required placeholder="Password">
                        <button type="button" class="input-icon-end" id="toggleLoginPass" title="Lihat Password">
                            <i class="bi bi-eye-slash" id="loginEye"></i>
                        </button>
                    </div>

                    <div class="helper-row">
                        <label class="d-inline-flex align-items-center gap-2" style="cursor: pointer;">
                            <input type="checkbox" name="remember" style="accent-color: #ef4444;">
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-accent-pill">Login</button>
                </form>

                <div class="divider-or">atau</div>

                <a href="<?= htmlspecialchars($back_url) ?>" class="btn-secondary-pill">
                    <i class="bi <?= !empty($redirect) ? 'bi-arrow-left' : 'bi-compass' ?>"></i>
                    <?= !empty($redirect) ? 'Batal & Kembali ke Unit Mobil' : 'Jelajahi Katalog Tanpa Login' ?>
                </a>

                <p class="switch-auth-text">
                    Belum punya akun? <a href="register.php">Daftar Sekarang</a>
                </p>
            </div>

            <div class="form-bottom-bar">&copy; <?= date('Y') ?> MobilKu Prestige Showroom</div>
        </div>
    </div>

    <script>
        document.getElementById('toggleLoginPass').addEventListener('click', function() {
            const inp = document.getElementById('loginPassword');
            const icon = document.getElementById('loginEye');
            const show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            icon.classList.toggle('bi-eye-slash', !show);
            icon.classList.toggle('bi-eye', show);
        });
    </script>
</body>
</html>