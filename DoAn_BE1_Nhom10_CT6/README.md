# PERSONAL FINANCE TRACKER - HỆ THỐNG QUẢN LÝ TÀI CHÍNH CÁ NHÂN & CHI TIÊU NHÓM

> **Đồ án môn học:** Lập trình Backend 1 (`DoAn_BE1`)  
> **Nền tảng:** PHP 8.2 thuần (không framework), MySQLi, MariaDB, Apache XAMPP, Bootstrap 5, Chart.js, VietQR (NAPAS247).  
> **Địa chỉ chạy:** `http://localhost/DoAn_BE1`  
> **Nhóm thực hiện — Nhóm 10 (2 thành viên):**
> 1. **Phan Quốc Minh** (Trưởng nhóm)
> 2. **Chu Văn Chiến** (Thành viên)

---

## 🌟 TÍNH NĂNG NỔI BẬT

### 1. Quản lý Tài chính Cá nhân (theo chuẩn Money Lover)
- **Đa ví tiền & Kiểm toán số dư:** Hỗ trợ Tiền mặt, Tài khoản Ngân hàng, Ví điện tử. Lưu `initial_balance` và đảm bảo bất biến:
  `balance = initial_balance + tổng Thu - tổng Chi + Chuyển ví vào - Chuyển ví ra + Quyết toán vào - Quyết toán ra`.
- **Chuyển tiền liên ví (`TRANSFER`):** Tác nghiệp nguyên tử trong DB transaction có khóa `SELECT ... FOR UPDATE` trên cả 2 ví; **loại trừ hoàn toàn khỏi thống kê Thu/Chi, Ngân sách, Biểu đồ và Báo cáo**. Sửa hoặc xóa lần chuyển ví tự động đồng bộ lại cả 2 ví.
- **Giao dịch Thu/Chi & Bộ lọc đa năng:** Lọc theo khoảng ngày, loại (`INCOME`/`EXPENSE`/`TRANSFER`/`SETTLEMENT`), ví, danh mục, từ khóa ghi chú; phân trang giữ nguyên bộ lọc và luôn tính Tổng Thu / Tổng Chi / Chênh lệch trên **toàn bộ** kết quả lọc. Khớp loại danh mục bắt buộc ở backend và chặn chi vượt số dư ví.
- **Ngân sách & Cảnh báo theo chuyển bậc:** Mỗi `(user, category, month, year)` chỉ có 1 hạn mức. Ngưỡng tính bằng nhân chéo số nguyên: `< 80%` (An toàn `NONE`), `80% – < 100%` (VÀNG `YELLOW`), `≥ 100%` (ĐỎ `RED`). Chỉ gửi thông báo **1 lần duy nhất** khi tăng lên ngưỡng cao hơn (không spam lặp theo ngày); tự động tính lại tháng cũ và mới khi sửa/xóa giao dịch.
- **Phân tích Thói quen & Quy tắc 50/30/20:** Phân loại trực tiếp qua cột `categories.budget_group` (`NEEDS` / `WANTS` / `SAVINGS`) — không hard-code tên danh mục. Tích lũy ròng hiển thị trên báo cáo tính bằng `Thu nhập − Chi tiêu` (hoặc chi vào danh mục `SAVINGS`).

### 2. Quản lý Chi tiêu Nhóm (theo chuẩn Splitwise) & VietQR NAPAS247
- **Quy tắc Chia tiền & Xử lý Phần dư (Single Source of Truth `split_expense_amounts()` / JS `splitExpense()`):**
  - Toàn bộ số tiền dùng **số nguyên VND** (`int` / `DECIMAL(15,0)`).
  - **Chia đều (`EQUAL`):** `base = floor(tổng / N)`, `dư = tổng − base × N` (`0 ≤ dư < N`). Danh sách thành viên sắp cố định theo `user_id ASC`. Phần dư được dồn cho **người trả tiền** (nếu người trả có mặt trong danh sách chia), ngược lại dồn cho **thành viên đầu tiên** (`user_id` nhỏ nhất). Tổng phần chia luôn bằng đúng tổng khoản chi 100%. Ví dụ: `100.000 đ` chia 3 người (người trả nằm trong nhóm) → `33.334 đ / 33.333 đ / 33.333 đ`.
  - **Chia theo `%` (`PERCENTAGE`):** Cho phép tối đa 2 chữ số thập phân (tính bằng basis points `100.00% = 10000` tránh sai số `float`), từ chối nếu tổng `% ≠ 100`. Tiền mỗi người `floor(tổng × %)`, phần dư do làm tròn dồn theo quy tắc trên.
  - **Chia theo số tiền (`EXACT`):** Tổng các phần phải bằng đúng tổng khoản chi; sai dù 1 đồng sẽ bị từ chối và hiển thị rõ số tiền đang **thiếu** hay **thừa**.
  - Chỉ thành viên hợp lệ trong nhóm và gia nhập trước/tại thời điểm khoản chi (`joined_at`) mới được chia; hỗ trợ Sửa/Xóa khoản chi nhóm (chỉ người tạo hoặc Trưởng nhóm, có cảnh báo nếu nhóm đã có quyết toán hoàn tất).
