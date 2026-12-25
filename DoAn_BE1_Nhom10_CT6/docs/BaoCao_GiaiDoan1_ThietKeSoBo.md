# BÁO CÁO PHÂN TÍCH & THIẾT KẾ HỆ THỐNG SƠ BỘ (GIAI ĐOẠN 1 - TUẦN 7)

**ĐỀ TÀI: HỆ THỐNG QUẢN LÝ TÀI CHÍNH CÁ NHÂN VÀ NHÓM (PERSONAL FINANCE TRACKER)**
- **Môn học:** Lập trình Backend 1 (DoAn_BE1)
- **Giảng viên hướng dẫn:** Bộ môn Công nghệ Thông tin / Kỹ thuật Phần mềm
- **Nhóm sinh viên thực hiện:** Nhóm 10
  1. **Phan Quốc Minh** (Trưởng nhóm / Backend Lead)
  2. **Chu Văn Chiến** (Thành viên / Full-stack & Frontend Lead)
- **Nền tảng công nghệ:** PHP 8.2 thuần (không dùng framework), MariaDB/MySQL (`personal_finance`), Apache XAMPP, Bootstrap 5, Chart.js, VietQR API.
- **Địa chỉ triển khai local:** `http://localhost/Doan_be1`

---

## 1. TỔNG QUAN HỆ THỐNG & ĐẶC TẢ YÊU CẦU

### 1.1. Mục tiêu và phạm vi đề tài
Hệ thống **Personal Finance Tracker** được xây dựng nhằm hỗ trợ người dùng cá nhân và các nhóm bạn bè giải quyết các vấn đề thực tiễn trong quản lý tiền bạc:
1. **Phân hệ Cá nhân:**
   - Quản lý đa tài khoản/ví: Tiền mặt, Tài khoản Ngân hàng (Techcombank, Vietcombank...), Ví điện tử (Momo, ZaloPay).
   - Ghi nhận thu/chi theo danh mục (Ăn uống, Mua sắm, Tiền trọ, Tiền lương, Thưởng...).
   - Thiết lập hạn mức ngân sách (Budget) theo tháng và tự động kích hoạt cảnh báo hai cấp độ: **Cảnh báo VÀNG ($\ge 80\%$)** và **Cảnh báo ĐỎ ($\ge 100\%$)**.
   - Trực quan hóa dòng tiền bằng biểu đồ Chart.js (Donut biểu diễn tỷ trọng danh mục, Bar biểu diễn Thu vs Chi 6 tháng, Line biểu diễn biến động 14 ngày).
   - Phân tích thói quen tài chính theo **Quy tắc 50/30/20** và top 3 khoản chi tiêu lớn nhất.
   - Xuất báo cáo tài chính ra file Excel (`.xls`) và PDF in ấn.
2. **Phân hệ Nhóm (Split Bill):**
   - Quản lý nhóm chi tiêu (nhà trọ, chuyến đi chơi, tiệc liên hoan).
   - Hỗ trợ 3 phương thức chia tiền: **Chia đều (Equal)**, **Theo tỷ lệ phần trăm (Percentage)**, **Số tiền chỉ định (Exact)**.
   - Ứng dụng **Thuật toán Tham lam Tối ưu Hóa Công Nợ (Greedy Debt Simplification)**: giảm từ $O(N^2)$ giao dịch chồng chéo xuống tối đa $N-1$ giao dịch thanh toán trực tiếp.
   - Tích hợp tạo mã QR động chuẩn **VietQR NAPAS247** để quét chuyển khoản ngay bằng App ngân hàng.
   - Giả lập cổng thanh toán trực tuyến **VNPay Sandbox**.
3. **Phân hệ Quản trị (Admin Portal):**
   - Giám sát số liệu thống kê vĩ mô (Tổng user, tổng số dư, tổng giao dịch, nhóm hoạt động).
   - Quản lý tài khoản: Xem danh sách, kích hoạt hoặc Khóa tài khoản (`blocked`).
   - Cấu hình và quản lý danh mục chi tiêu chuẩn hệ thống.

