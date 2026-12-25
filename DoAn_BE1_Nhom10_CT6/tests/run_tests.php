<?php
// tests/run_tests.php - Automated Test Suite for Personal Finance Tracker
require_once __DIR__ . '/../models/connect.php';
require_once __DIR__ . '/../models/functions.php';

echo "====================================================================\n";
echo "    PERSONAL FINANCE TRACKER - AUTOMATED TEST SUITE (PHP 8.2)      \n";
echo "====================================================================\n\n";

$total_tests = 0;
$passed_tests = 0;
$failed_tests = 0;

function assert_test($description, $condition) {
    global $total_tests, $passed_tests, $failed_tests;
    $total_tests++;
    if ($condition) {
        $passed_tests++;
        echo "  [PASS] $description\n";
    } else {
        $failed_tests++;
        echo "  [FAIL] $description\n";
    }
}

// ---------------------------------------------------------
// SUITE 1: DATABASE & CHARSET
// ---------------------------------------------------------
echo "[SUITE 1] Database Connection & Encoding\n";
assert_test("Database connection is open and active", $con && !$con->connect_error);
$charset = $con->character_set_name();
assert_test("Database charset is utf8mb4 (Actual: $charset)", $charset === 'utf8mb4');

// ---------------------------------------------------------
// SUITE 2: PASSWORD SECURITY & BCRYPT
// ---------------------------------------------------------
echo "\n[SUITE 2] Password Hashing & Authentication\n";
$pwd = 'TestPassword@123';
$hash = password_hash($pwd, PASSWORD_BCRYPT);
assert_test("password_hash generates standard bcrypt prefix $2y$", strpos($hash, '$2y$') === 0);
assert_test("password_verify returns TRUE for correct password", password_verify($pwd, $hash));
assert_test("password_verify returns FALSE for incorrect password", !password_verify('WrongPassword', $hash));

// ---------------------------------------------------------
// SUITE 3: CURRENCY FORMATTING (VND)
// ---------------------------------------------------------
echo "\n[SUITE 3] Currency Formatting (format_vnd)\n";
assert_test("format_vnd(1000000) produces '1.000.000 ₫'", format_vnd(1000000) === '1.000.000 ₫');
assert_test("format_vnd(0) produces '0 ₫'", format_vnd(0) === '0 ₫');
assert_test("format_vnd(5432100) produces '5.432.100 ₫'", format_vnd(5432100) === '5.432.100 ₫');

// ---------------------------------------------------------
// SUITE 4: BUDGET ALERT ENGINE (THRESHOLD CALCULATION)
// ---------------------------------------------------------
echo "\n[SUITE 4] Budget Alert Engine\n";
// Kiểm tra user 1 danh mục 1 tháng 11/2026 (Ăn uống: limit 1.200.000, đã chi 1.410.000 -> ĐỎ)
$b_alert = check_budget_threshold(1, 1, 11, 2026);
assert_test("Budget alert returns structured array", is_array($b_alert));
assert_test("Budget alert identifies correct category name", isset($b_alert['category_name']) && $b_alert['category_name'] === 'Ăn uống');
assert_test("Budget percentage calculation >= 80%", isset($b_alert['percentage']) && $b_alert['percentage'] >= 80);
assert_test("Budget alert level is YELLOW or RED", in_array($b_alert['alert_level'] ?? '', ['YELLOW', 'RED']));

// ---------------------------------------------------------
// SUITE 5: GREEDY DEBT SIMPLIFICATION ALGORITHM
// ---------------------------------------------------------
echo "\n[SUITE 5] Greedy Debt Simplification Algorithm\n";
$debt_res = solve_greedy_debt(1);
assert_test("Greedy solver returns member balances array", is_array($debt_res['member_balances']));
assert_test("Greedy solver returns proposed settlements array", is_array($debt_res['proposed_settlements']));

// Tổng số dư ròng trong nhóm phải bằng đúng 0 (định luật bảo toàn tiền tệ)
$net_sum = 0;
foreach ($debt_res['member_balances'] as $mb) {
    $net_sum += $mb['net_balance'];
}
assert_test("Conservation of money: sum of all net balances is 0 (Actual sum: " . round($net_sum, 2) . ")", abs($net_sum) < 1.0);

// Số lượng giao dịch đề xuất phải <= N - 1
$num_members = count($debt_res['member_balances']);
$max_allowed_tx = max(0, $num_members - 1);
$actual_tx = count($debt_res['proposed_settlements']);
assert_test("Greedy optimization: transfers ($actual_tx) <= N - 1 ($max_allowed_tx)", $actual_tx <= $max_allowed_tx);

// ---------------------------------------------------------
// SUITE 6: VIETQR GENERATOR
// ---------------------------------------------------------
echo "\n[SUITE 6] VietQR NAPAS247 Generator\n";
$qr_url = generate_vietqr_url('970407', '19036582910012', 250000, 'DOANBE1 TEST', 'NGUYEN VAN A');
assert_test("VietQR URL starts with official img.vietqr.io domain", strpos($qr_url, 'https://img.vietqr.io/image/') === 0);
assert_test("VietQR URL contains bank bin 970407", strpos($qr_url, '970407') !== false);
assert_test("VietQR URL contains correct amount parameter amount=250000", strpos($qr_url, 'amount=250000') !== false);

// ---------------------------------------------------------
// SUITE 7: HABIT ANALYSIS (50/30/20 RULE)
// ---------------------------------------------------------
echo "\n[SUITE 7] Financial Habit Analysis (50/30/20 Rule)\n";
$habit = get_habit_analysis(1);
assert_test("Habit analysis returns top 3 categories array", is_array($habit['top_categories']) && count($habit['top_categories']) <= 3);
assert_test("Habit analysis calculates daily average expenditure", is_numeric($habit['daily_avg']) && $habit['daily_avg'] >= 0);
assert_test("Habit analysis contains 50/30/20 rule breakdown", isset($habit['rule_50_30_20']['needs_pct']) && isset($habit['rule_50_30_20']['wants_pct']));
assert_test("Habit analysis provides personalized financial advice string", !empty($habit['rule_50_30_20']['advice']));

// ---------------------------------------------------------
// SUITE 8: CHART.JS DATASETS
// ---------------------------------------------------------
echo "\n[SUITE 8] Chart.js Analytics Datasets\n";
$charts = get_charts_data(1);
assert_test("Chart data contains Donut dataset (labels, data, colors)", isset($charts['donut']['labels']) && isset($charts['donut']['data']));
assert_test("Chart data contains 6-month Bar dataset (income, expense)", count($charts['bar']['labels']) === 6 && count($charts['bar']['income']) === 6);
assert_test("Chart data contains 14-day Line trend dataset", count($charts['line']['labels']) === 14 && count($charts['line']['data']) === 14);

