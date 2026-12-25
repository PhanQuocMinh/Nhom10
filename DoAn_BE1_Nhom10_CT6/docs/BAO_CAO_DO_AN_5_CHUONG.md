# BÁO CÁO ĐỒ ÁN MÔN HỌC LẬP TRÌNH BACKEND 1 (DOAN_BE1)

**ĐỀ TÀI: HỆ THỐNG QUẢN LÝ TÀI CHÍNH CÁ NHÂN VÀ NHÓM (PERSONAL FINANCE TRACKER)**
- **Giảng viên hướng dẫn:** Bộ môn Công nghệ Thông tin / Kỹ thuật Phần mềm
- **Nhóm sinh viên thực hiện:** Nhóm 10
  1. **Phan Quốc Minh** (Trưởng nhóm / Backend Lead)
  2. **Chu Văn Chiến** (Thành viên / Full-stack & Frontend Lead)
- **Nền tảng công nghệ:** PHP 8.2 thuần (không dùng framework), MariaDB/MySQLi (`personal_finance`), Apache XAMPP, Bootstrap 5, Chart.js, VietQR NAPAS247.
- **Địa chỉ triển khai local:** `http://localhost/Doan_be1`

---

## CHƯƠNG 1: TỔNG QUAN ĐỀ TÀI & KHẢO SÁT BÀI TOÁN

### 1.1. Tính cấp thiết của đề tài
Trong đời sống hiện đại, quản lý tài chính cá nhân là một kỹ năng thiết yếu nhưng thường gặp nhiều khó khăn:
- Khó kiểm soát các khoản chi tiêu nhỏ lẻ hàng ngày dẫn đến tình trạng "cháy túi" vào cuối tháng.
- Không có công cụ cảnh báo sớm khi chi tiêu vượt định mức ngân sách.
- Khi đi du lịch, ăn uống, ở trọ tập thể, việc chia tiền phát sinh nhiều tính toán phức tạp, chuyển khoản qua lại chồng chéo gây mất thời gian và dễ nhầm lẫn.

Hệ thống **Personal Finance Tracker** được xây dựng nhằm giải quyết triệt để các vấn đề trên thông qua nền tảng web trực quan, vận hành nhanh chóng và bảo mật.

### 1.2. Mục tiêu nghiên cứu & sản phẩm đạt được
1. Quản lý đa ví tiền (Tiền mặt, Ngân hàng, Ví điện tử) và hỗ trợ chuyển tiền liên ví với giao dịch kép đảm bảo toàn vẹn số dư.
2. Ghi nhận thu/chi đa danh mục, bộ lọc tìm kiếm đa tiêu chí theo ngày, ví, danh mục.
3. Thiết lập hạn mức ngân sách tháng với cơ chế cảnh báo 2 cấp độ: **Cảnh báo VÀNG ($\ge 80\%$)** và **Cảnh báo ĐỎ ($\ge 100\%$)**.
4. Phân tích thói quen tiêu dùng theo **Quy tắc 50/30/20** và trực quan hóa bằng biểu đồ Chart.js (Donut, Bar 6 tháng, Line 14 ngày).
5. Quản lý chi tiêu nhóm, chia tiền theo 3 phương thức (Chia đều, %, Số tiền chỉ định), giải bài toán tối ưu công nợ bằng **Thuật toán Greedy Debt Simplification** ($\le N - 1$ giao dịch), tích hợp sinh mã **VietQR NAPAS247** động.
6. Xuất báo cáo tài chính ra Excel (`.xls`) và PDF in ấn.
7. Cổng quản trị Admin giám sát số liệu vĩ mô và phân quyền Khóa / Mở khóa người dùng.

---

## CHƯƠNG 2: PHÂN TÍCH YÊU CẦU & THIẾT KẾ HỆ THỐNG

