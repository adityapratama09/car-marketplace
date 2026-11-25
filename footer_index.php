    </div> <!-- close main-content -->
    
    <footer class="footer-landing">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="bi bi-car-front-fill text-primary"></i> MobilKu</h5>
                    <p class="text-muted small">Platform jual beli mobil bekas terpercaya di Indonesia. Kami hadir untuk memudahkan Anda menemukan mobil impian dengan harga terbaik.</p>
                    <div class="social-icons">
                        <a href="#" class="social-icon"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="social-icon"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="social-icon"><i class="bi bi-twitter"></i></a>
                        <a href="#" class="social-icon"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Tautan</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php">Beranda</a></li>
                        <li class="mb-2"><a href="index.php#mobil">Mobil</a></li>
                        <li class="mb-2"><a href="index.php#tentang">Tentang</a></li>
                        <li class="mb-2"><a href="index.php#kontak">Kontak</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Alamat Kami</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="bi bi-geo-alt text-primary"></i> MobilKu Headquarters</li>
                        <li class="mb-2">Jl. Sudirman No. 123</li>
                        <li class="mb-2">Jakarta Selatan 12190</li>
                        <li class="mb-2">Indonesia</li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Hubungi Kami</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="bi bi-telephone text-primary"></i> (021) 1234 5678</li>
                        <li class="mb-2"><i class="bi bi-whatsapp text-primary"></i> +62 812 3456 7890</li>
                        <li class="mb-2"><i class="bi bi-envelope text-primary"></i> info@mobilku.com</li>
                        <li class="mb-2"><i class="bi bi-clock text-primary"></i> 09:00 - 18:00 WIB</li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="footer-bottom">
                <div class="row">
                    <div class="col-md-6 text-center text-md-start">
                        <p class="mb-0">&copy; <?= date('Y') ?> MobilKu - All Rights Reserved</p>
                    </div>
                    <div class="col-md-6 text-center text-md-end">
                        <p class="mb-0">Dibuat dengan <i class="bi bi-heart-fill text-danger"></i> oleh Tim MobilKu</p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scroll untuk anchor link
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
    </script>
</body>
</html>