// ---------------------------------------------------------
// SUITE 9: USER STATUS & RBAC (BLOCK / ACTIVE)
// ---------------------------------------------------------
echo "\n[SUITE 9] RBAC & Middleware Enforcement\n";
$u1 = $con->query("SELECT user_status FROM user_table WHERE user_id = 1")->fetch_assoc();
assert_test("User 1 initial state is 'active'", $u1['user_status'] === 'active');

$adm = $con->query("SELECT admin_email FROM admin_table WHERE admin_id = 1")->fetch_assoc();
assert_test("Admin record exists in admin_table", $adm && $adm['admin_email'] === 'admin@gmail.com');

// ---------------------------------------------------------
// SUITE 10: VIETNAMESE ENCODING INTEGRITY (NO CORRUPTED ??)
// ---------------------------------------------------------
echo "\n[SUITE 10] Vietnamese Diacritics & UTF-8 Integrity\n";
$u1 = $con->query("SELECT username FROM user_table WHERE user_id = 1")->fetch_assoc();
assert_test("User 1 name is 'Phan Quốc Minh (Trưởng nhóm)' without ??", $u1['username'] === 'Phan Quốc Minh (Trưởng nhóm)');
$u2 = $con->query("SELECT username FROM user_table WHERE user_id = 2")->fetch_assoc();
assert_test("User 2 name is 'Chu Văn Chiến (Thành viên)' without ??", $u2['username'] === 'Chu Văn Chiến (Thành viên)');
$u3 = $con->query("SELECT username FROM user_table WHERE user_id = 3")->fetch_assoc();
assert_test("User 3 name is 'Lê Hoàng C (Thành viên C)' without ??", $u3['username'] === 'Lê Hoàng C (Thành viên C)');
$c1 = $con->query("SELECT category_name FROM categories WHERE category_id = 1")->fetch_assoc();
assert_test("Category 1 is 'Ăn uống' with proper diacritics", $c1['category_name'] === 'Ăn uống');
$g1 = $con->query("SELECT group_name FROM groups_table WHERE group_id = 1")->fetch_assoc();
assert_test("Group 1 is 'Chuyến Du Lịch Đà Lạt 2026'", $g1['group_name'] === 'Chuyến Du Lịch Đà Lạt 2026');
$corrupt_tx = $con->query("SELECT COUNT(*) AS cnt FROM transactions WHERE note LIKE '%??%' OR note LIKE '%¾%'")->fetch_assoc()['cnt'];
assert_test("No corrupted font notes exist in transactions table", (int)$corrupt_tx === 0);

// ---------------------------------------------------------
// SUITE 11: NOTIFICATION SYSTEM & AVATAR PROFILE
// ---------------------------------------------------------
echo "\n[SUITE 11] Notification Actions & Avatar Profile\n";
// 1. Kiểm tra cột target_url trong notifications
$noti_col = $con->query("SHOW COLUMNS FROM notifications LIKE 'target_url'");
assert_test("Notifications table has 'target_url' column", $noti_col->num_rows > 0);

// 2. Kiểm tra thông báo có target_url hợp lệ
$n1 = $con->query("SELECT target_url, is_read FROM notifications WHERE notification_id = 1")->fetch_assoc();
assert_test("Notification 1 links to 'budgets.php'", $n1['target_url'] === 'budgets.php');

// 3. Đếm số thông báo chưa đọc của User 1
$unread_q = $con->query("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = 1 AND is_read = 0");
$unread_cnt = (int)$unread_q->fetch_assoc()['cnt'];
assert_test("User 1 has unread notifications count >= 1", $unread_cnt >= 1);

// 4. Thư mục lưu avatar users/user_images tồn tại và có quyền ghi
$avatar_dir = __DIR__ . '/../users/user_images';
assert_test("Avatar directory 'users/user_images' exists and is writable", is_dir($avatar_dir) && is_writable($avatar_dir));

// 5. Kiểm tra user_table có trường user_image
$u1_img = $con->query("SELECT user_image FROM user_table WHERE user_id = 1")->fetch_assoc();
assert_test("User 1 has user_image column populated", !empty($u1_img['user_image']));

// ---------------------------------------------------------
// SUITE 12: FINANCIAL ASSISTANT CHATBOT WIDGET
// ---------------------------------------------------------
echo "\n[SUITE 12] Financial Assistant Chatbot Widget\n";
$chatbot_file = __DIR__ . '/../includes/chatbot.php';
$footer_file = __DIR__ . '/../includes/footer.php';

assert_test("Chatbot widget file 'includes/chatbot.php' exists", file_exists($chatbot_file));
$footer_content = file_get_contents($footer_file);
assert_test("Footer includes 'chatbot.php' cleanly", strpos($footer_content, 'chatbot.php') !== false);

$chatbot_content = file_get_contents($chatbot_file);
assert_test("Chatbot contains floating container and toggle button", strpos($chatbot_content, 'pf-chatbot-container') !== false && strpos($chatbot_content, 'pf-chatbot-toggle') !== false);
assert_test("Chatbot contains disclaimer (no external AI / guide only)", strpos($chatbot_content, 'Không kết nối AI') !== false);
assert_test("Chatbot has XSS protection function escapeHtml", strpos($chatbot_content, 'escapeHtml') !== false);
assert_test("Chatbot has all 5 required suggestion questions", 
    strpos($chatbot_content, 'Làm thế nào để thêm giao dịch?') !== false &&
    strpos($chatbot_content, 'Cách tạo ngân sách tháng?') !== false &&
    strpos($chatbot_content, 'Làm sao chuyển tiền giữa các ví?') !== false &&
    strpos($chatbot_content, 'Cách chia chi phí trong nhóm?') !== false &&
    strpos($chatbot_content, 'Tôi xem báo cáo thu chi ở đâu?') !== false
);
assert_test("Chatbot v2 supports accent-insensitive matching & QR guide",
    strpos($chatbot_content, 'normalizeText') !== false &&
    strpos($chatbot_content, 'qr_codes.php') !== false &&
    strpos($chatbot_content, 'pf_chatbot_history_v2') !== false
);
assert_test("Chatbot contains no raw LaTeX arrow artifacts", strpos($chatbot_content, '\\rightarrow') === false);

// ---------------------------------------------------------
// SUITE 13: TRANSACTION MULTI-CRITERIA FILTER ENGINE & TRANSFER EXCLUSION
// ---------------------------------------------------------
echo "\n[SUITE 13] Transaction Multi-Criteria Filter Engine\n";
$cur_from = '2026-12-01';
$cur_to   = '2026-12-31';
// 1. Kiểm tra filter mặc định ALL
$f_all = get_transactions_filtered(1, ['from_date' => $cur_from, 'to_date' => $cur_to], 50, 0);
assert_test("Filter default ALL returns records > 0", $f_all['total_count'] > 0);