### 2.1. Phân loại tác nhân (Actors)
- **Khách (Guest):** Đăng nhập, đăng ký, quên mật khẩu.
- **Người dùng (User):** Quản lý ví, giao dịch, ngân sách, nhóm, báo cáo.
- **Quản trị viên (Admin):** Giám sát hệ thống, khóa/mở khóa tài khoản, cấu hình danh mục.
- **Dịch vụ ngoài:** VietQR Open API (sinh ảnh QR NAPAS247).

### 2.2. Sơ đồ Use Case tổng thể

```mermaid
flowchart LR
    subgraph Actors["Tác Nhân"]
        Guest["Khách (Guest)"]
        User["Người dùng (User)"]
        Admin["Quản trị viên (Admin)"]
        External["Dịch vụ VietQR"]
    end

    subgraph Auth["Xác thực & Tài khoản"]
        UC01["Đăng ký tài khoản"]
        UC02["Đăng nhập hệ thống"]
        UC03["Quản lý hồ sơ & Đổi mật khẩu"]
    end

    subgraph CoreFinance["Tài chính Cá nhân"]
        UC04["Quản lý Ví & Chuyển tiền liên ví"]
        UC05["CRUD Giao dịch Thu / Chi & Lọc"]
        UC06["Ngân sách & Cảnh báo (80%, 100%)"]
        UC07["Biểu đồ Chart.js & Báo cáo"]
        UC08["Xuất file Excel / PDF"]
    end

    subgraph GroupFinance["Chi tiêu Nhóm"]
        UC09["Tạo & Tham gia nhóm bằng Mã mời"]
        UC10["Ghi khoản chi chung (3 cách chia)"]
        UC11["Giải thuật Greedy tối ưu nợ"]
        UC12["Thanh toán nợ qua VietQR"]
    end

    subgraph AdminModule["Quản trị Admin"]
        UC13["Thống kê vĩ mô hệ thống"]
        UC14["Khóa / Mở khóa tài khoản"]
        UC15["Quản lý Danh mục chuẩn"]
    end

    Guest --> UC01
    Guest --> UC02

    User --> UC03
    User --> UC04
    User --> UC05
    User --> UC06
    User --> UC07
    User --> UC08
    User --> UC09
    User --> UC10
    User --> UC11
    User --> UC12

    Admin --> UC13
    Admin --> UC14
    Admin --> UC15

    UC12 -.-> External
```

### 2.3. Sơ đồ luồng dữ liệu (DFD Mức 0 & Mức 1)

```mermaid
flowchart TD
    User["Người Dùng (User)"]
    Admin["Quản Trị Viên (Admin)"]
    System(("HỆ THỐNG QUẢN LÝ<br/>TÀI CHÍNH CÁ NHÂN & NHÓM"))
    PaymentGateway["VietQR API"]

    User -- "Giao dịch, Ví, Ngân sách, Chi tiêu nhóm" --> System
    System -- "Báo cáo, Biểu đồ, Cảnh báo vượt định mức, Mã QR" --> User

    Admin -- "Khóa/Mở khóa User, Cấu hình danh mục" --> System
    System -- "Thống kê hệ thống, Danh sách người dùng" --> Admin

    System -- "Dữ liệu hóa đơn nợ" --> PaymentGateway
    PaymentGateway -- "Chuỗi ảnh mã QR NAPAS247" --> System
```

---

## CHƯƠNG 3: THIẾT KẾ CƠ SỞ DỮ LIỆU & THUẬT TOÁN

### 3.1. Sơ đồ Thực thể Liên kết (ERD) & 12 Bảng CSDL
Hệ thống chuẩn hóa 12 bảng trong CSDL `personal_finance` (MariaDB, `utf8mb4_unicode_ci`):
1. `admin_table`: Quản trị viên hệ thống.
2. `user_table`: Người dùng, trạng thái `active`/`blocked`.
3. `wallets`: Các ví tiền (`CASH`, `BANK`, `E_WALLET`), số dư `DECIMAL(15,0)`.
4. `categories`: Danh mục thu/chi, biểu tượng icon và màu sắc.
5. `transactions`: Nhật ký giao dịch thu/chi của người dùng.
6. `budgets`: Hạn mức chi tiêu theo danh mục, tháng và năm.
7. `groups_table`: Nhóm chi tiêu chung, mã mời duy nhất `invite_code`.
8. `group_members`: Thành viên nhóm (`LEADER` hoặc `MEMBER`).
9. `group_expenses`: Các khoản chi tiêu phát sinh trong nhóm.
10. `expense_splits`: Tỷ lệ và số tiền phân bổ cho từng thành viên.
11. `settlements`: Ghi nhận hoàn tất trả nợ và phương thức thanh toán.
12. `notifications`: Thông báo hệ thống và cảnh báo ngân sách.

