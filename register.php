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
        // Cek username sudah terdaftar
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'Username sudah terpakai! Silakan gunakan username lain.';
        } else {
            $sql = "INSERT INTO users (nama, username, email, password, role, no_telp, alamat, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif', NOW())";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$nama, $username, $email, $password, $role, $no_telp, $alamat])) {
                session_start();
                $_SESSION['register_success'] = "Registrasi berhasil! Silakan login dengan akun Anda.";
                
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
    <title>Daftar Akun — MobilKu Prestige Showroom</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            width: 100%;
            max-width: 1060px;
            min-height: 640px;
            background: #101219;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 32px;
            padding: 14px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            box-shadow: 0 32px 70px rgba(0, 0, 0, 0.65);
            animation: shellFade 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes shellFade {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* PANEL KIRI: FOTO BMW LOKAL TERKUNCI */
        .auth-visual-panel {
            position: relative;
            border-radius: 24px;
            overflow: hidden;
            background-color: #0b0d13;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 28px;
            user-select: none;
        }

        .auth-visual-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            pointer-events: none;
            user-select: none;
            -webkit-user-drag: none;
            z-index: 0;
        }

        .auth-visual-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(7, 9, 14, 0.25) 0%,
                rgba(7, 9, 14, 0.15) 55%,
                rgba(7, 9, 14, 0.90) 100%
            );
            pointer-events: none;
            z-index: 1;
        }

        .visual-bottom-bar {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .curator-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .curator-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 17px;
            flex-shrink: 0;
        }

        .curator-name {
            font-size: 14px;
            font-weight: 700;
            color: #ffffff;
            line-height: 1.2;
        }

        .curator-role {
            font-size: 11.5px;
            color: rgba(255, 255, 255, 0.65);
            margin-top: 2px;
        }

        .visual-arrows {
            display: flex;
            gap: 8px;
        }

        .circle-arrow-btn {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.32);
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(6px);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .circle-arrow-btn:hover {
            border-color: #ffffff;
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }

        /* PANEL KANAN: FORM REGISTER GELAP */
        .auth-form-panel {
            padding: 28px 42px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .form-top-brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand-logo-wrap {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
        }

        .brand-crest-sm {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: radial-gradient(circle at 25% 20%, rgba(239, 68, 68, 0.28) 0%, rgba(22, 25, 35, 0.96) 78%);
            border: 1px solid rgba(239, 68, 68, 0.42);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-mark-text {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 1.8px;
            color: #ffffff;
            text-transform: uppercase;
            line-height: 1;
        }

        .brand-mark-text span {
            color: #ef4444;
        }

        .brand-sub-mini {
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #64748b;
            text-transform: uppercase;
            margin-top: 4px;
            display: block;
        }

        .home-pill-btn {
            font-size: 12px;
            font-weight: 600;
            color: #cbd5e1;
            text-decoration: none;
            padding: 6px 14px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: #161923;
            transition: all 0.2s ease;
        }

        .home-pill-btn:hover {
            border-color: rgba(255, 255, 255, 0.35);
            color: #ffffff;
        }

        .form-center-wrap {
            width: 100%;
            max-width: 440px;
            margin: 18px auto;
        }

        .auth-heading {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
            text-align: center;
            margin-bottom: 4px;
        }

        .auth-subtitle {
            font-size: 12.5px;
            color: #94a3b8;
            text-align: center;
            margin-bottom: 22px;
        }

        .field-label-mini {
            font-size: 11.5px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 5px;
            display: block;
        }

        .input-dark-group {
            position: relative;
        }

        .input-dark {
            width: 100%;
            background: #161923;
            border: 1px solid #262b3b;
            border-radius: 12px;
            padding: 11px 38px 11px 14px;
            color: #f8fafc;
            font-size: 13px;
            font-weight: 500;
            outline: none;
            transition: all 0.25s ease;
        }

        textarea.input-dark {
            padding-right: 14px;
            resize: none;
        }

        .input-dark::placeholder {
            color: #64748b;
        }

        .input-dark:focus {
            background: #1a1e2b;
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15);
        }

        .input-icon-end {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            background: none;
            border: none;
            padding: 0;
            font-size: 14px;
            cursor: pointer;
        }

        .input-icon-end:hover {
            color: #e2e8f0;
        }

        .btn-accent-pill {
            width: 100%;
            padding: 12.5px 20px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.3px;
            box-shadow: 0 10px 24px rgba(239, 68, 68, 0.28);
            transition: all 0.25s ease;
            cursor: pointer;
        }

        .btn-accent-pill:hover {
            background: linear-gradient(135deg, #f87171 0%, #ef4444 100%);
            transform: translateY(-1.5px);
            box-shadow: 0 14px 28px rgba(239, 68, 68, 0.38);
        }

        .switch-auth-text {
            text-align: center;
            font-size: 12.5px;
            color: #94a3b8;
            margin-top: 18px;
        }

        .switch-auth-text a {
            color: #ef4444;
            font-weight: 700;
            text-decoration: none;
        }

        .switch-auth-text a:hover {
            text-decoration: underline;
        }

        .form-bottom-bar {
            text-align: center;
            font-size: 11px;
            color: #475569;
        }

        @media (max-width: 920px) {
            .auth-shell {
                grid-template-columns: 1fr;
                max-width: 520px;
            }
            .auth-visual-panel {
                display: none;
            }
            .auth-form-panel {
                padding: 28px 24px;
            }
        }
    </style>
</head>
<body>

    <div class="auth-shell">
        <!-- PANEL KIRI: FOTO BMW LOKAL TERKUNCI -->
        <div class="auth-visual-panel" oncontextmenu="return false;">
            <img src="assets/img/bmw-7541937_1280.jpg" alt="MobilKu Showroom" class="auth-visual-bg" draggable="false">

            <div class="visual-bottom-bar">
                <div class="curator-info">
                    <div class="curator-avatar">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div>
                        <div class="curator-name">Verified Marketplace</div>
                        <div class="curator-role">Beli &amp; Jual Mobil Aman Terpercaya</div>
                    </div>
                </div>
                <div class="visual-arrows">
                    <a href="login.php" class="circle-arrow-btn" title="Halaman Login"><i class="bi bi-arrow-left"></i></a>
                    <a href="index.php" class="circle-arrow-btn" title="Lihat Katalog"><i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>

        <!-- PANEL KANAN: FORM REGISTER GELAP -->
        <div class="auth-form-panel">
            <div class="form-top-brand">
                <a href="index.php" class="brand-logo-wrap">
                    <div class="brand-crest-sm">
                        <svg width="22" height="22" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="mkRegMetal" x1="4" y1="6" x2="28" y2="26" gradientUnits="userSpaceOnUse">
                                    <stop offset="0%" stop-color="#FFFFFF"/>
                                    <stop offset="60%" stop-color="#FCA5A5"/>
                                    <stop offset="100%" stop-color="#EF4444"/>
                                </linearGradient>
                            </defs>
                            <path d="M16 2.5L27.5 9.2V22.8L16 29.5L4.5 22.8V9.2L16 2.5Z" stroke="url(#mkRegMetal)" stroke-width="1.4" stroke-opacity="0.6"/>
                            <path d="M8.5 21V11.2L16 17.4L23.5 11.2V21" stroke="url(#mkRegMetal)" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M7.5 24.2H24.5" stroke="#EF4444" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <div class="brand-mark-text">MOBIL<span>KU</span></div>
                        <span class="brand-sub-mini">Prestige Showroom</span>
                    </div>
                </a>
                <a href="index.php" class="home-pill-btn">
                    <i class="bi bi-house-door me-1"></i> Beranda
                </a>
            </div>

            <div class="form-center-wrap">
                <h1 class="auth-heading">Buat Akun Baru</h1>
                <p class="auth-subtitle">Daftar untuk mulai membeli atau menjual unit mobil</p>

                <?php if($error): ?>
                    <div class="alert alert-danger rounded-3 py-2 px-3 small border-0 mb-3" style="background: rgba(239, 68, 68, 0.16); color: #fca5a5;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="field-label-mini">Nama Lengkap</label>
                            <div class="input-dark-group">
                                <input type="text" name="nama" class="input-dark" required placeholder="Nama lengkap" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
                                <span class="input-icon-end"><i class="bi bi-person-vcard"></i></span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="field-label-mini">Username (Unik)</label>
                            <div class="input-dark-group">
                                <input type="text" name="username" class="input-dark" required placeholder="Username unik" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                                <span class="input-icon-end"><i class="bi bi-at"></i></span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="field-label-mini">Email</label>
                            <div class="input-dark-group">
                                <input type="email" name="email" class="input-dark" required placeholder="Alamat email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                <span class="input-icon-end"><i class="bi bi-envelope"></i></span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="field-label-mini">Password</label>
                            <div class="input-dark-group">
                                <input type="password" name="password" id="regPassword" class="input-dark" required placeholder="Min. 4 karakter">
                                <button type="button" class="input-icon-end" id="toggleRegPass" title="Lihat Password">
                                    <i class="bi bi-eye-slash" id="regEye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="field-label-mini">No. Telepon</label>
                            <div class="input-dark-group">
                                <input type="text" name="no_telp" class="input-dark" placeholder="Contoh: 08123456789" value="<?= htmlspecialchars($_POST['no_telp'] ?? '') ?>">
                                <span class="input-icon-end"><i class="bi bi-telephone"></i></span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="field-label-mini">Alamat Lengkap</label>
                            <textarea name="alamat" class="input-dark" rows="2" placeholder="Masukkan alamat domisili lengkap Anda"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn-accent-pill mt-3">
                        Daftar Sekarang
                    </button>
                </form>

                <p class="switch-auth-text">
                    Sudah punya akun? <a href="login.php">Login di sini</a>
                </p>
            </div>

            <div class="form-bottom-bar">
                Dengan mendaftar, Anda menyetujui Ketentuan Layanan MobilKu
            </div>
        </div>
    </div>

    <script>
        document.getElementById('toggleRegPass').addEventListener('click', function() {
            const inp = document.getElementById('regPassword');
            const icon = document.getElementById('regEye');
            const show = inp.type === 'password';
            inp.type = show ? 'text' : 'password';
            icon.classList.toggle('bi-eye-slash', !show);
            icon.classList.toggle('bi-eye', show);
        });
    </script>
</body>
</html>