// 2. Lọc theo Loại Khoản Thu (+)
$f_inc = get_transactions_filtered(1, ['from_date' => $cur_from, 'to_date' => $cur_to, 'type' => 'INCOME'], 50, 0);
assert_test("Filter type=INCOME returns income records > 0", $f_inc['total_count'] > 0 && $f_inc['sum_income'] > 0 && $f_inc['sum_expense'] === 0);

// 3. Lọc theo Loại Khoản Chi (-)
$f_exp = get_transactions_filtered(1, ['from_date' => $cur_from, 'to_date' => $cur_to, 'type' => 'EXPENSE'], 50, 0);
assert_test("Filter type=EXPENSE returns expense records > 0", $f_exp['total_count'] > 0 && $f_exp['sum_expense'] > 0 && $f_exp['sum_income'] === 0);

// 4. Lọc theo Ví cụ thể (wallet_id = 1)
$f_w1 = get_transactions_filtered(1, ['from_date' => $cur_from, 'to_date' => $cur_to, 'wallet_id' => 1], 50, 0);
assert_test("Filter wallet_id=1 returns records for wallet 1", $f_w1['total_count'] > 0);

// 5. Lọc theo Danh mục cụ thể (category_id = 1)
$f_c1 = get_transactions_filtered(1, ['from_date' => $cur_from, 'to_date' => $cur_to, 'category_id' => 1], 50, 0);
assert_test("Filter category_id=1 returns category 1 transactions", $f_c1['total_count'] > 0);

// 6. Chuyển ví (TRANSFER) hiển thị khi ALL nhưng bị loại trừ khỏi tổng thu/chi
$f_trf = get_transactions_filtered(1, ['from_date' => $cur_from, 'to_date' => $cur_to, 'type' => 'TRANSFER'], 50, 0);
assert_test("TRANSFER excluded from sum_income & sum_expense in filter totals", $f_trf['total_count'] > 0 && $f_trf['sum_income'] === 0 && $f_trf['sum_expense'] === 0);

// ---------------------------------------------------------
// SUITE 14: BANKING INTEGRATION & DYNAMIC VIETQR
// ---------------------------------------------------------
echo "\n[SUITE 14] Banking Integration & Dynamic VietQR\n";
$banks = get_vietnam_banks_list();
assert_test("Bank list provides 15+ Vietnamese banks", count($banks) >= 15);
$tcb = get_bank_by_bin('970407');
assert_test("Lookup bin 970407 identifies Techcombank", $tcb['name'] === 'Techcombank');
$u1_bank = $con->query("SELECT bank_bin, bank_name, bank_account_no, bank_account_name FROM user_table WHERE user_id = 1")->fetch_assoc();
assert_test("User 1 has configured bank details in database", !empty($u1_bank['bank_bin']) && !empty($u1_bank['bank_account_no']));
$static_qr = generate_vietqr_url($u1_bank['bank_bin'], $u1_bank['bank_account_no'], 0, 'THANH TOAN', $u1_bank['bank_account_name']);
assert_test("Static VietQR generated without amount parameter", strpos($static_qr, 'amount=') === false && strpos($static_qr, $u1_bank['bank_account_no']) !== false);

// ---------------------------------------------------------
// SUITE 15: DEDICATED QR CODE MANAGEMENT & NEW USER SUPPORT
// ---------------------------------------------------------
echo "\n[SUITE 15] Dedicated QR Code Management & New User Flow\n";
assert_test("Dedicated page 'qr_codes.php' exists", file_exists(__DIR__ . '/../qr_codes.php'));
$qr_tbl = $con->query("SHOW TABLES LIKE 'user_qr_codes'");
assert_test("Table 'user_qr_codes' exists in database", $qr_tbl && $qr_tbl->num_rows > 0);
$qr_dir = __DIR__ . '/../users/qr_images';
assert_test("QR upload directory 'users/qr_images' exists and is writable", is_dir($qr_dir) && is_writable($qr_dir));
$u1_qr = get_user_default_qr(1, 50000, 'TEST');
assert_test("get_user_default_qr(1) returns active VietQR URL", $u1_qr['has_qr'] === true && strpos($u1_qr['qr_url'], $u1_bank['bank_account_no']) !== false);
$nonexist_qr = get_user_default_qr(999999);
assert_test("get_user_default_qr for unconfigured/new user returns has_qr=false", $nonexist_qr['has_qr'] === false && $nonexist_qr['qr_source'] === 'NONE');
$navbar_code = file_get_contents(__DIR__ . '/../includes/navbar.php');
assert_test("Navbar links to dedicated 'qr_codes.php' feature", strpos($navbar_code, 'qr_codes.php') !== false);

// =========================================================
// BỘ KIỂM THỬ NGHIỆP VỤ CHI TIẾT (14 KỊCH BẢN BẮT BUỘC)
// =========================================================

// ---------------------------------------------------------
// SUITE 16 (KB #1): CHIA ĐỀU 100.000 CHO 3 NGƯỜI
// ---------------------------------------------------------
echo "\n[SUITE 16] Scenario #1: Split 100.000 EQUAL for 3 members\n";
$s1 = split_expense_amounts(100000, 'EQUAL', 2, [1, 2, 3]);
$s1_sum = array_sum(array_column($s1['splits'], 'amount'));
assert_test("Total split of 100.000 equals exactly 100000", $s1_sum === 100000);
assert_test("Payer (user 2) receives remainder 1đ -> 33334", $s1['splits'][2]['amount'] === 33334 && $s1['remainder'] === 1 && $s1['remainder_user_id'] === 2);
assert_test("Other members receive base 33333", $s1['splits'][1]['amount'] === 33333 && $s1['splits'][3]['amount'] === 33333);

// ---------------------------------------------------------
// SUITE 17 (KB #2): CHIA ĐỀU 1.000.000 CHO 7 NGƯỜI & PAYER KHÔNG THUỘC NHÓM CHIA
// ---------------------------------------------------------
echo "\n[SUITE 17] Scenario #2: Split 1.000.000 EQUAL for 7 & Payer Excluded\n";
$m7 = [10, 11, 12, 13, 14, 15, 16];
$s2 = split_expense_amounts(1000000, 'EQUAL', 13, $m7);
$s2_sum = array_sum(array_column($s2['splits'], 'amount'));
// 1000000 = 7 * 142857 + 1
assert_test("Total split of 1.000.000 / 7 equals 1000000", $s2_sum === 1000000 && $s2['remainder'] === 1);
assert_test("Payer (13) gets remainder 1đ -> 142858, others 142857", $s2['splits'][13]['amount'] === 142858 && $s2['splits'][10]['amount'] === 142857);

// Payer (99) không nằm trong danh sách chia [20, 30, 40] -> dư dồn cho user_id nhỏ nhất (20)
$s2b = split_expense_amounts(100000, 'EQUAL', 99, [40, 20, 30]);
assert_test("Payer excluded: remainder 1đ goes to lowest user_id (20 -> 33334)", $s2b['remainder_user_id'] === 20 && $s2b['splits'][20]['amount'] === 33334 && $s2b['splits'][30]['amount'] === 33333 && $s2b['splits'][40]['amount'] === 33333);