### 1.2. Phân loại Tác nhân (Actors)
- **Khách (Guest):** Người chưa đăng nhập, chỉ có thể xem trang đăng nhập, đăng ký tài khoản mới và yêu cầu cấp lại mật khẩu.
- **Người dùng (User / Member):** Người dùng đã đăng nhập hệ thống, toàn quyền quản lý tài chính cá nhân và tham gia/tạo nhóm chi tiêu.
- **Quản trị viên (Admin):** Người điều hành hệ thống, quản lý tài khoản người dùng và cấu hình danh mục.
- **Hệ thống bên ngoài (External Services):** VietQR API (sinh ảnh QR), VNPay Sandbox Gateway.

---

## 2. BIỂU ĐỒ USE CASE & ĐẶC TẢ CHI TIẾT

### 2.1. Sơ đồ Use Case tổng thể hệ thống (Mermaid)

```mermaid
flowchart LR
    subgraph Actors["Tác Nhân"]
        Guest["Khách (Guest)"]
        User["Người dùng (User)"]
        Admin["Quản trị viên (Admin)"]
        External["Dịch vụ ngoài (VietQR / VNPay)"]
    end

    subgraph Auth["Phân hệ Xác thực & Tài khoản"]
        UC01["Đăng ký tài khoản"]
        UC02["Đăng nhập hệ thống"]
        UC03["Đổi / Quên mật khẩu"]
        UC04["Cập nhật thông tin cá nhân"]
    end

    subgraph PersonalFinance["Phân hệ Tài chính Cá nhân"]
        UC05["Quản lý Ví (Thêm, Sửa, Chuyển tiền liên ví)"]
        UC06["Ghi nhận Giao dịch Thu / Chi"]
        UC07["Lập Ngân sách & Kích hoạt Cảnh báo (80%, 100%)"]
        UC08["Dashboard Biểu đồ Chart.js"]
        UC09["Xuất báo cáo Excel / PDF"]
    end

    subgraph GroupFinance["Phân hệ Chi tiêu Nhóm"]
        UC10["Tạo nhóm & Mời thành viên bằng Mã mời"]
        UC11["Ghi khoản chi chung (Chia đều, %, Cụ thể)"]
        UC12["Tính Net Balance & Đề xuất tối ưu (Greedy)"]
        UC13["Thanh toán công nợ qua VietQR / VNPay"]
    end

    subgraph AdminModule["Phân hệ Quản trị (Admin)"]
        UC14["Thống kê tổng quan hệ thống"]
        UC15["Khóa / Mở khóa tài khoản User"]
        UC16["Quản lý Danh mục chuẩn hệ thống"]
    end

    Guest --> UC01
    Guest --> UC02
    Guest --> UC03

    User --> UC04
    User --> UC05
    User --> UC06
    User --> UC07
    User --> UC08
    User --> UC09
    User --> UC10
    User --> UC11
    User --> UC12
    User --> UC13

    Admin --> UC14
    Admin --> UC15
    Admin --> UC16

    UC13 -.-> External
```

---

### 2.2. Đặc tả 5 Use Case Cốt lõi (Core Use Cases)

#### [UC-01] Đăng ký & Tự động Khởi tạo Ví Mặc định
- **Actor:** Khách (Guest)
- **Mục tiêu:** Tạo tài khoản mới để bắt đầu sử dụng hệ thống.
- **Tiền điều kiện:** Email chưa từng tồn tại trong hệ thống.
- **Hậu điều kiện:** Bản ghi người dùng được tạo với mật khẩu bcrypt, đồng thời tự động tạo ngay 1 ví "Ví Tiền Mặt" (`is_default = 1`, `balance = 0`).
- **Luồng sự kiện chính:**
  1. Người dùng truy cập trang `users/registration.php`.
  2. Nhập họ tên, email, số điện thoại, mật khẩu và xác nhận mật khẩu.
  3. Bấm nút "Đăng Ký Tài Khoản".
  4. Hệ thống kiểm tra: các trường không được trống, email đúng định dạng, mật khẩu tối thiểu 6 ký tự, mật khẩu xác nhận trùng khớp, email chưa bị trùng trong CSDL `user_table`.
  5. Hệ thống mã hóa mật khẩu bằng hàm `password_hash($password, PASSWORD_BCRYPT)`.
  6. Lưu người dùng vào `user_table` với trạng thái `active`.
  7. Lấy `user_id` vừa chèn, tự động `INSERT` vào bảng `wallets` ví "Ví Tiền Mặt" loại `CASH` có `is_default = 1` và `balance = 0`.
  8. Điều hướng người dùng sang trang đăng nhập `users/login.php` kèm thông báo thành công.

