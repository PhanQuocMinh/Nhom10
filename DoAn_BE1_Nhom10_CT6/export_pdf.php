<?php
// export_pdf.php - Mẫu in sao kê báo cáo tài chính định dạng PDF chuẩn A4 khớp kỳ báo cáo
require_once __DIR__ . '/users/check_user_status.php';

$user_id = (int)$_SESSION['user_id'];
$user_data = get_current_user_data();

$filters = [
    'type'        => isset($_GET['type']) && in_array($_GET['type'], ['INCOME', 'EXPENSE', 'TRANSFER'], true) ? $_GET['type'] : 'ALL',
    'wallet_id'   => isset($_GET['wallet_id']) && $_GET['wallet_id'] !== '' ? $_GET['wallet_id'] : 'ALL',
    'category_id' => isset($_GET['category_id']) && $_GET['category_id'] !== '' ? $_GET['category_id'] : 'ALL',
    'from_date'   => isset($_GET['from_date']) && trim($_GET['from_date']) !== '' ? trim($_GET['from_date']) : date('Y-m-01'),
    'to_date'     => isset($_GET['to_date']) && trim($_GET['to_date']) !== '' ? trim($_GET['to_date']) : date('Y-m-t'),
    'search'      => trim($_GET['search'] ?? ''),
];