// ---------------------------------------------------------
// SUITE 18 (KB #3): CHIA % 50/30/20 CHO 999.999 & 33.33/33.33/33.34; TỪ CHỐI != 100%
// ---------------------------------------------------------
echo "\n[SUITE 18] Scenario #3: PERCENTAGE Split & Remainder & Rejection\n";
$s3a = split_expense_amounts(999999, 'PERCENTAGE', 2, [1, 2, 3], [1 => 50, 2 => 30, 3 => 20]);
$s3a_sum = array_sum(array_column($s3a['splits'], 'amount'));
assert_test("50/30/20 of 999.999 sums strictly to 999999", $s3a_sum === 999999);
// floor(999999*0.5)=499999, floor(299999.7)=299999, floor(199999.8)=199999 => sum=999997, rem=2 -> payer 2 gets +2 = 300001
assert_test("Rounding remainder (2đ) assigned to payer (user 2 -> 300001)", $s3a['splits'][2]['amount'] === 300001 && $s3a['splits'][1]['amount'] === 499999);

$s3b = split_expense_amounts(100000, 'PERCENTAGE', 1, [1, 2, 3], [1 => 33.33, 2 => 33.33, 3 => 33.34]);
assert_test("33.33/33.33/33.34 of 100.000 sums strictly to 100000", array_sum(array_column($s3b['splits'], 'amount')) === 100000);

$pct_rejected = false;
try {
    split_expense_amounts(100000, 'PERCENTAGE', 1, [1, 2, 3], [1 => 50, 2 => 30, 3 => 10]);
} catch (InvalidArgumentException $e) {
    $pct_rejected = strpos($e->getMessage(), '100%') !== false;
}
assert_test("PERCENTAGE sum != 100% (90%) throws InvalidArgumentException", $pct_rejected);

// ---------------------------------------------------------
// SUITE 19 (KB #4): CHIA EXACT SAI TỔNG BỊ TỪ CHỐI KÈM THIẾU/THỪA
// ---------------------------------------------------------
echo "\n[SUITE 19] Scenario #4: EXACT Split Mismatch Detection\n";
$short_msg = '';
try {
    split_expense_amounts(500000, 'EXACT', 1, [1, 2], [1 => 200000, 2 => 250000]);
} catch (InvalidArgumentException $e) {
    $short_msg = $e->getMessage();
}
assert_test("EXACT short by 50.000 rejected with THIẾU & 50.000", strpos($short_msg, 'THIẾU') !== false && strpos($short_msg, '50.000') !== false);

$over_msg = '';
try {
    split_expense_amounts(500000, 'EXACT', 1, [1, 2], [1 => 300000, 2 => 280000]);
} catch (InvalidArgumentException $e) {
    $over_msg = $e->getMessage();
}
assert_test("EXACT excess by 80.000 rejected with THỪA & 80.000", strpos($over_msg, 'THỪA') !== false && strpos($over_msg, '80.000') !== false);