---

#### [UC-02] Ghi nhận Giao dịch Thu/Chi & Tự động Kích hoạt Cảnh báo Ngân sách
- **Actor:** Người dùng (User)
- **Mục tiêu:** Ghi nhận biến động tài chính, cập nhật số dư ví và đối soát định mức chi tiêu trong tháng.
- **Tiền điều kiện:** Người dùng đã đăng nhập và sở hữu ít nhất một ví tiền.
- **Hậu điều kiện:** Số dư ví được cộng/trừ chính xác, giao dịch được lưu, cảnh báo ngân sách được bắn nếu chạm mốc.
- **Luồng sự kiện chính:**
  1. Người dùng mở modal "Ghi giao dịch" trên giao diện.
  2. Điền: Loại giao dịch (`INCOME` hoặc `EXPENSE`), Số tiền (VND), Chọn ví nguồn, Chọn danh mục, Ngày thực hiện, Ghi chú.
  3. Bấm nút "Lưu Giao Dịch".
  4. Hệ thống thực hiện Transaction CSDL:
     - Thêm bản ghi mới vào bảng `transactions`.
     - Cập nhật số dư ví tương ứng: Chi tiêu thì trừ tiền (`balance = balance - amount`), Thu nhập thì cộng tiền (`balance = balance + amount`).
  5. Nếu là khoản Chi tiêu (`EXPENSE`), hệ thống gọi hàm `check_budget_threshold()`:
     - Truy vấn tổng chi tiêu của danh mục này trong tháng hiện tại.
     - So sánh với hạn mức đã cài đặt trong bảng `budgets`.
     - Nếu $\ge 100\%$: Bật trạng thái cảnh báo ĐỎ (`RED`) và ghi thông báo vào bảng `notifications`.
     - Nếu $\ge 80\%$: Bật trạng thái cảnh báo VÀNG (`YELLOW`) và ghi thông báo vào bảng `notifications`.
  6. Điều hướng tải lại trang và hiển thị Banner thông báo kết quả.

---

#### [UC-03] Chuyển tiền Giữa các Ví (Inter-wallet Transfer)
- **Actor:** Người dùng (User)
- **Mục tiêu:** Luân chuyển tiền giữa các tài khoản của chính mình (ví dụ: rút tiền từ Techcombank về Ví Tiền mặt, hoặc nạp tiền vào Momo).
- **Tiền điều kiện:** Người dùng có từ 2 ví trở lên và số dư ví nguồn $\ge$ số tiền muốn chuyển.
- **Hậu điều kiện:** Ví nguồn bị trừ tiền, ví đích được cộng tiền tương ứng; lịch sử chuyển tiền được ghi lại.
- **Luồng sự kiện chính:**
  1. Người dùng bấm "Chuyển tiền giữa các ví".
  2. Chọn: Ví chuyển (From Wallet), Ví nhận (To Wallet), Số tiền chuyển, Ghi chú.
  3. Hệ thống kiểm tra: ví chuyển khác ví nhận, số dư ví chuyển đủ đáp ứng.
  4. Hệ thống thực hiện cập nhật CSDL song song:
     - Trừ số dư tại ví nguồn: `UPDATE wallets SET balance = balance - amount WHERE wallet_id = ?`
     - Cộng số dư tại ví đích: `UPDATE wallets SET balance = balance + amount WHERE wallet_id = ?`
  5. Lưu 2 bản ghi giao dịch đối ứng vào `transactions` để tiện theo dõi sao kê.
  6. Hiển thị thông báo chuyển tiền thành công.

---

