<?php
// includes/footer.php
?>
    <footer class="footer-custom py-4 mt-auto">
        <div class="container text-center">
            <div class="row align-items-center">
                <div class="col-md-6 text-md-start mb-3 mb-md-0">
                    <div class="fw-bold text-white fs-6">
                        <i class="bi bi-wallet2 text-warning me-1"></i> Personal Finance Tracker
                    </div>
                    <div class="small text-secondary mt-1">
                        Đồ án môn học: Lập trình Backend 1 (DoAn_BE1) &bull; PHP 8.2 thuần & MySQL
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="small text-light">
                        <span class="badge bg-primary me-1">Nhóm 10</span>
                        <strong>Phan Quốc Minh</strong> &bull; <strong>Chu Văn Chiến</strong>
                    </div>
                    <div class="small text-secondary mt-1">
                        &copy; <?= date('Y') ?> Personal Finance Tracker. Mọi quyền được bảo lưu.
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Mini Chatbot Trợ Lý Tài Chính (Floating Widget) -->
    <?php require_once __DIR__ . '/chatbot.php'; ?>

    <!-- Bootstrap 5 Bundle JS (Popper included) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Khởi tạo tooltips Bootstrap
        document.addEventListener('DOMContentLoaded', function () {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // Hàm tiện ích format tiền tệ VND trên client
        function formatMoneyVND(amount) {
            return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(amount);
        }
    </script>
</body>
</html>