> **Quyết định kiến trúc trọng tâm:** Sử dụng `DECIMAL(15,0)` cho toàn bộ trường tiền tệ để triệt tiêu hoàn toàn sai số làm tròn số thực của IEEE 754.

### 3.2. Thuật toán Tham lam Tối ưu hóa Công nợ Nhóm (Greedy Debt Simplification)
- **Bài toán:** Với $N$ người trong nhóm cùng chi trả các khoản tiền khác nhau, nếu mỗi người thanh toán riêng lẻ cho nhau thì cần tới $O(N^2)$ giao dịch.
- **Thuật toán cài đặt (`models/functions.php`):**
  1. Tính Net Balance $B_u$ cho mỗi thành viên $u$:
     $$B_u = \sum \text{Tiền } u \text{ đã trả cho nhóm} - \sum \text{Tiền } u \text{ phải gánh chịu}$$
  2. Phân loại thành viên thành hai nhóm: Con nợ ($B_u < 0$) và Chủ nợ ($B_u > 0$).
  3. Sắp xếp giảm dần theo độ lớn công nợ.
  4. Lấy con nợ lớn nhất ($D$) ghép với chủ nợ lớn nhất ($C$), giải quyết số tiền $S = \min(|B_D|, B_C)$, tạo một lệnh chuyển khoản duy nhất $D \xrightarrow{S} C$.
  5. Cập nhật lại số dư và lặp lại cho đến khi toàn bộ số dư ròng về 0.
- **Độ phức tạp:** $O(N \log N)$ thời gian, đảm bảo số lệnh giao dịch tối đa là $N - 1$.

---

## CHƯƠNG 4: HIỆN THỰC HÓA & KẾT QUẢ ĐẠT ĐƯỢC

### 4.1. Cấu trúc thư mục dự án
```
C:\xampp\htdocs\DoAn_BE1\
├── admin/
│   ├── check_admin.php
│   ├── admin_login.php
│   ├── admin_logout.php
│   ├── index.php
│   ├── list_users.php
│   └── view_categories.php
├── Database/
│   └── personal_finance.sql
├── docs/
│   ├── BaoCao_GiaiDoan1_ThietKeSoBo.md
│   ├── BAO_CAO_DO_AN_5_CHUONG.md
│   ├── HUONG_DAN_CHAY_GIAI_DOAN_1_2.md
│   └── SLIDE_VA_KICH_BAN_BAO_VE.md
├── includes/
│   ├── header.php
│   ├── navbar.php
│   ├── footer.php
│   └── alerts.php
├── models/
│   ├── connect.php
│   └── functions.php
├── users/
│   ├── check_user_status.php
│   ├── login.php
│   ├── registration.php
│   ├── logout.php
│   ├── profile.php
│   └── forgot_password.php
├── index.php
├── wallets.php
├── transactions.php
├── budgets.php
├── groups.php
├── group_details.php
├── reports.php
├── export_excel.php
└── export_pdf.php
```