#### [UC-04] Tối ưu hóa Thanh toán Công nợ Nhóm (Greedy Debt Simplification)
- **Actor:** Thành viên nhóm (Group Member)
- **Mục tiêu:** Rút gọn tối đa số lượng lệnh chuyển tiền giữa các thành viên sau chuyến đi chơi hoặc ăn uống chung.
- **Nguyên lý Thuật toán Tham lam (Greedy Algorithm):**
  1. **Bước 1 (Tính Net Balance):** Với mỗi thành viên $u$ trong nhóm:
     $$B_u = \sum \text{Tiền } u \text{ đã trả cho nhóm} - \sum \text{Tiền } u \text{ phải chịu}$$
     - Nếu $B_u > 0$: $u$ là chủ nợ (Creditor - cần nhận lại tiền).
     - Nếu $B_u < 0$: $u$ là con nợ (Debtor - cần trả tiền ra).
     - Nếu $B_u = 0$: Đã hoàn toàn cân bằng tài chính.
  2. **Bước 2 (Phân nhóm & Sắp xếp):**
     - Đưa danh sách con nợ vào mảng `debtors`, sắp xếp giảm dần theo số tiền cần trả $|B_u|$.
     - Đưa danh sách chủ nợ vào mảng `creditors`, sắp xếp giảm dần theo số tiền cần nhận $B_u$.
  3. **Bước 3 (Khớp nối tối ưu):**
     - Tại mỗi vòng lặp, lấy con nợ cần trả nhiều nhất ($D$) và chủ nợ cần nhận nhiều nhất ($C$).
     - Số tiền giao dịch: $S = \min(|B_D|, B_C)$.
     - Tạo 1 lệnh đề xuất chuyển tiền: **$D$ chuyển cho $C$ số tiền $S$**.
     - Cập nhật lại số dư của cả 2 bên. Bên nào về 0 thì loại khỏi danh sách.
  4. **Kết quả:** Đảm bảo số giao dịch thanh toán tối đa chỉ là $N - 1$ thay vì $N \times (N - 1)$ giao dịch hỗn loạn.

---

#### [UC-05] Quản trị Hệ thống & Khóa/Mở khóa Người dùng (Admin)
- **Actor:** Quản trị viên (Admin)
- **Mục tiêu:** Giám sát hoạt động của toàn bộ nền tảng và xử lý các tài khoản vi phạm.
- **Tiền điều kiện:** Đăng nhập với tài khoản Admin (`admin@gmail.com`).
- **Luồng sự kiện chính:**
  1. Quản trị viên truy cập cổng `/admin`.
  2. Trang Dashboard hiển thị số liệu thống kê: Tổng người dùng, Tổng ví, Tổng giao dịch, Tổng số nhóm.
  3. Quản trị viên vào trang "Quản lý người dùng" (`admin/list_users.php`).
  4. Hệ thống hiển thị bảng danh sách tài khoản kèm trạng thái (`active` hoặc `blocked`).
  5. Bấm nút "Khóa tài khoản": Trạng thái người dùng được chuyển thành `blocked`.
  6. Ngay lập tức, nếu người dùng này đang đăng nhập thao tác ở phía User, middleware `check_user_status.php` sẽ phát hiện tài khoản bị khóa, tự động hủy session và cưỡng chế chuyển về trang đăng nhập kèm thông báo cảnh báo.

---

## 3. SƠ ĐỒ LUỒNG DỮ LIỆU (DFD)

### 3.1. DFD Mức 0 (Sơ đồ ngữ cảnh - Context Diagram)