- **Công thức Net Balance & Greedy Tối ưu Công nợ:**
  - `Net(u) = Σ(tiền u đã trả cho khoản chi nhóm) + Σ(settlement COMPLETED với from = u) − Σ(phần u phải chịu) − Σ(settlement COMPLETED với to = u)`.
  - Tổng `Net` của mọi thành viên trong nhóm luôn bằng **`0`** ở mọi thời điểm. `Net > 0`: được nhận; `Net < 0`: đang nợ.
  - **Thuật toán Greedy (`solve_greedy_debt()`):** Ghép con nợ lớn nhất với chủ nợ lớn nhất (tie-break cố định theo `user_id ASC` để kết quả luôn tất định khi chạy lại), tối ưu về tối đa `N − 1` giao dịch trả nợ trực tiếp.
- **Quyết toán 2 bước (`PENDING -> COMPLETED`) & VietQR động:**
  - Hỗ trợ trả **một phần**, chặn trả vượt số nợ, chặn tạo trùng `PENDING` cùng cặp.
  - Người nhận (`to_user_id`) hoặc Trưởng nhóm xác nhận **"Đã nhận tiền"** để chuyển sang `COMPLETED` (hoặc Từ chối `REJECTED`).
  - Sinh mã VietQR động đúng tài khoản ngân hàng của **người nhận** và số tiền tương ứng; hỗ trợ trang quản lý nhiều mã QR riêng (`qr_codes.php`).
- **Liên kết Tài chính Cá nhân – Nhóm & Quản lý Thành viên:**
  - Tùy chọn *"Ghi phần của tôi vào chi tiêu cá nhân"* tạo khoản chi cá nhân đúng bằng **`my_share`** (không phải cả hóa đơn) gắn cột `group_expense_id` để đồng bộ sửa/xóa tự động.
  - Nhận tiền quyết toán có tùy chọn cộng số dư vào ví cá nhân dưới dạng `SETTLEMENT` (loại trừ khỏi thu/chi để không tính trùng).
  - Rời nhóm / Xóa thành viên chỉ cho phép khi `Net == 0`; Trưởng nhóm chỉ rời khi đã chuyển quyền (`transfer_group_leadership`).

### 3. Báo cáo Đồng bộ, Quản trị Hệ thống & Bảo mật
- **Một nguồn sự thật (`models/report_functions.php`, `budget_functions.php`, `group_functions.php`):** Dashboard, Reports, Budgets, Export Excel/PDF và Chatbot đọc chung từ cùng hàm tính → cùng khoảng ngày luôn cho **cùng con số chính xác đến 1 đồng**.
- **Bảo mật:** 100% Prepared Statements, CSRF token (`_csrf_token`) cho toàn bộ form POST, kiểm tra quyền sở hữu/thành viên chống IDOR, khóa tài khoản đá ra tức thì trên cả HTML (`302`) và AJAX (`403 JSON`), múi giờ thống nhất `Asia/Ho_Chi_Minh` ở PHP & MySQL (`+07:00`).
- **Admin Portal (`admin/`):** Dùng chung hàm đếm hệ thống, chặn xóa danh mục đang có giao dịch hoặc ngân sách, quản lý `budget_group` cho quy tắc 50/30/20, ghi nhật ký khóa/mở khóa vào bảng `admin_logs`.
- **Trợ lý tài chính Chatbot Widget (`includes/chatbot.php`) & Thông báo (`notifications`):** Chatbot FAQ hướng dẫn sử dụng tiếng Việt an toàn XSS; thông báo có trạng thái đọc/chưa đọc, nút xóa/đánh dấu POST+CSRF và liên kết đúng trang đích.

---