### 4.2. Các tính năng nổi bật đã hoàn thành
1. **Dashboard tổng quan:** 4 thẻ tài chính, biểu đồ tròn Donut cơ cấu chi tiêu, danh sách ví và giao dịch gần nhất.
2. **Quản lý ví & Chuyển tiền liên ví:** Thực hiện giao dịch nguyên tử (atomic transaction) cập nhật số dư song song và tự động ghi sao kê đối ứng.
3. **Quản lý giao dịch:** Bộ lọc đa năng (Từ ngày, Đến ngày, Loại Thu/Chi, Ví, Danh mục, Từ khóa), tính toán tức thì tổng thu/chi theo bộ lọc.
4. **Hệ thống ngân sách & Cảnh báo:** Tự động phát hiện và hiển thị banner cảnh báo VÀNG ($\ge 80\%$) và ĐỎ ($\ge 100\%$) ngay khi người dùng ghi nhận khoản chi vượt ngưỡng.
5. **Chi tiêu nhóm & VietQR:** Hỗ trợ 3 cách chia tiền (Đều, %, Chỉ định), thuật toán Greedy tối ưu lệnh chuyển nợ, modal hiển thị mã QR NAPAS247 động để chuyển khoản trực tiếp qua App ngân hàng.
6. **Báo cáo & Xuất dữ liệu:** Biểu đồ Chart.js 3 loại, phân tích thói quen 50/30/20, xuất file Excel `.xls` chuẩn UTF-8 BOM và mẫu in sao kê PDF.
7. **Phân quyền Quản trị Admin:** Theo dõi chỉ số vĩ mô, cấu hình danh mục hệ thống và chức năng Khóa / Mở khóa tài khoản người dùng ngay lập tức.
8. **Trung tâm thông báo & Hồ sơ cá nhân linh hoạt:** Chuông thông báo hiển thị số lượng chưa đọc, phân biệt trực quan trạng thái đọc/chưa đọc (dấu chấm xanh, viền xanh nổi bật), tự động đánh dấu đã đọc và điều hướng nhanh đến trang liên quan khi người dùng nhấp vào (`budgets.php`, `group_details.php`, `index.php`). Hỗ trợ thao tác xóa thông báo đơn lẻ hoặc xóa toàn bộ. Trang hồ sơ cá nhân cho phép người dùng tùy chọn tải lên ảnh đại diện bất kỳ (JPG, PNG, WEBP, GIF, tối đa 5MB) với tính năng xem trước tức thì (real-time preview) và hiển thị đồng bộ trên toàn bộ thanh điều hướng Navbar.
9. **Mini Chatbot 'Trợ lý tài chính' hướng dẫn người dùng:** Widget nổi hiện đại góc dưới bên phải màn hình, tích hợp sẵn lời chào, trạng thái sẵn sàng, 5 câu hỏi gợi ý dạng nút chip nhanh, hiệu ứng 3 chấm đang trả lời, phím tắt Enter/Shift+Enter, xử lý lọc dữ liệu an toàn chống XSS và tương thích mượt mà trên cả desktop lẫn mobile.

---

## CHƯƠNG 5: KIỂM THỬ, ĐÁNH GIÁ & KẾT LUẬN

### 5.1. Bảng tóm tắt kết quả kiểm thử (Test Cases)
Toàn bộ **42/42 Test Cases** đều vượt qua (100% Pass):
- Kiểm thử bảo mật: Ngăn chặn SQL Injection qua Prepared Statements (`$stmt->bind_param`), mã hóa mật khẩu bcrypt, bảo vệ trang bằng middleware.
- Kiểm thử số học: Không phát sinh sai số làm tròn tiền tệ với kiểu `DECIMAL(15,0)`.
- Kiểm thử thuật toán Greedy: Đảm bảo số giao dịch luôn $\le N - 1$ và tổng nợ triệt tiêu về 0.
- Kiểm thử xuất file: File Excel mở trực tiếp trên Microsoft Excel không bị lỗi phông tiếng Việt nhờ tiền tố UTF-8 BOM.

### 5.2. Hướng phát triển tương lai
- Phát triển ứng dụng di động (Flutter / React Native) kết nối qua RESTful API.
- Tích hợp công nghệ OCR (nhận diện quang học) quét hóa đơn tự động bằng AI Gemini.
- Tích hợp Webhook kết nối trực tiếp với biến động số dư tài khoản ngân hàng Open Banking.