```mermaid
flowchart TD
    User["Người Dùng (User)"]
    Admin["Quản Trị Viên (Admin)"]
    System(("HỆ THỐNG QUẢN LÝ<br/>TÀI CHÍNH CÁ NHÂN & NHÓM<br/>(DoAn_BE1)"))
    PaymentGateway["VietQR API / VNPay Sandbox"]

    User -- "1. Đăng ký, đăng nhập<br/>2. Ghi nhận giao dịch, ví<br/>3. Thiết lập ngân sách<br/>4. Chi tiêu nhóm" --> System
    System -- "1. Báo cáo thống kê, biểu đồ Chart.js<br/>2. Cảnh báo vượt ngân sách (Vàng/Đỏ)<br/>3. Đề xuất chia nợ tối ưu (Greedy)" --> User

    Admin -- "1. Đăng nhập quản trị<br/>2. Khóa / Mở khóa tài khoản<br/>3. Thêm danh mục hệ thống" --> System
    System -- "1. Báo cáo tổng thể hệ thống<br/>2. Danh sách giám sát người dùng" --> Admin

    System -- "Yêu cầu tạo mã QR NAPAS247" --> PaymentGateway
    PaymentGateway -- "Trả về URL ảnh mã VietQR chuẩn" --> System
```

---

### 3.2. DFD Mức 1 (Phân rã các tiến trình chức năng)

```mermaid
flowchart TD
    subgraph Processes["Các Tiến Trình Xử Lý"]
        P1["1.0 Xác thực & Phân quyền"]
        P2["2.0 Quản lý Ví & Luân chuyển tiền"]
        P3["3.0 Ghi nhận Giao dịch & Cảnh báo Ngân sách"]
        P4["4.0 Phân tích Thống kê & Xuất báo cáo"]
        P5["5.0 Quản lý Chi tiêu Nhóm & Chia tiền Greedy"]
        P6["6.0 Quản trị Hệ thống (Admin)"]
    end

    subgraph DataStores["Kho Dữ Liệu MariaDB (personal_finance)"]
        D1[("D1: user_table & admin_table")]
        D2[("D2: wallets")]
        D3[("D3: categories & transactions")]
        D4[("D4: budgets & notifications")]
        D5[("D5: groups_table & group_members")]
        D6[("D6: group_expenses & settlements")]
    end

    User(["Người dùng"]) -->|Thông tin đăng ký/đăng nhập| P1
    P1 <-->|Đọc/Ghi User, kiểm tra bcrypt| D1

    User -->|Thêm ví, chuyển tiền giữa các ví| P2
    P2 <-->|Cập nhật số dư atomic| D2

    User -->|Ghi nhận thu chi| P3
    P3 <-->|Lưu giao dịch| D3
    P3 <-->|Kiểm tra hạn mức ngân sách & bắn thông báo| D4
    P3 -->|Cập nhật số dư ví| D2

    User -->|Xem biểu đồ, xuất file| P4
    P4 <--|Đọc số liệu lịch sử & phân tích| D3

    User -->|Tạo nhóm, nhập chi tiêu, thanh toán nợ| P5
    P5 <-->|Lưu thành viên & chi tiêu nhóm| D5
    P5 <-->|Tính Net Balance & quyết toán| D6

    Admin(["Quản trị viên"]) -->|Khóa user, cấu hình danh mục| P6
    P6 <-->|Cập nhật trạng thái active/blocked| D1
    P6 <-->|Thêm danh mục mặc định| D3
    P6 <--|Đọc dữ liệu thống kê tổng thể| D2
```

---

## 4. MÔ HÌNH DỮ LIỆU & THIẾT KẾ DATABASE (ERD)

### 4.1. Sơ đồ Thực thể - Mối kết hợp (ERD - Mermaid)

```mermaid
erDiagram
    user_table ||--o{ wallets : "sở hữu"
    user_table ||--o{ transactions : "thực hiện"
    user_table ||--o{ budgets : "thiết lập"
    user_table ||--o{ group_members : "tham gia"
    user_table ||--o{ notifications : "nhận"
    user_table ||--o{ categories : "tạo riêng"

    wallets ||--o{ transactions : "ghi nhận vào"
    categories ||--o{ transactions : "phân loại"
    categories ||--o{ budgets : "áp dụng định mức"

    groups_table ||--o{ group_members : "có các"
    groups_table ||--o{ group_expenses : "phát sinh"
    groups_table ||--o{ settlements : "thực hiện"

    group_expenses ||--o{ expense_splits : "phân bổ chi tiết"
    user_table ||--o{ group_expenses : "trả tiền trước"
    user_table ||--o{ expense_splits : "chịu phần nợ"
    user_table ||--o{ settlements : "chuyển trả nợ"
```

