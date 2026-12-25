<?php
// index.php - Dashboard chính của Người dùng
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

// 1. Thống kê số liệu tài chính tháng hiện tại
$stats = get_user_stats($user_id);

// 2. Lấy danh sách ví tiền của user
$wallets_stmt = $con->prepare("SELECT * FROM wallets WHERE user_id = ? ORDER BY is_default DESC, balance DESC");
$wallets_stmt->bind_param("i", $user_id);
$wallets_stmt->execute();
$wallets_result = $wallets_stmt->get_result();

// 3. Lấy 5 giao dịch gần đây nhất
$tx_stmt = $con->prepare("
    SELECT t.*, w.wallet_name, c.category_name, c.category_icon, c.category_color 
    FROM transactions t 
    JOIN wallets w ON t.wallet_id = w.wallet_id 
    JOIN categories c ON t.category_id = c.category_id 
    WHERE t.user_id = ? 
    ORDER BY t.transaction_date DESC, t.transaction_id DESC 
    LIMIT 5
");
$tx_stmt->bind_param("i", $user_id);
$tx_stmt->execute();
$recent_tx = $tx_stmt->get_result();

// 4. Kiểm tra cảnh báo ngân sách của tháng (dùng chung 1 nguồn sự thật với budgets.php)
$current_month = (int)date('m');
$current_year = (int)date('Y');
$month_budgets = get_user_budgets_for_month($user_id, $current_month, $current_year);
$budget_alerts = array_values(array_filter(
    $month_budgets['cards'],
    fn($b) => in_array($b['alert_level'], ['YELLOW', 'RED'], true)
));

// 5. Lấy dữ liệu biểu đồ
$charts_data = get_charts_data($user_id);
$habit = get_habit_analysis($user_id);

$page_title = 'Tổng quan tài chính';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="main-content py-4">
    <div class="container-fluid px-lg-4">

        <!-- Flash messages -->
        <?php require_once __DIR__ . '/includes/alerts.php'; ?>

        <!-- Cảnh báo ngân sách VÀNG / ĐỎ nếu có -->
        <?php foreach ($budget_alerts as $alert): ?>
            <?php if ($alert['alert_level'] === 'RED'): ?>
                <div class="alert alert-danger border-danger alert-card d-flex align-items-center justify-content-between p-3 mb-3 shadow-sm" role="alert">
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-shield-fill-x text-danger fs-2"></i>
                        <div>
                            <div class="fw-bold fs-6 text-danger">VƯỢT ĐỊNH MỨC CHI TIÊU: Danh mục "<?= htmlspecialchars($alert['category_name']) ?>"</div>
                            <div class="small">Đã chi <strong><?= format_vnd($alert['spent']) ?></strong> / Hạn mức <strong><?= format_vnd($alert['limit']) ?></strong> (<?= $alert['percentage'] ?>%). Vui lòng cân nhắc cắt giảm chi tiêu!</div>
                        </div>
                    </div>
                    <a href="budgets.php" class="btn btn-outline-danger btn-sm fw-semibold">Xem ngân sách</a>
                </div>
            <?php elseif ($alert['alert_level'] === 'YELLOW'): ?>
                <div class="alert alert-warning border-warning alert-card d-flex align-items-center justify-content-between p-3 mb-3 shadow-sm" role="alert">
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-exclamation-triangle-fill text-warning fs-2"></i>
                        <div>
                            <div class="fw-bold fs-6 text-dark">SẮP VƯỢT HẠN MỨC (<?= $alert['percentage'] ?>%): Danh mục "<?= htmlspecialchars($alert['category_name']) ?>"</div>
                            <div class="small">Đã chi <strong><?= format_vnd($alert['spent']) ?></strong> / Còn lại <strong><?= format_vnd($alert['remaining']) ?></strong> trước khi vượt định mức tháng.</div>
                        </div>
                    </div>
                    <a href="budgets.php" class="btn btn-outline-warning text-dark btn-sm fw-semibold">Quản lý</a>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <!-- Welcome Banner & Quick Actions -->
        <div class="card card-custom p-4 mb-4 border-0" style="background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: #ffffff;">
            <div class="row align-items-center">
                <div class="col-md-7 mb-3 mb-md-0">
                    <h3 class="fw-bold mb-1">Xin chào, <?= htmlspecialchars($user_data['username']) ?>! 👋</h3>
                    <p class="text-white text-opacity-80 mb-0">Hôm nay là <?= date('d/m/Y') ?> &bull; Tổng quan tình hình tài chính của bạn trong tháng <?= date('m/Y') ?>.</p>
                </div>
                <div class="col-md-5 text-md-end d-flex flex-wrap gap-2 justify-content-md-end">
                    <a href="transactions.php" class="btn btn-warning fw-semibold text-dark">
                        <i class="bi bi-plus-circle me-1"></i> Giao Dịch
                    </a>
                    <a href="wallets.php" class="btn btn-light fw-semibold text-primary">
                        <i class="bi bi-wallet2 me-1"></i> Quản Lý Ví
                    </a>
                    <a href="groups.php" class="btn btn-outline-light fw-semibold">
                        <i class="bi bi-people me-1"></i> Chi Tiêu Nhóm
                    </a>
                </div>
            </div>
        </div>

        <!-- 4 Thẻ Thống Kê Tài Chính Cốt Lõi -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom stat-card p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small fw-semibold">TỔNG TÀI SẢN KHẢ DỤNG</span>
                            <div class="fs-4 fw-bold text-dark mt-1"><?= format_vnd($stats['total_balance']) ?></div>
                        </div>
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-2">
                            <i class="bi bi-bank fs-4"></i>
                        </div>
                    </div>
                    <div class="small text-muted mt-2">
                        <span class="badge bg-light text-primary border">Tất cả các ví</span>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom stat-card stat-green p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small fw-semibold">THU NHẬP THÁNG <?= $stats['month'] ?></span>
                            <div class="fs-4 fw-bold text-success mt-1">+<?= format_vnd($stats['monthly_income']) ?></div>
                        </div>
                        <div class="rounded-3 bg-success bg-opacity-10 text-success p-2">
                            <i class="bi bi-arrow-down-left-circle fs-4"></i>
                        </div>
                    </div>
                    <div class="small text-muted mt-2">
                        <span class="text-success fw-semibold"><i class="bi bi-graph-up-arrow me-1"></i>Dòng tiền vào</span>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom stat-card stat-red p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small fw-semibold">CHI TIÊU THÁNG <?= $stats['month'] ?></span>
                            <div class="fs-4 fw-bold text-danger mt-1">-<?= format_vnd($stats['monthly_expense']) ?></div>
                        </div>
                        <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-2">
                            <i class="bi bi-arrow-up-right-circle fs-4"></i>
                        </div>
                    </div>
                    <div class="small text-muted mt-2">
                        <span class="text-danger fw-semibold"><i class="bi bi-graph-down-arrow me-1"></i>Dòng tiền ra</span>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="card card-custom stat-card stat-yellow p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-muted small fw-semibold">TÍCH LŨY RÒNG</span>
                            <div class="fs-4 fw-bold <?= $stats['net_savings'] >= 0 ? 'text-primary' : 'text-danger' ?> mt-1">
                                <?= ($stats['net_savings'] >= 0 ? '+' : '') . format_vnd($stats['net_savings']) ?>
                            </div>
                        </div>
                        <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-2">
                            <i class="bi bi-piggy-bank fs-4"></i>
                        </div>
                    </div>
                    <div class="small text-muted mt-2">
                        Tỷ lệ tích lũy: <strong class="text-dark"><?= $stats['savings_rate'] ?>%</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Cột Trái: Danh Sách Ví & Phân Bổ 50/30/20 -->
            <div class="col-lg-5 mb-4">
                
                <!-- Card Danh sách Ví tiền -->
                <div class="card card-custom p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-wallet2 text-primary me-2"></i>Ví Của Tôi</h5>
                        <a href="wallets.php" class="btn btn-outline-primary btn-sm">Quản lý ví</a>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php if ($wallets_result->num_rows === 0): ?>
                            <div class="text-center py-3 text-muted">Bạn chưa có ví tiền nào.</div>
                        <?php else: ?>
                            <?php while ($w = $wallets_result->fetch_assoc()): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle bg-light p-2 text-primary">
                                            <?php if ($w['wallet_type'] === 'BANK'): ?>
                                                <i class="bi bi-bank fs-4 text-primary"></i>
                                            <?php elseif ($w['wallet_type'] === 'E_WALLET'): ?>
                                                <i class="bi bi-phone-fill fs-4 text-warning"></i>
                                            <?php else: ?>
                                                <i class="bi bi-cash-stack fs-4 text-success"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-dark">
                                                <?= htmlspecialchars($w['wallet_name']) ?>
                                                <?php if ($w['is_default']): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.7rem;">Mặc định</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted"><?= $w['wallet_type'] ?></div>
                                        </div>
                                    </div>
                                    <div class="fw-bold fs-6 text-dark">
                                        <?= format_vnd($w['balance']) ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Card Phân bổ 50/30/20 & Lời khuyên tài chính -->
                <div class="card card-custom p-4">
                    <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-lightbulb-fill text-warning me-2"></i>Phân Tích 50 / 30 / 20</h5>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Thiết yếu (Chuẩn 50%):</span>
                            <strong><?= $habit['rule_50_30_20']['needs_pct'] ?>% (<?= format_vnd($habit['rule_50_30_20']['needs_amount']) ?>)</strong>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= min(100, $habit['rule_50_30_20']['needs_pct']) ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Sở thích & Giải trí (Chuẩn 30%):</span>
                            <strong><?= $habit['rule_50_30_20']['wants_pct'] ?>% (<?= format_vnd($habit['rule_50_30_20']['wants_amount']) ?>)</strong>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: <?= min(100, $habit['rule_50_30_20']['wants_pct']) ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Tích lũy & Tiết kiệm (Chuẩn 20%):</span>
                            <strong><?= $habit['rule_50_30_20']['savings_pct'] ?>% (<?= format_vnd($habit['rule_50_30_20']['savings_amount']) ?>)</strong>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, $habit['rule_50_30_20']['savings_pct']) ?>%"></div>
                        </div>
                    </div>
                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="bi bi-info-circle text-primary me-1"></i> <?= htmlspecialchars($habit['rule_50_30_20']['advice']) ?>
                    </div>
                </div>

            </div>

            <!-- Cột Phải: Giao Dịch Gần Nhất & Biểu Đồ Thu Nhỏ -->
            <div class="col-lg-7">
                
                <!-- Giao dịch gần nhất  -->
                <div class="card card-custom p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history text-primary me-2"></i>Giao Dịch Gần Đây</h5>
                        <a href="transactions.php" class="btn btn-outline-primary btn-sm">Xem tất cả</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Danh mục & Ghi chú</th>
                                    <th>Ví nguồn</th>
                                    <th>Ngày</th>
                                    <th class="text-end">Số tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recent_tx->num_rows === 0): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            Chưa có giao dịch nào được ghi nhận.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php while ($t = $recent_tx->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge rounded-circle p-2" style="background-color: <?= $t['category_color'] ?: '#3b82f6' ?>20; color: <?= $t['category_color'] ?: '#3b82f6' ?>;">
                                                        <i class="bi <?= $t['category_icon'] ?: 'bi-tag' ?>"></i>
                                                    </span>
                                                    <div>
                                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($t['category_name']) ?></div>
                                                        <div class="small text-muted" style="font-size: 0.8rem;"><?= htmlspecialchars($t['note'] ?: 'Không có ghi chú') ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($t['wallet_name']) ?></span></td>
                                            <td class="small text-muted"><?= date('d/m/Y', strtotime($t['transaction_date'])) ?></td>
                                            <td class="text-end fw-bold <?= $t['transaction_type'] === 'INCOME' ? 'text-success' : ($t['transaction_type'] === 'EXPENSE' ? 'text-danger' : 'text-primary') ?>">
                                                <?php if ($t['transaction_type'] === 'TRANSFER'): ?>
                                                    <span class="badge bg-info-subtle text-info-emphasis border me-1">Chuyển ví</span><?= ($t['transfer_direction'] === 'IN' ? '+' : '-') . format_vnd($t['amount']) ?>
                                                <?php elseif ($t['transaction_type'] === 'SETTLEMENT'): ?>
                                                    <span class="badge bg-secondary-subtle text-dark border me-1">Quyết toán</span><?= ($t['transfer_direction'] === 'IN' ? '+' : '-') . format_vnd($t['amount']) ?>
                                                <?php else: ?>
                                                    <?= ($t['transaction_type'] === 'INCOME' ? '+' : '-') . format_vnd($t['amount']) ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Biểu đồ phân bổ chi tiêu Donut -->
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Cơ Cấu Chi Tiêu Tháng Này</h5>
                        <a href="reports.php" class="small text-decoration-none text-primary">Xem báo cáo chi tiết &rarr;</a>
                    </div>
                    <?php if (empty($charts_data['donut']['data'])): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-pie-chart fs-1 text-secondary d-block mb-2"></i>
                            Chưa có dữ liệu chi tiêu trong tháng <?= date('m/Y') ?> để vẽ biểu đồ.
                        </div>
                    <?php else: ?>
                        <div style="height: 250px;">
                            <canvas id="miniDonutChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (!empty($charts_data['donut']['data'])): ?>
    const ctx = document.getElementById('miniDonutChart').getContext('2d');
    new Chart(ctx, {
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
            plugins: {
                legend: {
                    position: 'right',
                    labels: { boxWidth: 12, font: { size: 11 } }
                }
            },
            cutout: '65%'
        }
    });
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