// =========================================================
// TẠO SANDBOX DB TẠM CHO SUITE 20-28 & CLEANUP CUỐI TEST
// =========================================================
$tmp_uids = [];
$tmp_gid = 0;
try {
    // Tạo 4 user tạm A, B, C, D kèm ví tiền và ngân sách sandbox
    $sandbox_pass = password_hash('Sandbox@123', PASSWORD_BCRYPT);
    $labels = ['TestUserA', 'TestUserB', 'TestUserC', 'TestUserD'];
    foreach ($labels as $idx => $uname) {
        $email = 'sandbox_' . ($idx + 1) . '_' . uniqid() . '@test.local';
        $u_ins = $con->prepare("INSERT INTO user_table (username, user_email, user_password, user_status) VALUES (?, ?, ?, 'active')");
        $u_ins->bind_param("sss", $uname, $email, $sandbox_pass);
        $u_ins->execute();
        $tmp_uids[] = (int)$con->insert_id;
    }
    [$uidA, $uidB, $uidC, $uidD] = $tmp_uids;

    // Tạo 2 ví cho A (ví 1: 2.000.000, ví 2: 500.000) và 1 ví cho D (500.000)
    $w_ins = $con->prepare("INSERT INTO wallets (user_id, wallet_name, wallet_type, balance, initial_balance, is_default) VALUES (?, ?, ?, ?, ?, ?)");
    $w_name1 = 'Ví Test 1'; $wt1 = 'CASH'; $wb1 = 2000000; $def1 = 1;
    $w_ins->bind_param("issiii", $uidA, $w_name1, $wt1, $wb1, $wb1, $def1);
    $w_ins->execute();
    $widA1 = (int)$con->insert_id;

    $w_name2 = 'Ví Test 2'; $wt2 = 'BANK'; $wb2 = 500000; $def0 = 0;
    $w_ins->bind_param("issiii", $uidA, $w_name2, $wt2, $wb2, $wb2, $def0);
    $w_ins->execute();
    $widA2 = (int)$con->insert_id;

    $w_nameD = 'Ví D'; $wtD = 'CASH'; $wbD = 500000;
    $w_ins->bind_param("issiii", $uidD, $w_nameD, $wtD, $wbD, $wbD, $def1);
    $w_ins->execute();
    $widD = (int)$con->insert_id;

    // Tạo nhóm tạm
    $inv_code = 'GRP-TST' . random_int(100, 999);
    $g_ins = $con->prepare("INSERT INTO groups_table (group_name, invite_code, created_by) VALUES ('Nhóm Sandbox Test', ?, ?)");
    $g_ins->bind_param("si", $inv_code, $uidA);
    $g_ins->execute();
    $tmp_gid = (int)$con->insert_id;

    $past_joined = '2026-01-01 00:00:00';
    $gm_ins = $con->prepare("INSERT INTO group_members (group_id, user_id, role, joined_at) VALUES (?, ?, ?, ?)");
    foreach ($tmp_uids as $idx => $u) {
        $role = ($idx === 0) ? 'LEADER' : 'MEMBER';
        $gm_ins->bind_param("iiss", $tmp_gid, $u, $role, $past_joined);
        $gm_ins->execute();
    }

    // ---------------------------------------------------------
    // SUITE 20 (KB #5): 5 KHOẢN CHI, 4 NGƯỜI, ĐA DẠNG KIỂU CHIA -> NET = 0
    // ---------------------------------------------------------
    echo "\n[SUITE 20] Scenario #5: 5 Expenses, 4 Members, Mixed Splits -> Sum Net = 0\n";
    // Thiết kế để sau 5 khoản chi: A +300.000, B +100.000, C -150.000, D -250.000
    // 1. A trả 400.000 chia đều 4 người (100k/người) -> A:+300k, B:-100k, C:-100k, D:-100k
    $e1 = create_group_expense($tmp_gid, $uidA, $uidA, 400000, 'Chi 1 EQUAL', 'EQUAL', '2026-12-05', [$uidA, $uidB, $uidC, $uidD]);
    // 2. B trả 200.000 chia % (A:0? không, chọn B,C 50/50 -> B:+100k, C:-100k)
    $e2 = create_group_expense($tmp_gid, $uidB, $uidB, 200000, 'Chi 2 PCT', 'PERCENTAGE', '2026-12-05', [$uidB, $uidC], [$uidB => 50, $uidC => 50]);
    // 3. B trả 200.000 chia EXACT (B:100k, D:100k) -> B:+100k, D:-100k
    $e3 = create_group_expense($tmp_gid, $uidB, $uidB, 200000, 'Chi 3 EXACT', 'EXACT', '2026-12-06', [$uidB, $uidD], [$uidB => 100000, $uidD => 100000]);
    // 4. A trả 150.000 chia EXACT (A:150k, không đổi net) -> đổi: A trả 100k cho A:50k, C:50k -> A:+50k, C:-50k
    $e4 = create_group_expense($tmp_gid, $uidA, $uidA, 100000, 'Chi 4 EXACT', 'EXACT', '2026-12-06', [$uidA, $uidC], [$uidA => 50000, $uidC => 50000]);
    // 5. C trả 100.000 cho A:50k, D:50k -> C:+100k, A:-50k, D:-50k
    // Tổng sau 5 khoản chi:
    // A: +300k + 50k - 50k = +300.000
    // B: -100k + 100k + 100k = +100.000
    // C: -100k - 100k - 50k + 100k = -150.000
    // D: -100k - 100k - 50k = -250.000
    $e5 = create_group_expense($tmp_gid, $uidC, $uidC, 100000, 'Chi 5 EQUAL', 'EQUAL', '2026-12-07', [$uidA, $uidD]);

    $bal5 = calculate_group_balances($tmp_gid);
    assert_test("Sum Net across 4 members is 0", $bal5['is_invariant_valid'] === true && $bal5['sum_net'] === 0);
    assert_test("Exact Net values match A:+300k B:+100k C:-150k D:-250k",
        $bal5['net_map'][$uidA] === 300000 &&
        $bal5['net_map'][$uidB] === 100000 &&
        $bal5['net_map'][$uidC] === -150000 &&
        $bal5['net_map'][$uidD] === -250000
    );

    // ---------------------------------------------------------
    // SUITE 21 (KB #6): GREEDY TỐI ƯU CÔNG NỢ A+300K, B+100K, C-150K, D-250K
    // ---------------------------------------------------------
    echo "\n[SUITE 21] Scenario #6: Greedy Debt Optimization & Determinism\n";
    $g1 = solve_greedy_debt($tmp_gid);
    $g2 = solve_greedy_debt($tmp_gid);
    assert_test("Greedy produces exactly 3 transfers", count($g1['proposed_settlements']) === 3);
    assert_test("Greedy transfer #1: D pays A 250.000",
        $g1['proposed_settlements'][0]['from_user']['user_id'] == $uidD &&
        $g1['proposed_settlements'][0]['to_user']['user_id'] == $uidA &&
        $g1['proposed_settlements'][0]['amount'] === 250000
    );
    assert_test("Greedy repeated runs produce identical deterministic result", $g1['proposed_settlements'] === $g2['proposed_settlements']);

    // Thực hiện giả lập toàn bộ đề xuất Greedy trên net_map -> tất cả về 0
    $sim_net = $bal5['net_map'];
    foreach ($g1['proposed_settlements'] as $prop) {
        $sim_net[(int)$prop['from_user']['user_id']] += $prop['amount'];
        $sim_net[(int)$prop['to_user']['user_id']] -= $prop['amount'];
    }
    $all_zero = empty(array_filter($sim_net, fn($v) => $v !== 0));
    assert_test("After applying all Greedy proposals, every member Net becomes 0", $all_zero);

    // ---------------------------------------------------------
    // SUITE 22 (KB #7): QUYẾT TOÁN MỘT PHẦN 100.000 & TỪ CHỐI TRẢ VƯỢT NỢ
    // ---------------------------------------------------------
    echo "\n[SUITE 22] Scenario #7: Partial Settlement 100.000 & Over-Debt Rejection\n";
    // Thử D trả vượt nợ (300.000 > 250.000) -> bị từ chối
    $over_settle_rejected = false;
    try {
        create_settlement($tmp_gid, $uidD, $uidD, $uidA, 300000, 'CASH', 'Overpay test');
    } catch (InvalidArgumentException $e) {
        $over_settle_rejected = true;
    }
    assert_test("Settlement exceeding debtor's net debt (300k > 250k) is rejected", $over_settle_rejected);

    // D trả 1 phần 100.000 cho A -> PENDING -> A xác nhận -> COMPLETED
    $sid1 = create_settlement($tmp_gid, $uidD, $uidD, $uidA, 100000, 'CASH', 'Partial 100k');
    confirm_settlement($tmp_gid, $sid1, $uidA, 0);
    $bal_after_part = calculate_group_balances($tmp_gid);
    assert_test("After 100k partial settlement, D net=-150k, A net=+200k, sum=0",
        $bal_after_part['net_map'][$uidD] === -150000 &&
        $bal_after_part['net_map'][$uidA] === 200000 &&
        $bal_after_part['is_invariant_valid']
    );
    $g_after_part = solve_greedy_debt($tmp_gid);
    assert_test("Greedy recalculates total remaining debt = 300.000 (150k + 150k)",
        array_sum(array_column($g_after_part['proposed_settlements'], 'amount')) === 300000
    );

    // Dọn settlement test trước khi test sửa/xóa
    $con->query("DELETE FROM settlements WHERE group_id = $tmp_gid");

    // ---------------------------------------------------------
    // SUITE 23 (KB #8): SỬA & XÓA KHOẢN CHI NHÓM + ĐỒNG BỘ CÁ NHÂN
    // ---------------------------------------------------------
    echo "\n[SUITE 23] Scenario #8: Edit & Delete Group Expense + Personal Sync\n";
    // Tạo khoản chi mới có tick record_personal cho ví A1 (2.000.000), category 1
    $e_sync = create_group_expense($tmp_gid, $uidA, $uidA, 300000, 'Ăn lẩu sync test', 'EQUAL', '2026-12-08', [$uidA, $uidB, $uidC], [], true, $widA1, 1);
    $tx_sync_row = $con->query("SELECT amount FROM transactions WHERE group_expense_id = $e_sync")->fetch_assoc();
    $wA1_after_add = (int)$con->query("SELECT balance FROM wallets WHERE wallet_id = $widA1")->fetch_assoc()['balance'];
    assert_test("Linked personal expense recorded only my share (100.000), wallet A1 = 1.900.000",
        $tx_sync_row && (int)$tx_sync_row['amount'] === 100000 && $wA1_after_add === 1900000
    );

    // Sửa khoản chi e_sync từ 300.000 -> 600.000 (chia 3 -> phần của A thành 200.000)
    update_group_expense($tmp_gid, $e_sync, $uidA, $uidA, 600000, 'Ăn lẩu đã sửa', 'EQUAL', '2026-12-08', [$uidA, $uidB, $uidC]);
    $tx_sync_upd = $con->query("SELECT amount FROM transactions WHERE group_expense_id = $e_sync")->fetch_assoc();
    $wA1_after_upd = (int)$con->query("SELECT balance FROM wallets WHERE wallet_id = $widA1")->fetch_assoc()['balance'];
    assert_test("Updating group expense updates personal share -> 200.000 & wallet A1 -> 1.800.000",
        $tx_sync_upd && (int)$tx_sync_upd['amount'] === 200000 && $wA1_after_upd === 1800000
    );

    // Xóa khoản chi e_sync -> xóa splits + hoàn tác ví A1 về 2.000.000 + Net giữ nguyên
    delete_group_expense($tmp_gid, $e_sync, $uidA);
    $wA1_after_del = (int)$con->query("SELECT balance FROM wallets WHERE wallet_id = $widA1")->fetch_assoc()['balance'];
    $splits_left = (int)$con->query("SELECT COUNT(*) AS c FROM expense_splits WHERE expense_id = $e_sync")->fetch_assoc()['c'];
    assert_test("Deleting group expense deletes splits & restores personal wallet to 2.000.000", $wA1_after_del === 2000000 && $splits_left === 0);

    // ---------------------------------------------------------
    // SUITE 24 (KB #9): CHUYỂN VÍ 500.000 KHÔNG ẢNH HƯỞNG THU/CHI/NGÂN SÁCH/BIỂU ĐỒ
    // ---------------------------------------------------------
    echo "\n[SUITE 24] Scenario #9: Wallet Transfer 500.000 & Reversal Isolation\n";
    $stats_before = get_user_stats($uidA, '2026-12-01', '2026-12-31');
    $tg_test = 'TRF-SBX-' . uniqid();
    $con->begin_transaction();
    $con->query("UPDATE wallets SET balance = balance - 500000 WHERE wallet_id = $widA1");
    $con->query("UPDATE wallets SET balance = balance + 500000 WHERE wallet_id = $widA2");
    $t_ins = $con->prepare("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, transfer_group_id, transfer_direction, related_wallet_id, note, transaction_date) VALUES (?, ?, 1, 500000, 'TRANSFER', ?, ?, ?, 'Transfer test', '2026-12-08 10:00:00')");
    $dir_out = 'OUT'; $dir_in = 'IN';
    $t_ins->bind_param("iissi", $uidA, $widA1, $tg_test, $dir_out, $widA2); $t_ins->execute();
    $t_ins->bind_param("iissi", $uidA, $widA2, $tg_test, $dir_in, $widA1); $t_ins->execute();
    $con->commit();

    $balA1_tr = (int)$con->query("SELECT balance FROM wallets WHERE wallet_id = $widA1")->fetch_assoc()['balance'];
    $balA2_tr = (int)$con->query("SELECT balance FROM wallets WHERE wallet_id = $widA2")->fetch_assoc()['balance'];
    $stats_after_tr = get_user_stats($uidA, '2026-12-01', '2026-12-31');
    assert_test("Transfer 500k: Wallet A1=1.500.000, Wallet A2=1.000.000", $balA1_tr === 1500000 && $balA2_tr === 1000000);
    assert_test("Transfer does NOT change Income/Expense/Net Savings",
        $stats_after_tr['monthly_income'] === $stats_before['monthly_income'] &&
        $stats_after_tr['monthly_expense'] === $stats_before['monthly_expense']
    );

    // Hoàn tác chuyển ví
    $con->begin_transaction();
    $con->query("UPDATE wallets SET balance = balance + 500000 WHERE wallet_id = $widA1");
    $con->query("UPDATE wallets SET balance = balance - 500000 WHERE wallet_id = $widA2");
    $d_tr = $con->prepare("DELETE FROM transactions WHERE transfer_group_id = ?");
    $d_tr->bind_param("s", $tg_test);
    $d_tr->execute();
    $con->commit();
    assert_test("Deleting transfer restores both wallets via audit_wallet_consistency",
        audit_wallet_consistency($widA1)['is_consistent'] && audit_wallet_consistency($widA2)['is_consistent'] &&
        audit_wallet_consistency($widA1)['actual_balance'] === 2000000 &&
        audit_wallet_consistency($widA2)['actual_balance'] === 500000
    );

    // ---------------------------------------------------------
    // SUITE 25 (KB #10 & #11): NGÂN SÁCH 1.000.000 (790k -> 800k -> >1M -> XÓA) & ĐỔI THÁNG/VÍ
    // ---------------------------------------------------------
    echo "\n[SUITE 25] Scenario #10 & #11: Budget 1M State Machine & Cross-Month Tx Edit\n";
    // Tạo ngân sách 1.000.000 cho uidA danh mục 1 tháng 12/2026 và tháng 11/2026
    $con->query("INSERT INTO budgets (user_id, category_id, amount, budget_month, budget_year, last_alert_level) VALUES ($uidA, 1, 1000000, 12, 2026, 'NONE'), ($uidA, 1, 1000000, 11, 2026, 'NONE')");

    // Chi 790.000 ở T12/2026 trên ví A1 -> 79% SAFE, 0 thông báo
    $con->query("UPDATE wallets SET balance = balance - 790000 WHERE wallet_id = $widA1");
    $con->query("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, note, transaction_date) VALUES ($uidA, $widA1, 1, 790000, 'EXPENSE', 'Chi 790k', '2026-12-09 10:00:00')");
    $tx790 = (int)$con->insert_id;
    $b_790 = get_budget_status($uidA, 1, 12, 2026, true);
    $n_cnt_1 = (int)$con->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id = $uidA AND type = 'BUDGET_ALERT'")->fetch_assoc()['c'];
    assert_test("790.000 / 1.000.000 is NONE (79%), 0 alerts created", $b_790['alert_level'] === 'NONE' && $n_cnt_1 === 0);

    // Thêm 10.000 -> đúng 800.000 (80% YELLOW) -> tạo ĐÚNG 1 thông báo
    $con->query("UPDATE wallets SET balance = balance - 10000 WHERE wallet_id = $widA1");
    $con->query("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, note, transaction_date) VALUES ($uidA, $widA1, 1, 10000, 'EXPENSE', 'Chi +10k', '2026-12-09 11:00:00')");
    $tx10 = (int)$con->insert_id;
    $b_800 = get_budget_status($uidA, 1, 12, 2026, true);
    $n_cnt_2 = (int)$con->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id = $uidA AND type = 'BUDGET_ALERT'")->fetch_assoc()['c'];
    assert_test("800.000 / 1.000.000 triggers YELLOW & 1 notification", $b_800['alert_level'] === 'YELLOW' && $n_cnt_2 === 1);

    // Thêm 50.000 (85%) -> KHÔNG được tạo trùng thông báo VÀNG
    $con->query("UPDATE wallets SET balance = balance - 50000 WHERE wallet_id = $widA1");
    $con->query("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, note, transaction_date) VALUES ($uidA, $widA1, 1, 50000, 'EXPENSE', 'Chi +50k', '2026-12-09 12:00:00')");
    $tx50 = (int)$con->insert_id;
    $b_850 = get_budget_status($uidA, 1, 12, 2026, true);
    $n_cnt_3 = (int)$con->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id = $uidA AND type = 'BUDGET_ALERT'")->fetch_assoc()['c'];
    assert_test("850.000 (still YELLOW) does NOT duplicate notification (still 1)", $b_850['alert_level'] === 'YELLOW' && $n_cnt_3 === 1);

    // Thêm 200.000 -> 1.050.000 (105% RED) -> tạo thêm 1 thông báo ĐỎ (tổng = 2)
    $con->query("UPDATE wallets SET balance = balance - 200000 WHERE wallet_id = $widA1");
    $con->query("INSERT INTO transactions (user_id, wallet_id, category_id, amount, transaction_type, note, transaction_date) VALUES ($uidA, $widA1, 1, 200000, 'EXPENSE', 'Chi +200k', '2026-12-09 13:00:00')");
    $tx200 = (int)$con->insert_id;
    $b_1050 = get_budget_status($uidA, 1, 12, 2026, true);
    $n_cnt_4 = (int)$con->query("SELECT COUNT(*) AS c FROM notifications WHERE user_id = $uidA AND type = 'BUDGET_ALERT'")->fetch_assoc()['c'];
    assert_test("1.050.000 triggers RED & adds 1 notification (total 2)", $b_1050['alert_level'] === 'RED' && $n_cnt_4 === 2);

    // Kịch bản #10: Chuyển giao dịch 790.000 từ ví A1 T12 -> ví A2 T11 với số tiền sửa thành 500.000
    $con->begin_transaction();
    $con->query("UPDATE wallets SET balance = balance + 790000 WHERE wallet_id = $widA1");
    $con->query("UPDATE wallets SET balance = balance - 500000 WHERE wallet_id = $widA2");
    $con->query("UPDATE transactions SET wallet_id = $widA2, amount = 500000, transaction_date = '2026-11-15 10:00:00' WHERE transaction_id = $tx790");
    $con->commit();
    sync_budgets_after_tx_change($uidA, [
        ['category_id' => 1, 'month' => 12, 'year' => 2026],
        ['category_id' => 1, 'month' => 11, 'year' => 2026],
    ]);
    $b12_after = get_budget_status($uidA, 1, 12, 2026, false);
    $b11_after = get_budget_status($uidA, 1, 11, 2026, false);
    // T12 còn 10+50+200 = 260k (<80% => NONE); T11 có 500k (50% => NONE)
    $db_level_12 = $con->query("SELECT last_alert_level FROM budgets WHERE user_id = $uidA AND budget_month = 12 AND budget_year = 2026")->fetch_assoc()['last_alert_level'];
    assert_test("Moving 790k tx to wallet A2 T11 & 500k recalculates T12 (260k/NONE) & T11 (500k)",
        $b12_after['spent'] === 260000 && $db_level_12 === 'NONE' && $b11_after['spent'] === 500000 &&
        audit_wallet_consistency($widA1)['is_consistent'] && audit_wallet_consistency($widA2)['is_consistent']
    );

    // ---------------------------------------------------------
    // SUITE 26 (KB #14): BIỂU ĐỒ 6 THÁNG / 14 NGÀY ĐỦ MỐC KỂ CẢ KHI 0 GIAO DỊCH
    // ---------------------------------------------------------
    echo "\n[SUITE 26] Scenario #14: Empty User Charts Have 6 Months & 14 Days\n";
    $empty_charts = get_charts_data($uidC); // User C chưa có giao dịch cá nhân nào
    assert_test("User with 0 transactions still gets 6 bar labels & 14 line labels",
        count($empty_charts['bar']['labels']) === 6 &&
        count($empty_charts['bar']['income']) === 6 &&
        count($empty_charts['line']['labels']) === 14 &&
        count($empty_charts['line']['data']) === 14 &&
        array_sum($empty_charts['line']['data']) === 0
    );

    // ---------------------------------------------------------
    // SUITE 27 (KB #12 & #13): HTTP INTEGRATION CHECKS (CONSISTENCY, IDOR, BLOCKED, CSRF)
    // ---------------------------------------------------------
    echo "\n[SUITE 27] Scenarios #12 & #13: HTTP End-to-End Consistency, IDOR, Blocked & CSRF\n";
    $base_url = 'http://localhost/DoAn_BE1';
    $http_probe = @file_get_contents($base_url . '/users/login.php');
    if ($http_probe !== false && function_exists('curl_init')) {
        $cookie_file = tempnam(sys_get_temp_dir(), 'pf_cookie_');

        $http_call = function(string $path, array $post = null, array $headers = []) use ($base_url, $cookie_file): array {
            $ch = curl_init($base_url . $path);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_COOKIEJAR      => $cookie_file,
                CURLOPT_COOKIEFILE     => $cookie_file,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_HTTPHEADER     => $headers,
            ]);
            if ($post !== null) {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
            }
            $body = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $loc  = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            curl_close($ch);
            return ['code' => $code, 'body' => (string)$body, 'location' => (string)$loc];
        };

        // 1. Đăng nhập User 1 (user1@gmail.com / User@123456)
        $u1_email = $con->query("SELECT user_email FROM user_table WHERE user_id = 1")->fetch_assoc()['user_email'];
        $do_login = $http_call('/users/login.php', [
            'user_email'    => $u1_email,
            'user_password' => 'User@123456',
        ]);
        assert_test("HTTP login User 1 succeeds with 302 redirect to index.php", $do_login['code'] === 302);

        // 2. Lấy Dashboard, Reports, Export Excel, Export PDF trong cùng T12/2026 & đối chiếu số liệu thật
        $u1_stats = get_user_stats(1, '2026-12-01', '2026-12-31');
        $fmt_inc = format_vnd($u1_stats['monthly_income']);
        $fmt_exp = format_vnd($u1_stats['monthly_expense']);

        $dash = $http_call('/index.php');
        $rep  = $http_call('/reports.php?from_date=2026-12-01&to_date=2026-12-31');
        $xls  = $http_call('/export_excel.php?from_date=2026-12-01&to_date=2026-12-31');
        $pdf  = $http_call('/export_pdf.php?from_date=2026-12-01&to_date=2026-12-31');

        $inc_plain = number_format($u1_stats['monthly_income'], 0, ',', '.');
        $exp_plain = number_format($u1_stats['monthly_expense'], 0, ',', '.');

        assert_test("Dashboard & Reports display exact same T12 income/expense ($inc_plain / $exp_plain)",
            $dash['code'] === 200 && $rep['code'] === 200 &&
            strpos($dash['body'], $inc_plain) !== false && strpos($dash['body'], $exp_plain) !== false &&
            strpos($rep['body'], $inc_plain) !== false && strpos($rep['body'], $exp_plain) !== false
        );
        assert_test("Export Excel & Export PDF contain exact same T12 income/expense totals",
            $xls['code'] === 200 && $pdf['code'] === 200 &&
            strpos($xls['body'], $inc_plain) !== false && strpos($xls['body'], $exp_plain) !== false &&
            strpos($pdf['body'], $inc_plain) !== false && strpos($pdf['body'], $exp_plain) !== false
        );

        // 3. Kiểm tra IDOR: User 1 truy cập nhóm tạm $tmp_gid (User 1 KHÔNG phải thành viên) -> bị đá ra khỏi group_details.php
        $idor_grp = $http_call('/group_details.php?id=' . $tmp_gid);
        assert_test("IDOR: Non-member accessing group_details.php?id=$tmp_gid is redirected away (302)", $idor_grp['code'] === 302);

        // 4. Kiểm tra IDOR POST: User 1 cố xóa ví $widD của uidD (kèm CSRF hợp lệ) -> không thể xóa
        $w_page = $http_call('/wallets.php');
        preg_match('/name="_csrf_token"\s+value="([^"]+)"/', $w_page['body'], $m_csrf_w);
        $csrf_w = $m_csrf_w[1] ?? '';

        $http_call('/wallets.php', ['_csrf_token' => $csrf_w, 'action' => 'delete_wallet', 'wallet_id' => $widD]);
        $widD_still = $con->query("SELECT wallet_id FROM wallets WHERE wallet_id = $widD")->num_rows === 1;
        assert_test("IDOR: User 1 cannot delete another user's wallet #$widD", $widD_still);

        // 5. Kiểm tra CSRF: POST thiếu _csrf_token bị từ chối thực thi
        $w_cnt_before = (int)$con->query("SELECT COUNT(*) AS c FROM wallets WHERE user_id = 1")->fetch_assoc()['c'];
        $no_csrf = $http_call('/wallets.php', ['action' => 'add_wallet', 'wallet_name' => 'CSRF Hacked Wallet', 'initial_balance' => 1000]);
        $w_cnt_after = (int)$con->query("SELECT COUNT(*) AS c FROM wallets WHERE user_id = 1")->fetch_assoc()['c'];
        assert_test("CSRF: POST without _csrf_token is rejected (302 & no wallet created)", $no_csrf['code'] === 302 && $w_cnt_after === $w_cnt_before);

        // 6. Kiểm tra tài khoản bị khóa bị đá ra trên AJAX (403 JSON) và HTML (302)
        $con->query("UPDATE user_table SET user_status = 'blocked' WHERE user_id = 1");
        $blk_ajax = $http_call('/wallets.php', null, ['X-Requested-With: XMLHttpRequest']);
        $ajax_json = json_decode($blk_ajax['body'], true);

        // Đăng nhập lại cookie mới cho kiểm tra HTML 302
        $con->query("UPDATE user_table SET user_status = 'active' WHERE user_id = 1");
        $cookie_file2 = tempnam(sys_get_temp_dir(), 'pf_cookie2_');
        $ch2 = curl_init($base_url . '/users/login.php');
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR      => $cookie_file2,
            CURLOPT_COOKIEFILE     => $cookie_file2,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['user_email' => $u1_email, 'user_password' => 'User@123456']),
        ]);
        curl_exec($ch2);
        curl_close($ch2);

        $con->query("UPDATE user_table SET user_status = 'blocked' WHERE user_id = 1");
        $ch3 = curl_init($base_url . '/index.php');
        curl_setopt_array($ch3, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEFILE     => $cookie_file2,
        ]);
        curl_exec($ch3);
        $blk_html_code = curl_getinfo($ch3, CURLINFO_HTTP_CODE);
        curl_close($ch3);
        $con->query("UPDATE user_table SET user_status = 'active' WHERE user_id = 1");
        @unlink($cookie_file2);

        assert_test("Blocked account gets 403 JSON on AJAX & 302 redirect on HTML page",
            $blk_ajax['code'] === 403 && isset($ajax_json['ok']) && $ajax_json['ok'] === false &&
            (int)($ajax_json['code'] ?? 0) === 403 && $blk_html_code === 302
        );

        @unlink($cookie_file);
    } else {
        assert_test("Apache HTTP probe skipped (server/curl unavailable)", false);
    }
} finally {
    try { @$con->rollback(); } catch (Throwable $ignore) {}
    // Cleanup toàn bộ dữ liệu sandbox để DB hoàn toàn sạch sẽ
    if ($tmp_gid > 0) {
        $con->query("DELETE FROM settlements WHERE group_id = $tmp_gid");
        $con->query("DELETE FROM expense_splits WHERE expense_id IN (SELECT expense_id FROM group_expenses WHERE group_id = $tmp_gid)");
        $con->query("DELETE FROM group_expenses WHERE group_id = $tmp_gid");
        $con->query("DELETE FROM group_members WHERE group_id = $tmp_gid");
        $con->query("DELETE FROM groups_table WHERE group_id = $tmp_gid");
    }
    if (!empty($tmp_uids)) {
        $in_list = implode(',', array_map('intval', $tmp_uids));
        $con->query("DELETE FROM notifications WHERE user_id IN ($in_list)");
        $con->query("DELETE FROM transactions WHERE user_id IN ($in_list)");
        $con->query("DELETE FROM budgets WHERE user_id IN ($in_list)");
        $con->query("DELETE FROM wallets WHERE user_id IN ($in_list)");
        $con->query("DELETE FROM user_table WHERE user_id IN ($in_list)");
    }
}

// ---------------------------------------------------------
// SUMMARY
// ---------------------------------------------------------
echo "\n====================================================================\n";
echo "    TEST SUMMARY: $passed_tests / $total_tests PASSED (" . round(($passed_tests / $total_tests) * 100) . "%)\n";
echo "    FAILED: $failed_tests\n";
echo "====================================================================\n";
exit($failed_tests === 0 ? 0 : 1);

if ($failed_tests === 0) {
    echo ">>> ALL TESTS PASSED! PROJECT IS 100% PRODUCTION READY FOR DEFENSE <<<\n\n";
} else {
    echo ">>> SOME TESTS FAILED. PLEASE REVIEW THE LOGS ABOVE <<<\n\n";
}
?>