### 4.2. Cấu trúc chi tiết 12 bảng trong Database `personal_finance`
1. `admin_table`: Lưu trữ thông tin Quản trị viên (`admin_id`, `admin_name`, `admin_email`, `admin_password`).
2. `user_table`: Lưu trữ người dùng (`user_id`, `username`, `user_email`, `user_password`, `user_phone`, `user_image`, `user_status` enum 'active'/'blocked').
3. `wallets`: Danh sách ví tiền (`wallet_id`, `user_id`, `wallet_name`, `wallet_type`, `balance` DECIMAL(15,0), `is_default`).
4. `categories`: Danh mục thu/chi (`category_id`, `user_id`, `category_name`, `category_type`, `category_icon`, `category_color`, `is_system`).
5. `transactions`: Lịch sử giao dịch thu/chi (`transaction_id`, `user_id`, `wallet_id`, `category_id`, `amount`, `transaction_type`, `transaction_date`, `note`).
6. `budgets`: Định mức ngân sách theo tháng (`budget_id`, `user_id`, `category_id`, `amount`, `budget_month`, `budget_year`).
7. `groups_table`: Nhóm chi tiêu (`group_id`, `group_name`, `group_desc`, `invite_code`, `created_by`, `created_at`).
8. `group_members`: Thành viên nhóm (`member_id`, `group_id`, `user_id`, `member_role`, `joined_at`).
9. `group_expenses`: Các khoản chi chung của nhóm (`expense_id`, `group_id`, `paid_by`, `amount`, `description`, `split_type`, `expense_date`).
10. `expense_splits`: Chi tiết phần chia tiền của từng người (`split_id`, `expense_id`, `user_id`, `amount`, `percentage`, `is_settled`).
11. `settlements`: Ghi nhận hoàn tất trả nợ (`settlement_id`, `group_id`, `from_user_id`, `to_user_id`, `amount`, `payment_method`, `status`).
12. `notifications`: Thông báo hệ thống và cảnh báo ngân sách (`notification_id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`).

> **Ghi chú kiến trúc:** Tất cả trường tiền tệ đều sử dụng kiểu dữ liệu `DECIMAL(15,0)` chuẩn số nguyên VND, đảm bảo tính toán hoàn toàn không phát sinh sai số làm tròn của số thực dấu chấm động (floating-point error).

---

## 5. DANH SÁCH ĐIỀU HƯỚNG & CẤU TRÚC ROUTING (PHP NATIVE)

### 5.1. Phân hệ Phổ thông & Người dùng (User Routes)
| Trang | Đường dẫn tệp | Quyền truy cập | Mô tả chức năng |
| :--- | :--- | :--- | :--- |
| **Đăng nhập** | `users/login.php` | Public | Form đăng nhập có nút 1-Click Demo nhanh cho Giảng viên |
| **Đăng ký** | `users/registration.php` | Public | Form đăng ký tài khoản mới & tự động tạo ví mặc định |
| **Đăng xuất** | `users/logout.php` | Đã đăng nhập | Hủy session, đăng xuất an toàn |
| **Quên mật khẩu** | `users/forgot_password.php`| Public | Giả lập đặt lại mật khẩu bằng email |
| **Hồ sơ cá nhân** | `users/profile.php` | User | Xem và cập nhật họ tên, SĐT, đổi mật khẩu |
| **Dashboard Tổng quan**| `index.php` | User | Thống kê số dư, 4 thẻ tài chính, cảnh báo ngân sách, biểu đồ thu nhỏ |
| **Quản lý Ví tiền** | `wallets.php` | User | Danh sách ví, tạo ví mới, chuyển tiền liên ví |
| **Quản lý Giao dịch**| `transactions.php` | User | CRUD thu/chi, bộ lọc đa năng, kiểm tra cảnh báo ngân sách |
| **Quản lý Ngân sách**| `budgets.php` | User | Lập định mức, theo dõi progress bar màu Vàng/Đỏ |
| **Quản lý Nhóm** | `groups.php` | User | Danh sách nhóm, tạo nhóm mới, tham gia qua mã mời |
| **Chi tiết Nhóm** | `group_details.php` | User | Ghi chi tiêu, chia tiền 3 cách, giải thuật Greedy, VietQR |
| **Báo cáo & Phân tích**| `reports.php` | User | Biểu đồ Chart.js, Phân tích 50/30/20, Top 3 chi tiêu |
| **Xuất Excel** | `export_excel.php` | User | Xuất dữ liệu giao dịch ra file Excel chuẩn |
| **Xuất PDF** | `export_pdf.php` | User | Mẫu in sao kê báo cáo tài chính định dạng PDF |

