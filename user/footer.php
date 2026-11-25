</div>
    </main>

    <footer class="footer-shell">
        <div class="container">
            <div class="row g-4 pb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="brand-badge" style="width: 32px; height: 32px; font-size: 15px;"><i class="bi bi-car-front-fill"></i></div>
                        <span class="brand-name" style="font-size: 19px;">Mobil<span>Ku</span></span>
                    </div>
                    <p class="text-muted small lh-base pe-lg-4 mb-3">
                        Kurasi mobil bekas berkualitas tinggi dengan inspeksi menyeluruh, transparansi kondisi unit, dan proses transaksi aman.
                    </p>
                    <div class="d-flex gap-2">
                        <a href="#" class="social-pill"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-pill"><i class="bi bi-whatsapp"></i></a>
                        <a href="#" class="social-pill"><i class="bi bi-youtube"></i></a>
                        <a href="#" class="social-pill"><i class="bi bi-twitter-x"></i></a>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 0.8px; color: var(--text-main);">Showroom & Operasional</h6>
                    <ul class="list-unstyled small text-muted mb-0">
                        <li class="mb-2"><i class="bi bi-geo-alt me-2" style="color: var(--accent);"></i> Jl. Raya Mobil No. 123, Jakarta Selatan</li>
                        <li class="mb-2"><i class="bi bi-clock me-2" style="color: var(--accent);"></i> Senin – Sabtu: 09.00 – 18.00 WIB</li>
                        <li class="mb-0"><i class="bi bi-telephone me-2" style="color: var(--accent);"></i> +62 812 3456 7890</li>
                    </ul>
                </div>

                <div class="col-lg-4 col-md-12">
                    <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 0.8px; color: var(--text-main);">Navigasi Cepat</h6>
                    <div class="row g-2 small">
                        <div class="col-6">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><a href="dashboard.php" class="footer-nav-link">Katalog Unit</a></li>
                                <li><a href="pesanan_saya.php" class="footer-nav-link">Pesanan Saya</a></li>
                            </ul>
                        </div>
                        <div class="col-6">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2"><a href="riwayat_pembayaran.php" class="footer-nav-link">Riwayat Pembayaran</a></li>
                                <li><a href="penjualan.php" class="footer-nav-link">Titip / Jual Mobil</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-top d-flex flex-wrap justify-content-between align-items-center small text-muted" style="border-color: var(--border-subtle) !important;">
                <span>&copy; <?= date('Y') ?> MobilKu Indonesia. Seluruh hak cipta dilindungi.</span>
                <span>Inspeksi Terverifikasi &bull; Transaksi Aman</span>
            </div>
        </div>
    </footer>

    <style>
        .footer-shell {
            background: var(--bg-elevated);
            border-top: 1px solid var(--border-subtle);
            padding: 44px 0 24px;
            margin-top: 40px;
        }
        .social-pill {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            color: var(--text-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.25s ease;
        }
        .social-pill:hover {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
            transform: translateY(-2px);
        }
        .footer-nav-link {
            color: var(--text-muted);
            text-decoration: none;
            transition: color 0.2s ease;
        }
        .footer-nav-link:hover {
            color: var(--accent);
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 1. Theme Switcher
            const themeToggle = document.getElementById('themeToggle');
            const savedTheme = localStorage.getItem('theme') || 'dark';

            function applyTheme(mode) {
                if (mode === 'light') {
                    document.body.classList.add('light-mode');
                    if (themeToggle) themeToggle.innerHTML = '<i class="bi bi-sun-fill"></i>';
                } else {
                    document.body.classList.remove('light-mode');
                    if (themeToggle) themeToggle.innerHTML = '<i class="bi bi-moon-stars-fill"></i>';
                }
            }
            applyTheme(savedTheme);

            if (themeToggle) {
                themeToggle.addEventListener('click', function() {
                    const nextMode = document.body.classList.contains('light-mode') ? 'dark' : 'light';
                    localStorage.setItem('theme', nextMode);
                    applyTheme(nextMode);
                });
            }

            // 2. Notification Dropdown
            const notifButton = document.getElementById('notifButton');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifButton && notifDropdown) {
                notifButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    notifDropdown.classList.toggle('show');
                });
                document.addEventListener('click', function() {
                    notifDropdown.classList.remove('show');
                });
            }

            document.querySelectorAll('.notif-item').forEach(function(item) {
                item.addEventListener('click', function() {
                    const notifId = this.dataset.id;
                    if (notifId) {
                        fetch('../mark_notification_read.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'id=' + notifId
                        });
                    }
                });
            });

            // 3. Smooth Scroll Reveal & Staggered Cards
            const revealElements = document.querySelectorAll('.reveal-item');
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            const delay = entry.target.dataset.delay || 0;
                            setTimeout(() => {
                                entry.target.classList.add('is-visible');
                            }, delay);
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.08 });

                revealElements.forEach((el) => observer.observe(el));
            } else {
                revealElements.forEach((el) => el.classList.add('is-visible'));
            }
        });

        // 4. Polling Notifikasi
        function loadNotifikasi() {
            fetch('get_notifikasi_ajax.php')
                .then(response => response.json())
                .then(data => {
                    const badge = document.querySelector('.notif-badge');
                    if (badge && data.unread_count > 0) {
                        badge.style.display = 'inline-flex';
                        badge.innerText = data.unread_count > 99 ? '99+' : data.unread_count;
                    } else if (badge) {
                        badge.style.display = 'none';
                    }
                })
                .catch(() => {});
        }
        setInterval(loadNotifikasi, 30000);
    </script>
</body>
</html>