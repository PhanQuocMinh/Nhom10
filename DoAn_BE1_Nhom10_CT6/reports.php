<?php
// reports.php - Phân tích Thống kê, Biểu đồ & Xuất Báo Cáo (Một nguồn sự thật theo khoảng ngày)
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

$from_date = isset($_GET['from_date']) && trim($_GET['from_date']) !== '' ? trim($_GET['from_date']) : date('Y-m-01');
$to_date   = isset($_GET['to_date']) && trim($_GET['to_date']) !== '' ? trim($_GET['to_date']) : date('Y-m-t');

// Một nguồn sự thật: dùng chung hàm với Dashboard, Export Excel & Export PDF
$stats = get_user_stats($user_id, $from_date, $to_date);
$charts_data = get_charts_data($user_id, $from_date, $to_date);
$habit = get_habit_analysis($user_id, $from_date, $to_date);

$export_qs = http_build_query(['from_date' => $from_date, 'to_date' => $to_date]);

$page_title = 'Báo cáo & Phân tích tài chính';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="main-content py-4">
    <div class="container-fluid px-lg-4">

        <!-- Breadcrumb & Header -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="index.php">Tổng quan</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Báo cáo & Phân tích</li>
                    </ol>
                </nav>
                <h3 class="fw-bold text-dark mb-0">Báo Cáo Phân Tích Dòng Tiền & Xu Hướng Tiêu Dùng</h3>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form action="reports.php" method="GET" class="d-flex align-items-center gap-2">
                    <input type="date" class="form-control form-control-sm" name="from_date" value="<?= htmlspecialchars($from_date) ?>">
                    <span class="text-muted small">&ndash;</span>
                    <input type="date" class="form-control form-control-sm" name="to_date" value="<?= htmlspecialchars($to_date) ?>">
                    <button type="submit" class="btn btn-primary btn-sm text-nowrap">Xem kỳ</button>
                </form>
                <a href="export_excel.php?<?= htmlspecialchars($export_qs) ?>" class="btn btn-outline-success fw-semibold btn-sm">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Xuất Excel
                </a>
                <a href="export_pdf.php?<?= htmlspecialchars($export_qs) ?>" target="_blank" class="btn btn-outline-danger fw-semibold btn-sm">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Xuất / In PDF
                </a>
            </div>
        </div>

        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <!-- Tóm tắt Thu / Chi / Tích lũy đồng bộ với Dashboard & Export -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card card-custom p-3 border-start border-4 border-success">
                    <span class="text-muted small fw-semibold text-uppercase">TỔNG THU KỲ (<?= date('d/m', strtotime($from_date)) ?> - <?= date('d/m', strtotime($to_date)) ?>)</span>
                    <div class="fs-4 fw-bold text-success mt-1">+<?= format_vnd($stats['monthly_income']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-3 border-start border-4 border-danger">
                    <span class="text-muted small fw-semibold text-uppercase">TỔNG CHI KỲ (LOẠI TRỪ CHUYỂN VÍ)</span>
                    <div class="fs-4 fw-bold text-danger mt-1">-<?= format_vnd($stats['monthly_expense']) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-custom p-3 border-start border-4 border-primary">
                    <span class="text-muted small fw-semibold text-uppercase">CHÊNH LỆCH RÒNG TRONG KỲ</span>
                    <div class="fs-4 fw-bold <?= $stats['net_savings'] >= 0 ? 'text-primary' : 'text-danger' ?> mt-1">
                        <?= ($stats['net_savings'] >= 0 ? '+' : '') . format_vnd($stats['net_savings']) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 Thẻ Phân Tích Thói Quen Tiêu Dùng -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 border-primary">
                    <span class="text-muted small fw-semibold text-uppercase">TRUNG BÌNH CHI TIÊU / NGÀY</span>
                    <div class="fs-4 fw-bold text-dark mt-1"><?= format_vnd($habit['daily_avg']) ?></div>
                    <div class="small text-muted mt-1">Tính trên <?= $habit['days_elapsed'] ?> ngày đã trôi qua trong kỳ</div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 <?= $habit['comparison']['percent_change'] <= 0 ? 'border-success' : 'border-danger' ?>">
                    <span class="text-muted small fw-semibold text-uppercase">SO VỚI KỲ TRƯỚC</span>
                    <div class="fs-4 fw-bold <?= $habit['comparison']['percent_change'] <= 0 ? 'text-success' : 'text-danger' ?> mt-1">
                        <?= ($habit['comparison']['percent_change'] > 0 ? '+' : '') . $habit['comparison']['percent_change'] ?>%
                    </div>
                    <div class="small text-muted mt-1">
                        Kỳ trước: <?= format_vnd($habit['comparison']['prev']) ?>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 border-warning">
                    <span class="text-muted small fw-semibold text-uppercase">TỶ LỆ TÍCH LŨY (50/30/20)</span>
                    <div class="fs-4 fw-bold text-primary mt-1"><?= $habit['rule_50_30_20']['savings_pct'] ?>%</div>
                    <div class="small text-muted mt-1">Khuyến nghị chuẩn &ge; 20%</div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom p-3 border-start border-4 border-info">
                    <span class="text-muted small fw-semibold text-uppercase">TIẾT KIỆM TRONG KỲ</span>
                    <div class="fs-4 fw-bold text-success mt-1"><?= format_vnd($habit['rule_50_30_20']['savings_amount']) ?></div>
                    <div class="small text-muted mt-1">Thặng dư (Thu &minus; Chi) + Nhóm Tiết kiệm</div>
                </div>
            </div>
        </div>

        <!-- Khối Biểu Đồ 1: Donut (Danh Mục) & Bar (Thu vs Chi 6 tháng) -->
        <div class="row g-4 mb-4">
            <div class="col-lg-5">
                <div class="card card-custom p-4 h-100 shadow-sm border-0">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Tỷ Trọng Chi Tiêu Theo Danh Mục</h5>
                    <?php if (empty($charts_data['donut']['data'])): ?>
                        <div class="text-center py-5 text-muted">Chưa có dữ liệu chi tiêu trong kỳ này.</div>
                    <?php else: ?>
                        <div style="height: 280px;">
                            <canvas id="categoryDonutChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card card-custom p-4 h-100 shadow-sm border-0">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Thu Nhập vs Chi Tiêu (6 Tháng Gần Nhất)</h5>
                    <div style="height: 280px;">
                        <canvas id="monthlyBarChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Khối Biểu Đồ 2: Line (Biến động 14 ngày qua) & Top 3 Danh Mục + 50/30/20 -->
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card card-custom p-4 shadow-sm border-0 mb-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-graph-up text-primary me-2"></i>Xu Hướng Chi Tiêu 14 Ngày Qua</h5>
                    <div style="height: 240px;">
                        <canvas id="trendLineChart"></canvas>
                    </div>
                </div>

                <!-- Chi tiết Quy tắc 50/30/20 theo budget_group -->
                <div class="card card-custom p-4 shadow-sm border-0">
                    <h5 class="fw-bold text-dark mb-2"><i class="bi bi-pie-chart text-warning me-2"></i>Phân Bổ 50 / 30 / 20 (Theo Nhóm Danh Mục)</h5>
                    <p class="small text-muted mb-3">
                        Phân loại dựa theo trường <code>budget_group</code> của từng danh mục; phần <strong>Tiết kiệm (20%)</strong> tính bằng <em>max(0, Thu &minus; Chi) + Chi vào nhóm SAVINGS</em>.
                    </p>
                    <div class="row g-3 small">
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded border">
                                <div class="text-muted">Thiết yếu (NEEDS - 50%)</div>
                                <div class="fs-5 fw-bold text-primary"><?= $habit['rule_50_30_20']['needs_pct'] ?>%</div>
                                <div class="text-dark"><?= format_vnd($habit['rule_50_30_20']['needs_amount']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded border">
                                <div class="text-muted">Mong muốn (WANTS - 30%)</div>
                                <div class="fs-5 fw-bold text-warning"><?= $habit['rule_50_30_20']['wants_pct'] ?>%</div>
                                <div class="text-dark"><?= format_vnd($habit['rule_50_30_20']['wants_amount']) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 bg-light rounded border">
                                <div class="text-muted">Tiết kiệm (SAVINGS - 20%)</div>
                                <div class="fs-5 fw-bold text-success"><?= $habit['rule_50_30_20']['savings_pct'] ?>%</div>
                                <div class="text-dark"><?= format_vnd($habit['rule_50_30_20']['savings_amount']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-custom p-4 shadow-sm border-0 mb-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-trophy-fill text-warning me-2"></i>Top 3 Khoản Chi Tiêu Lớn Nhất</h5>
                    <div class="list-group list-group-flush">
                        <?php if (empty($habit['top_categories'])): ?>
                            <div class="text-center py-3 text-muted">Chưa có khoản chi nào trong kỳ này.</div>
                        <?php else: ?>
                            <?php foreach ($habit['top_categories'] as $idx => $tc): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge rounded-circle bg-<?= $idx === 0 ? 'danger' : ($idx === 1 ? 'warning text-dark' : 'primary') ?>" style="width: 24px; height: 24px;">
                                            <?= $idx + 1 ?>
                                        </span>
                                        <span class="fw-semibold text-dark"><?= htmlspecialchars($tc['name']) ?></span>
                                    </div>
                                    <div class="text-end">
                                        <span class="fw-bold text-danger"><?= format_vnd($tc['amount']) ?></span>
                                        <span class="badge bg-light text-secondary border ms-1"><?= $tc['percentage'] ?>%</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card card-custom p-4 shadow-sm border-0 bg-light">
                    <div class="d-flex align-items-start gap-3">
                        <i class="bi bi-chat-quote-fill fs-2 text-primary"></i>
                        <div>
                            <h6 class="fw-bold text-dark mb-1">Lời Khuyên Tài Chính Cho Bạn</h6>
                            <p class="small text-secondary mb-0"><?= htmlspecialchars($habit['rule_50_30_20']['advice']) ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($charts_data['donut']['data'])): ?>
    new Chart(document.getElementById('categoryDonutChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($charts_data['donut']['labels']) ?>,
            datasets: [{
                data: <?= json_encode($charts_data['donut']['data']) ?>,
                backgroundColor: <?= json_encode($charts_data['donut']['colors']) ?>,
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } } },
            cutout: '60%'
        }
    });
    <?php endif; ?>

    new Chart(document.getElementById('monthlyBarChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($charts_data['bar']['labels']) ?>,
            datasets: [
                { label: 'Thu Nhập (+)', data: <?= json_encode($charts_data['bar']['income']) ?>, backgroundColor: '#10B981', borderRadius: 4 },
                { label: 'Chi Tiêu (-)', data: <?= json_encode($charts_data['bar']['expense']) ?>, backgroundColor: '#EF4444', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: function(val) { return (val / 1000000) + ' tr'; } } }
            }
        }
    });

    new Chart(document.getElementById('trendLineChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: <?= json_encode($charts_data['line']['labels']) ?>,
            datasets: [{
                label: 'Chi tiêu theo ngày (₫)',
                data: <?= json_encode($charts_data['line']['data']) ?>,
                borderColor: '#2563EB',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 4,
                pointBackgroundColor: '#2563EB'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: function(val) { return (val / 1000) + ' k'; } } }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