$data = get_transactions_filtered($user_id, $filters);
$rows = $data['rows'];
$sum_income = $data['sum_income'];
$sum_expense = $data['sum_expense'];
$net_savings = $data['net'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sao Kê Tài Chính - <?= htmlspecialchars($user_data['username']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { font-family: 'Times New Roman', Times, serif; color: #000; background-color: #f8fafc; }
        .page-container { max-width: 900px; margin: 20px auto; background: #fff; padding: 40px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        @media print {
            body { background: #fff; }
            .page-container { box-shadow: none; margin: 0; max-width: 100%; padding: 0; }
            .no-print { display: none !important; }
        }
        .table th { background-color: #f1f5f9 !important; color: #000; }
    </style>
</head>
<body>

<div class="container my-3 no-print text-center">
    <div class="d-flex justify-content-center gap-3">
        <button class="btn btn-primary" onclick="window.print()">
            <i class="bi bi-printer-fill me-1"></i> In Báo Cáo / Lưu PDF
        </button>
        <button class="btn btn-outline-secondary" onclick="window.close()">Đóng Cửa Sổ</button>
    </div>
</div>

<div class="page-container">
    <div class="row align-items-center mb-4 pb-3 border-bottom">
        <div class="col-7">
            <h4 class="fw-bold mb-1 text-uppercase">Hệ Thống Quản Lý Tài Chính</h4>
            <div class="small text-muted">Personal Finance Tracker &bull; Đồ án Backend 1</div>
            <div class="small text-muted">Địa chỉ local: http://localhost/DoAn_BE1</div>
        </div>
        <div class="col-5 text-end">
            <div class="fw-bold">BẢNG SAO KÊ CHI TIẾT</div>
            <div class="small text-muted">Mã sao kê: <strong>PF-<?= date('Ymd') ?>-<?= $user_id ?></strong></div>
            <div class="small text-muted">Ngày xuất: <?= date('d/m/Y H:i') ?></div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-6">
            <h6 class="fw-bold text-uppercase mb-2">Thông Tin Chủ Tài Khoản</h6>
            <table class="table table-sm table-borderless small mb-0">
                <tr>
                    <td class="text-muted p-0" style="width: 120px;">Họ và tên:</td>
                    <td class="fw-bold p-0"><?= htmlspecialchars($user_data['username']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted p-0">Địa chỉ Email:</td>
                    <td class="p-0"><?= htmlspecialchars($user_data['user_email']) ?></td>
                </tr>
                <tr>
                    <td class="text-muted p-0">Số điện thoại:</td>
                    <td class="p-0"><?= htmlspecialchars($user_data['user_mobile'] ?: 'Chưa cập nhật') ?></td>
                </tr>
                <tr>
                    <td class="text-muted p-0">Kỳ sao kê:</td>
                    <td class="p-0"><?= date('d/m/Y', strtotime($filters['from_date'])) ?> &ndash; <?= date('d/m/Y', strtotime($filters['to_date'])) ?></td>
                </tr>
            </table>
        </div>
        <div class="col-6">
            <div class="border rounded p-3 bg-light">
                <h6 class="fw-bold text-uppercase mb-2">Tóm Tắt Số Dư Kỳ Này</h6>
                <div class="d-flex justify-content-between small mb-1">
                    <span>Tổng Thu Nhập (+) (loại trừ chuyển ví):</span>
                    <strong class="text-success">+<?= format_vnd($sum_income) ?></strong>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span>Tổng Chi Tiêu (-) (loại trừ chuyển ví):</span>
                    <strong class="text-danger">-<?= format_vnd($sum_expense) ?></strong>
                </div>
                <div class="d-flex justify-content-between small pt-1 border-top">
                    <span>Chênh Lệch Ròng Kỳ Này:</span>
                    <strong class="text-primary"><?= ($net_savings >= 0 ? '+' : '') . format_vnd($net_savings) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <h6 class="fw-bold text-uppercase mb-2">Lịch Sử Biến Động Giao Dịch (<?= count($rows) ?> bản ghi)</h6>
    <table class="table table-bordered table-striped small align-middle mb-4">
        <thead>
            <tr>
                <th class="text-center" style="width: 40px;">STT</th>
                <th style="width: 120px;">Thời Gian</th>
                <th style="width: 140px;">Danh Mục / Loại</th>
                <th style="width: 130px;">Ví Tiền</th>
                <th>Ghi Chú Giao Dịch</th>
                <th class="text-end" style="width: 120px;">Số Tiền (₫)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="text-center py-3 text-muted">Không có giao dịch trong kỳ đã chọn.</td></tr>
            <?php else: ?>
                <?php $i = 1; foreach ($rows as $t): ?>
                    <?php
                        $tp = $t['transaction_type'];
                        $is_in = ($tp === 'INCOME');
                        $is_trf = ($tp === 'TRANSFER' || $tp === 'SETTLEMENT');
                        $sign = $is_trf ? ($t['transfer_direction'] === 'IN' ? '+' : '-') : ($is_in ? '+' : '-');
                        $cls = $is_trf ? 'text-primary' : ($is_in ? 'text-success' : 'text-danger');
                        $cat_disp = $tp === 'TRANSFER' ? '[Chuyển ví]' : ($tp === 'SETTLEMENT' ? '[Quyết toán]' : htmlspecialchars($t['category_name']));
                    ?>
                    <tr>
                        <td class="text-center"><?= $i++ ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($t['transaction_date'])) ?></td>
                        <td><?= $cat_disp ?></td>
                        <td><?= htmlspecialchars($t['wallet_name']) ?></td>
                        <td><?= htmlspecialchars($t['note'] ?: '-') ?></td>
                        <td class="text-end fw-bold <?= $cls ?>">
                            <?= $sign . number_format((int)$t['amount'], 0, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="table-light fw-bold">
                <td colspan="5" class="text-end">TỔNG THU (+) / CHI (-) TRONG KỲ:</td>
                <td class="text-end">+<?= number_format($sum_income, 0, ',', '.') ?> / -<?= number_format($sum_expense, 0, ',', '.') ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="row text-center mt-5 pt-3">
        <div class="col-6">
            <div class="small text-muted">Người Lập Báo Cáo</div>
            <div class="fw-bold mt-1"><?= htmlspecialchars($user_data['username']) ?></div>
            <div style="height: 60px;"></div>
            <div class="small text-muted">(Ký và ghi rõ họ tên)</div>
        </div>
        <div class="col-6">
            <div class="small text-muted">Hệ Thống Xác Thực Tự Động</div>
            <div class="fw-bold mt-1 text-primary">Personal Finance System</div>
            <div style="height: 60px;"></div>
            <div class="small text-muted">Đã ký điện tử &bull; <?= date('d/m/Y') ?></div>
        </div>
    </div>
</div>

</body>
</html>
