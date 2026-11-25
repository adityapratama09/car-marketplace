<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'MobilKu - Jual Beli Mobil Bekas Terpercaya' ?></title>
    
    <!-- BOOTSTRAP 5 & BOOTSTRAP ICONS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <style>
        /* ========== TEMA DARK MODE (DEFAULT) ========== */
        :root {
            --primary: #00a884;
            --primary-dark: #008f6b;
            --bg-dark: #0f0f1a;
            --bg-card: #11141a;
            --bg-card-hover: #1a1f2c;
            --bg-input: #0d1015;
            --text-primary: #e0e0e0;
            --text-secondary: #718096;
            --border-color: #1f2633;
            --navbar-bg: linear-gradient(135deg, #0a0a14 0%, #12121f 100%);
            --footer-bg: linear-gradient(135deg, #0a0a14 0%, #12121f 100%);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: linear-gradient(135deg, #0a0a14 0%, #12121f 50%, #1a1a2e 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            color: var(--text-primary);
            transition: background 0.3s ease, color 0.3s ease;
            overflow-x: hidden;
        }

        /* LIGHT MODE TEMA */
        body.light-mode {
            --bg-card: #ffffff;
            --bg-card-hover: #f8f9fa;
            --bg-input: #f8f9fa;
            --text-primary: #1a1a2e;
            --text-secondary: #6c757d;
            --border-color: #e0e0e0;
            --navbar-bg: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            --footer-bg: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            background: linear-gradient(135deg, #f0f4f8 0%, #e2e8f0 50%, #cbd5e1 100%);
        }
        
        /* NAVBAR MODERN SAMA DENGAN DASHBOARD */
        .navbar-modern {
            background: var(--navbar-bg);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(0, 168, 132, 0.2);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
            transition: background 0.3s ease;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        
        .car-icon {
            font-size: 28px;
            color: var(--primary);
            animation: moveCar 3s ease-in-out infinite;
            display: inline-block;
            filter: drop-shadow(0 0 5px rgba(0, 168, 132, 0.4));
        }
        
        @keyframes moveCar {
            0% { transform: translateX(0px) scale(1); }
            50% { transform: translateX(6px) scale(1.08); }
            100% { transform: translateX(0px) scale(1); }
        }
        
        .logo-text {
            font-size: 24px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 0.5px;
        }
        
        body.light-mode .logo-text { color: #1a1a2e; }
        
        .logo-text span {
            color: var(--primary);
            text-shadow: 0 0 5px rgba(0, 168, 132, 0.5);
        }
        
        .nav-menu {
            display: flex;
            gap: 8px;
            margin: 0;
            padding: 0;
            list-style: none;
        }
        
        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 18px;
            color: var(--text-primary);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .nav-link-custom:hover {
            background: rgba(0, 168, 132, 0.15);
            color: var(--primary);
            transform: translateY(-2px);
        }
        
        .nav-link-custom.active {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 168, 132, 0.3);
        }
        
        .theme-toggle {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 9px 11px;
            border-radius: 50%;
            transition: all 0.3s;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .theme-toggle:hover {
            background: rgba(0, 168, 132, 0.2);
            border-color: var(--primary);
            transform: scale(1.08);
        }
        
        .btn-login {
            background: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
            padding: 8px 22px;
            border-radius: 30px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
        }
        
        .btn-login:hover {
            background: var(--primary);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 168, 132, 0.3);
        }
        
        .btn-register {
            background: var(--primary);
            border: none;
            color: white;
            padding: 8px 22px;
            border-radius: 30px;
            transition: all 0.3s ease;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 4px 12px rgba(0, 168, 132, 0.3);
        }
        
        .btn-register:hover {
            background: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
        }
        
        /* MAIN CONTENT AREA */
        .main-content {
            padding: 25px 0;
            min-height: calc(100vh - 70px);
        }

        @media (max-width: 768px) {
            .nav-menu { flex-wrap: wrap; justify-content: center; }
            .nav-link-custom { padding: 6px 12px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <!-- NAVBAR PERSIS DASHBOARD -->
    <nav class="navbar-modern">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center w-100">
                <a href="index.php" class="logo">
                    <i class="bi bi-car-front-fill car-icon"></i>
                    <div class="logo-text">Mobil<span>Ku</span></div>
                </a>
                
                <ul class="nav-menu">
                    <li>
                        <a href="index.php" class="nav-link-custom <?= (basename($_SERVER['PHP_SELF']) == 'index.php' && !isset($_GET['section'])) ? 'active' : '' ?>">
                            <i class="bi bi-grid"></i> Cari Mobil
                        </a>
                    </li>
                    <li>
                        <a href="index.php#tentang" class="nav-link-custom">
                            <i class="bi bi-info-circle"></i> Tentang
                        </a>
                    </li>
                    <li>
                        <a href="index.php#kontak" class="nav-link-custom">
                            <i class="bi bi-envelope"></i> Konta
                        </a>
                    </li>
                </ul>
                
                <div class="d-flex align-items-center gap-3">
                    <button class="theme-toggle" id="themeToggle" type="button" title="Ganti Mode Tema">
                        <i class="bi bi-moon-fill"></i>
                    </button>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="user/dashboard.php" class="btn-register"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
                        <a href="logout.php" class="btn-login"><i class="bi bi-box-arrow-right me-1"></i> Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn-login"><i class="bi bi-box-arrow-in-right me-1"></i> Login</a>
                        <a href="register.php" class="btn-register"><i class="bi bi-person-plus me-1"></i> Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    
    <div class="main-content">