## ⚙️ QUYẾT ĐỊNH THIẾT KẾ QUAN TRỌNG (TÓM TẮT BẢO VỆ ĐỒ ÁN)
1. **Dùng `transaction_type IN ('TRANSFER', 'SETTLEMENT')` trên bảng `transactions` thay vì tách bảng hoàn toàn:** Giữ nguyên cấu trúc giao diện Sao kê tổng hợp của đồ án (`transactions.php` vẫn hiển thị lịch sử chuyển ví và quyết toán để người dùng đối chiếu theo từng ví), nhưng mọi truy vấn thống kê Thu/Chi, Ngân sách, Biểu đồ 6 tháng/14 ngày/Donut và 50/30/20 đều lọc chặt `transaction_type IN ('INCOME', 'EXPENSE')`.
2. **Quyết toán 2 bước (`PENDING` -> `COMPLETED`):** Tránh việc một thành viên tự bấm xác nhận làm sai lệch Net mà người nhận chưa thực sự nhận được tiền, đồng thời chống gửi đúp request làm con nợ biến thành chủ nợ.
3. **Liên kết chi tiêu nhóm vào cá nhân theo phần riêng (`my_share`):** Người trả hộ 4 triệu nhưng chỉ chịu 1 triệu thì chi tiêu thực tế của bản thân là 1 triệu (3 triệu còn lại là cho nhóm ứng trước). Cột `group_expense_id` đảm bảo khi sửa hoặc xóa khoản chi nhóm thì giao dịch cá nhân liên kết cũng tự cập nhật/xóa và tính lại ví + ngân sách.
4. **Xuất Excel (`.xls` UTF-8 BOM) & PDF (`window.print()` khổ A4):** Môi trường XAMPP hiện tại **chưa cài đặt Composer** (`vendor/` không tồn tại) nên chưa tích hợp thư viện bên thứ ba `PhpSpreadsheet` (`.xlsx`) và `Dompdf`/`TCPDF`. Thay vào đó, cả `export_excel.php` và `export_pdf.php` đều dùng chung bộ lọc khoảng ngày và các hàm `get_user_stats()` / `get_transactions_filtered()` để bảo đảm số liệu khớp 100% với Dashboard và Reports.
5. **Nút 1-Click Demo điều khiển bởi `APP_DEMO`:** Định nghĩa trong `models/connect.php` (`true` mặc định cho môi trường chấm thi/demo, có thể tắt nhanh bằng biến môi trường `APP_DEMO=false`).

---

## 🗂️ CẤU TRÚC THƯ MỤC CHÍNH
```text
C:\xampp\htdocs\DoAn_BE1\
├── admin/                        # Cổng quản trị (Dashboard, list_users + admin_logs, view_categories + budget_group)
├── Database/
│   ├── personal_finance.sql      # Schema đầy đủ + dữ liệu mẫu nhất quán đã kiểm toán
│   └── migrations/
│       └── 001_business_logic_upgrade.sql
├── includes/                     # header.php, navbar.php, footer.php, alerts.php, chatbot.php
├── models/
│   ├── connect.php               # Kết nối MySQLi, Asia/Ho_Chi_Minh (+07:00), APP_DEMO, parse_vnd_int, CSRF
│   ├── report_functions.php      # Nguồn sự thật: Số dư ví, Thu/Chi, Bộ lọc, Biểu đồ, 50/30/20, Admin Stats
│   ├── budget_functions.php      # Nguồn sự thật: % ngân sách & Cảnh báo chuyển bậc NONE/YELLOW/RED
│   ├── group_functions.php       # Nguồn sự thật: Split Engine, Net Balance, Greedy, Settlement, Thành viên
│   └── functions.php             # Nap các module trên + Helpers Auth & VietQR NAPAS247
├── tests/
│   ├── run_tests.php             # 103 test cases tự động (bao gồm 14 kịch bản nghiệp vụ & HTTP E2E)
│   └── audit_consistency.php     # Kiểm toán toàn bộ bất biến DB (Ví, Splits, Net=0, Transfer, Budget, Stats)
├── users/                        # login.php, registration.php, profile.php, forgot_password.php, check_user_status.php
├── AUDIT.md                      # Bảng rà soát 27 lỗi & trạng thái khắc phục
├── index.php / wallets.php / transactions.php / budgets.php / groups.php / group_details.php
├── reports.php / export_excel.php / export_pdf.php / qr_codes.php / notification_actions.php
└── README.md
```

---

## 🔑 TÀI KHOẢN DEMO & HƯỚNG DẪN CHẠY

1. Khởi động **Apache** & **MySQL** trong XAMPP Control Panel.
2. Import `Database/personal_finance.sql` vào CSDL `personal_finance` (`utf8mb4_unicode_ci`).
   *(Nếu nâng cấp từ bản CSDL cũ, chạy `Database/migrations/001_business_logic_upgrade.sql`).*
3. Mở trình duyệt truy cập: `http://localhost/DoAn_BE1`

| Vai trò | Email đăng nhập | Mật khẩu |
| :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@gmail.com` | `Admin@123456` |
| **Phan Quốc Minh (Trưởng nhóm)** | `user1@gmail.com` | `User@123456` |
| **Chu Văn Chiến (Thành viên)** | `user2@gmail.com` | `User@123456` |
| **Lê Hoàng C (Thành viên C)** | `user3@gmail.com` | `User@123456` |
| **Phạm Minh D (Bạn bè)** | `user4@gmail.com` | `User@123456` |

---

## 🧪 CHẠY KIỂM THỬ & KIỂM TOÁN TỰ ĐỘNG

Đảm bảo Apache và MySQL đang chạy, sau đó mở PowerShell/Terminal và chạy:

```powershell
# 1. Chạy 103 test cases nghiệp vụ, bảo mật & HTTP end-to-end:
C:\xampp\php\php.exe C:\xampp\htdocs\DoAn_BE1\tests\run_tests.php

# 2. Chạy kiểm toán bất biến toàn bộ dữ liệu trong MariaDB:
C:\xampp\php\php.exe C:\xampp\htdocs\DoAn_BE1\tests\audit_consistency.php
```
