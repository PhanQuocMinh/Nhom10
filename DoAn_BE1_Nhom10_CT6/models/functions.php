<?php
// models/functions.php - Cổng nạp tập trung các hàm nghiệp vụ dùng chung (Single Source of Truth)
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/report_functions.php';
require_once __DIR__ . '/budget_functions.php';
require_once __DIR__ . '/group_functions.php';

/**
 * Định dạng số tiền sang định dạng VND bằng số nguyên (1.000.000 ₫)
 */
function format_vnd($amount): string {
    return number_format((int)$amount, 0, ',', '.') . ' ₫';
}

/**
 * Điều hướng trang an toàn
 */
function redirect(string $url): void {
    header("Location: $url");
    exit();
}

/**
 * Kiểm tra trạng thái đăng nhập User
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Kiểm tra trạng thái đăng nhập Admin
 */
function is_admin_logged_in(): bool {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Lấy thông tin user hiện tại
 */
function get_current_user_data(): ?array {
    global $con;
    if (!is_logged_in()) return null;
    $user_id = (int)$_SESSION['user_id'];
    $stmt = $con->prepare("SELECT * FROM user_table WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * Danh sách ngân hàng Việt Nam hỗ trợ chuẩn VietQR NAPAS247
 */
function get_vietnam_banks_list(): array {
    return [
        ['bin' => '970407', 'code' => 'TCB',  'name' => 'Techcombank', 'full_name' => 'Ngân hàng Kỹ Thương Việt Nam'],
        ['bin' => '970436', 'code' => 'VCB',  'name' => 'Vietcombank', 'full_name' => 'Ngân hàng Ngoại Thương Việt Nam'],
        ['bin' => '970422', 'code' => 'MB',   'name' => 'MBBank',      'full_name' => 'Ngân hàng Quân Đội'],
        ['bin' => '970415', 'code' => 'CTG',  'name' => 'VietinBank',  'full_name' => 'Ngân hàng Công Thương Việt Nam'],
        ['bin' => '970418', 'code' => 'BIDV', 'name' => 'BIDV',        'full_name' => 'Ngân hàng Đầu tư và Phát triển Việt Nam'],
        ['bin' => '970405', 'code' => 'VBA',  'name' => 'Agribank',    'full_name' => 'Ngân hàng Nông nghiệp & PTNT Việt Nam'],
        ['bin' => '970416', 'code' => 'ACB',  'name' => 'ACB',         'full_name' => 'Ngân hàng Á Châu'],
        ['bin' => '970432', 'code' => 'VPB',  'name' => 'VPBank',      'full_name' => 'Ngân hàng Việt Nam Thịnh Vượng'],
        ['bin' => '970423', 'code' => 'TPB',  'name' => 'TPBank',      'full_name' => 'Ngân hàng Tiên Phong'],
        ['bin' => '970403', 'code' => 'STB',  'name' => 'Sacombank',   'full_name' => 'Ngân hàng Sài Gòn Thương Tín'],
        ['bin' => '970441', 'code' => 'VIB',  'name' => 'VIB',         'full_name' => 'Ngân hàng Quốc Tế'],
        ['bin' => '970448', 'code' => 'OCB',  'name' => 'OCB',         'full_name' => 'Ngân hàng Phương Đông'],
        ['bin' => '970443', 'code' => 'SHB',  'name' => 'SHB',         'full_name' => 'Ngân hàng Sài Gòn - Hà Nội'],
        ['bin' => '970437', 'code' => 'HDB',  'name' => 'HDBank',      'full_name' => 'Ngân hàng Phát triển TP.HCM'],
        ['bin' => '970431', 'code' => 'EIB',  'name' => 'Eximbank',    'full_name' => 'Ngân hàng Xuất Nhập Khẩu Việt Nam'],
        ['bin' => '970426', 'code' => 'MSB',  'name' => 'MSB',         'full_name' => 'Ngân hàng Hàng Hải'],
        ['bin' => '970428', 'code' => 'NAB',  'name' => 'Nam A Bank',  'full_name' => 'Ngân hàng Nam Á'],
        ['bin' => '970454', 'code' => 'BVB',  'name' => 'BVBank',      'full_name' => 'Ngân hàng Bản Việt'],
        ['bin' => '546034', 'code' => 'TIMO', 'name' => 'Timo',        'full_name' => 'Ngân hàng số Timo by BVBank']
    ];
}

/**
 * Tra cứu thông tin ngân hàng theo mã BIN
 */
function get_bank_by_bin(string $bin): array {
    foreach (get_vietnam_banks_list() as $b) {
        if ($b['bin'] === $bin) return $b;
    }
    return [
        'bin'       => $bin,
        'code'      => 'BANK',
        'name'      => 'Ngân hàng',
        'full_name' => 'Tài khoản ngân hàng'
    ];
}

/**
 * Sinh chuỗi ảnh mã QR chuẩn NAPAS247 VietQR (số tiền int VND)
 */
function generate_vietqr_url($bank_bin, $account_no, $amount = 0, $note = '', $account_name = ''): string {
    $bank_bin = !empty($bank_bin) ? $bank_bin : '970407';
    $account_no = !empty($account_no) ? $account_no : '19036582910012';
    $amount_int = max(0, (int)$amount);
    $encoded_note = urlencode($note ?: 'THANH TOAN');
    $encoded_name = urlencode($account_name ?: 'NGUYEN VAN A');

    if ($amount_int > 0) {
        return "https://img.vietqr.io/image/{$bank_bin}-{$account_no}-compact2.png?amount={$amount_int}&addInfo={$encoded_note}&accountName={$encoded_name}";
    }
    return "https://img.vietqr.io/image/{$bank_bin}-{$account_no}-compact2.png?addInfo={$encoded_note}&accountName={$encoded_name}";
}

/**
 * Lấy mã QR mặc định của một người dùng (Ưu tiên bảng user_qr_codes, fallback sang user_table)
 * Trả về has_qr = false nếu thành viên mới chưa từng cài đặt thông tin ngân hàng/QR
 */
function get_user_default_qr(int $user_id, int $amount = 0, string $note = '', string $prefix = ''): array {
    global $con;

    $stmt = $con->prepare("SELECT * FROM user_qr_codes WHERE user_id = ? ORDER BY is_default DESC, qr_id DESC LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $qr = $stmt->get_result()->fetch_assoc();

    if ($qr) {
        if ($qr['qr_source'] === 'UPLOAD' && !empty($qr['qr_image_path'])) {
            return [
                'has_qr'       => true,
                'qr_source'    => 'UPLOAD',
                'qr_label'     => $qr['qr_label'],
                'bank_bin'     => $qr['bank_bin'] ?? '',
                'bank_name'    => $qr['bank_name'] ?: 'Mã QR Tải Lên',
                'account_no'   => $qr['account_no'] ?: 'Theo ảnh QR',
                'account_name' => $qr['account_name'] ?: $qr['qr_label'],
                'qr_url'       => $prefix . 'users/qr_images/' . $qr['qr_image_path'],
            ];
        }
        if (!empty($qr['account_no'])) {
            $use_amount = ($amount > 0) ? $amount : (int)$qr['default_amount'];
            $use_note = $note !== '' ? $note : ($qr['default_note'] ?: 'THANH TOAN');
            return [
                'has_qr'       => true,
                'qr_source'    => 'VIETQR',
                'qr_label'     => $qr['qr_label'],
                'bank_bin'     => $qr['bank_bin'] ?: '970407',
                'bank_name'    => $qr['bank_name'] ?: 'Techcombank',
                'account_no'   => $qr['account_no'],
                'account_name' => $qr['account_name'] ?: 'CHU TAI KHOAN',
                'qr_url'       => generate_vietqr_url($qr['bank_bin'], $qr['account_no'], $use_amount, $use_note, $qr['account_name']),
            ];
        }
    }

    $u_stmt = $con->prepare("SELECT username, bank_bin, bank_name, bank_account_no, bank_account_name FROM user_table WHERE user_id = ?");
    $u_stmt->bind_param("i", $user_id);
    $u_stmt->execute();
    $u = $u_stmt->get_result()->fetch_assoc();

    if ($u && !empty($u['bank_account_no'])) {
        $acc_name = !empty($u['bank_account_name']) ? $u['bank_account_name'] : $u['username'];
        return [
            'has_qr'       => true,
            'qr_source'    => 'VIETQR',
            'qr_label'     => ($u['bank_name'] ?: 'Ngân hàng') . ' - Cá nhân',
            'bank_bin'     => $u['bank_bin'] ?: '970407',
            'bank_name'    => $u['bank_name'] ?: 'Techcombank',
            'account_no'   => $u['bank_account_no'],
            'account_name' => $acc_name,
            'qr_url'       => generate_vietqr_url($u['bank_bin'], $u['bank_account_no'], $amount, $note, $acc_name),
        ];
    }

    return [
        'has_qr'       => false,
        'qr_source'    => 'NONE',
        'qr_label'     => 'Chưa thiết lập',
        'bank_bin'     => '',
        'bank_name'    => '',
        'account_no'   => '',
        'account_name' => $u['username'] ?? '',
        'qr_url'       => '',
    ];
}

/**
 * Đồng bộ mã QR mặc định vào user_table
 */
function sync_default_qr_to_user(int $user_id, ?string $bank_bin, ?string $bank_name, ?string $account_no, ?string $account_name): void {
    global $con;
    $stmt = $con->prepare("UPDATE user_table SET bank_bin = ?, bank_name = ?, bank_account_no = ?, bank_account_name = ? WHERE user_id = ?");
    $stmt->bind_param("ssssi", $bank_bin, $bank_name, $account_no, $account_name, $user_id);
    $stmt->execute();
}
?>