### 5.2. Phân hệ Quản trị (Admin Routes)
| Trang | Đường dẫn tệp | Quyền truy cập | Mô tả chức năng |
| :--- | :--- | :--- | :--- |
| **Admin Login** | `admin/admin_login.php` | Public | Đăng nhập Quản trị viên (có nút 1-Click Admin) |
| **Admin Logout**| `admin/admin_logout.php` | Admin | Đăng xuất Quản trị viên |
| **Admin Dashboard**| `admin/index.php` | Admin | Thống kê tổng số User, Ví, Giao dịch, Nhóm |
| **Quản lý User** | `admin/list_users.php` | Admin | Danh sách người dùng, nút Khóa / Mở khóa tài khoản |

---

## 6. PHÂN CÔNG CÔNG VIỆC THÀNH VIÊN NHÓM 10

| Thành viên | Vai trò phụ trách | Chi tiết công việc thực hiện |
| :--- | :--- | :--- |
| **Phan Quốc Minh**<br/>*(Trưởng nhóm)* | **Phân hệ Core: Xác thực, Phân quyền, Ví tiền & Admin** | - Thiết kế kiến trúc tổng thể, mô hình CSDL 12 bảng.<br/>- Xây dựng hệ thống Đăng ký, Đăng nhập (`password_hash`), Đăng xuất, Profile.<br/>- Xây dựng Middleware phân quyền `check_user_status.php` và `check_admin.php`.<br/>- Xây dựng module Quản lý Ví và chức năng Chuyển tiền giữa các ví.<br/>- Xây dựng CRUD Giao dịch & Bộ lọc tìm kiếm đa tiêu chí.<br/>- Xây dựng Admin Dashboard và Quản lý người dùng (Khóa/Mở khóa tài khoản). |
| **Chu Văn Chiến**<br/>*(Thành viên)* | **Phân hệ Nghiệp vụ: Ngân sách, Nhóm, VietQR, Biểu đồ & Chatbot** | - Thiết kế giao diện responsive bằng Bootstrap 5 toàn bộ hệ thống.<br/>- Xây dựng Engine kiểm soát Ngân sách & Cảnh báo hai cấp độ Vàng (80%) và Đỏ (100%).<br/>- Xây dựng Quản lý Nhóm chi tiêu và chia tiền theo 3 hình thức (Chia đều, %, Số tiền chỉ định).<br/>- Cài đặt thuật toán **Greedy Debt Simplification** tối ưu hóa công nợ nhóm.<br/>- Tích hợp sinh mã thanh toán **VietQR NAPAS247** động.<br/>- Xây dựng thuật toán phân tích thói quen tài chính (Quy tắc 50/30/20, Top 3 khoản chi).<br/>- Tích hợp thư viện Chart.js vẽ biểu đồ và Chatbot Trợ lý tài chính. |

---

## 7. KẾT LUẬN GIAI ĐOẠN 1
- Báo cáo phân tích và thiết kế sơ bộ đã hoàn thành trọn vẹn mọi yêu cầu học phần: Xác định rõ ràng Actors, Use Case, 5 Đặc tả Use Case chi tiết, Mô hình DFD Mức 0 & Mức 1, Mô hình ERD 12 bảng chuẩn hóa CSDL, Danh sách Routing và Bảng phân công minh bạch cho từng thành viên.
- Toàn bộ sơ đồ sử dụng cú pháp Mermaid chuẩn, hiển thị trực quan và sẵn sàng in ấn báo cáo.
