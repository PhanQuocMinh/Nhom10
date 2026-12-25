<?php
// export_excel.php - Xuất báo cáo giao dịch ra file Excel (.xls) khớp bộ lọc & Một nguồn sự thật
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
$total_in = $data['sum_income'];
$total_out = $data['sum_expense'];
$net = $data['net'];

$filename = "SaoKe_TaiChinh_" . date('Ymd_His') . ".xls";
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: 'Segoe UI', Tahoma, Arial, sans-serif; }
        th { background-color: #2563EB; color: #ffffff; padding: 10px; border: 1px solid #CBD5E1; text-align: center; }
        td { padding: 8px; border: 1px solid #CBD5E1; font-size: 13px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .income { color: #10B981; font-weight: bold; }
        .expense { color: #EF4444; font-weight: bold; }
        .transfer { color: #0284C7; font-weight: bold; }
        .title { font-size: 18px; font-weight: bold; color: #1E3A8A; }
    </style>
</head>
<body>

<table>
    <tr>
        <td colspan="7" class="title text-center" style="font-size: 20px; font-weight: bold; color: #1e3a8a; padding: 15px;">
            BÁO CÁO SAO KÊ TÀI CHÍNH CÁ NHÂN
        </td>
    </tr>
    <tr>
        <td colspan="7" class="text-center" style="color: #64748B; font-style: italic;">
            Chủ tài khoản: <?= htmlspecialchars($user_data['username']) ?> (<?= htmlspecialchars($user_data['user_email']) ?>) &bull;
            Kỳ báo cáo: <?= date('d/m/Y', strtotime($filters['from_date'])) ?> - <?= date('d/m/Y', strtotime($filters['to_date'])) ?> &bull;
            Ngày xuất: <?= date('d/m/Y H:i:s') ?>
        </td>
    </tr>
    <tr><td colspan="7"></td></tr>
    <thead>
        <tr>
            <th style="width: 50px;">STT</th>
            <th style="width: 150px;">Ngày Giao Dịch</th>
            <th style="width: 150px;">Loại</th>
            <th style="width: 180px;">Danh Mục</th>
            <th style="width: 180px;">Ví Tiền</th>
            <th style="width: 150px;">Số Tiền (₫)</th>
            <th style="width: 250px;">Ghi Chú</th>
        </tr>
    </thead>
    <tbody>
        <?php $stt = 1; foreach ($rows as $t): ?>
            <?php
                $tp = $t['transaction_type'];
                $is_inc = ($tp === 'INCOME');
                $is_trf = ($tp === 'TRANSFER' || $tp === 'SETTLEMENT');
                $cls = $is_trf ? 'transfer' : ($is_inc ? 'income' : 'expense');
                $sign = $is_trf ? ($t['transfer_direction'] === 'IN' ? '+' : '-') : ($is_inc ? '+' : '-');
                $label = $tp === 'TRANSFER' ? 'Chuyển ví (Không tính Thu/Chi)' : ($tp === 'SETTLEMENT' ? 'Quyết toán nhóm' : ($is_inc ? 'Thu Nhập (+)' : 'Chi Tiêu (-)'));
            ?>
            <tr>
                <td class="text-center"><?= $stt++ ?></td>
                <td class="text-center"><?= date('d/m/Y H:i', strtotime($t['transaction_date'])) ?></td>
                <td class="text-center <?= $cls ?>"><?= $label ?></td>
                <td><?= htmlspecialchars($t['category_name']) ?></td>
                <td><?= htmlspecialchars($t['wallet_name']) ?></td>
                <td class="text-right <?= $cls ?>"><?= $sign . number_format((int)$t['amount'], 0, ',', '.') ?></td>
                <td><?= htmlspecialchars($t['note'] ?: '-') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="5" class="text-right" style="background-color: #F1F5F9; color: #1E293B;">TỔNG THU NHẬP (+) (Loại trừ chuyển ví):</th>
            <th class="text-right income" style="background-color: #F1F5F9;">+<?= number_format($total_in, 0, ',', '.') ?> ₫</th>
            <th style="background-color: #F1F5F9;"></th>
        </tr>
        <tr>
            <th colspan="5" class="text-right" style="background-color: #F1F5F9; color: #1E293B;">TỔNG CHI TIÊU (-) (Loại trừ chuyển ví):</th>
            <th class="text-right expense" style="background-color: #F1F5F9;">-<?= number_format($total_out, 0, ',', '.') ?> ₫</th>
            <th style="background-color: #F1F5F9;"></th>
        </tr>
        <tr>
            <th colspan="5" class="text-right" style="background-color: #E2E8F0; color: #0F172A; font-weight: bold;">THẶNG DƯ TÍCH LŨY RÒNG:</th>
            <th class="text-right" style="background-color: #E2E8F0; color: <?= $net >= 0 ? '#2563EB' : '#EF4444' ?>; font-weight: bold; font-size: 15px;">
                <?= ($net >= 0 ? '+' : '') . number_format($net, 0, ',', '.') ?> ₫
            </th>
            <th style="background-color: #E2E8F0;"></th>
        </tr>
    </tfoot>
</table>

</body>
</html>
