# HƯỚNG DẪN KIỂM THỬ VÀ BẢO VỆ GIAI ĐOẠN 1 & 2

**ĐỒ ÁN: HỆ THỐNG QUẢN LÝ TÀI CHÍNH CÁ NHÂN VÀ NHÓM (PERSONAL FINANCE TRACKER)**
- **Môn học:** Lập trình Backend 1 (DoAn_BE1)
- **Địa chỉ chạy:** `http://localhost/Doan_be1`
- **Cơ sở dữ liệu:** `personal_finance` (MariaDB / MySQL XAMPP)

---

## 1. TỔNG KẾT KẾT QUẢ ĐÃ HOÀN THÀNH

### Giai đoạn 1 (Tuần 7) — Phân tích & Thiết kế Sơ bộ
- **Tài liệu nộp báo cáo:** [BaoCao_GiaiDoan1_ThietKeSoBo.md](file:///C:/xampp/htdocs/Doan_be1/docs/BaoCao_GiaiDoan1_ThietKeSoBo.md)
- **Nội dung hoàn tất:**
  1. Xác định 4 nhóm tác nhân (Khách, Người dùng, Admin, Dịch vụ bên thứ ba).
  2. Sơ đồ Use Case tổng thể toàn hệ thống bằng Mermaid.
  3. Đặc tả chi tiết 5 Use Case trọng tâm (Đăng ký & Ví mặc định, Giao dịch & Cảnh báo ngân sách, Chuyển tiền giữa các ví, Thuật toán Greedy chia nợ nhóm, Quản trị Admin khóa tài khoản).
  4. Sơ đồ luồng dữ liệu DFD Mức 0 (Context Diagram) và DFD Mức 1 (Phân rã chức năng).
  5. Sơ đồ thực thể liên kết ERD 12 bảng và quyết định kiến trúc `DECIMAL(15,0)` chống sai số tiền tệ.
  6. Danh mục Router / Endpoint chuẩn kiến trúc PHP Native.
  7. Bảng ma trận phân công công việc chi tiết cho thành viên Nhóm 10 (Phan Quốc Minh, Chu Văn Chiến).

### Giai đoạn 2 (Tuần 8–9) — CSDL & Base Project Runnable
- **Cơ sở dữ liệu:**
  - Script SQL: `Database/personal_finance.sql` đã được import thành công vào MariaDB XAMPP.
  - 12 bảng chuẩn hóa khóa chính, khóa ngoại, UTF8MB4.
  - Dữ liệu mẫu phong phú: 1 Admin, 4 Users, 3 Ví tiền, 13 Danh mục, 20+ Giao dịch, Cảnh báo ngân sách, 1 Nhóm mẫu 4 thành viên.
- **Khung Kiến Trúc Dùng Chung (`includes/` & `models/`):**
  - [connect.php](file:///C:/xampp/htdocs/Doan_be1/models/connect.php): Kết nối CSDL MySQLi, cấu hình múi giờ `Asia/Ho_Chi_Minh`, session.
  - [functions.php](file:///C:/xampp/htdocs/Doan_be1/models/functions.php): Thư viện hàm xử lý tiền VND, tính toán tài chính, thuật toán Greedy Debt, VietQR Generator.
  - [header.php](file:///C:/xampp/htdocs/Doan_be1/includes/header.php): Khung HTML5, Bootstrap 5, Bootstrap Icons, FontAwesome, Google Font Inter, CSS Custom.
  - [navbar.php](file:///C:/xampp/htdocs/Doan_be1/includes/navbar.php): Thanh menu điều hướng responsive, chuông thông báo real-time, menu User profile dropdown.
  - [footer.php](file:///C:/xampp/htdocs/Doan_be1/includes/footer.php): Chân trang bản quyền nhóm 3 sinh viên, nạp Chart.js và SweetAlert2.
  - [alerts.php](file:///C:/xampp/htdocs/Doan_be1/includes/alerts.php): Flash messaging container.
- **Phân Hệ Xác Thực & Quản Lý Tài Khoản (`users/`):**
  - [check_user_status.php](file:///C:/xampp/htdocs/Doan_be1/users/check_user_status.php): Middleware kiểm tra phiên đăng nhập và cưỡng chế ngắt kết nối nếu tài khoản bị khóa (`blocked`).
  - [login.php](file:///C:/xampp/htdocs/Doan_be1/users/login.php): Giao diện đăng nhập hiện đại với **Khối 1-Click Đăng Nhập Nhanh Demo** cho Giảng viên.
  - [registration.php](file:///C:/xampp/htdocs/Doan_be1/users/registration.php): Form đăng ký với validation chặt chẽ, mã hóa mật khẩu bcrypt, tự động tạo ngay "Ví Tiền Mặt" mặc định và gửi thông báo chào mừng.
  - [logout.php](file:///C:/xampp/htdocs/Doan_be1/users/logout.php): Đăng xuất an toàn.
  - [profile.php](file:///C:/xampp/htdocs/Doan_be1/users/profile.php): Xem và cập nhật thông tin cá nhân, đổi mật khẩu.
  - [forgot_password.php](file:///C:/xampp/htdocs/Doan_be1/users/forgot_password.php): Giả lập khôi phục và đặt lại mật khẩu.
- **Phân Hệ Quản Trị Hệ Thống (`admin/`):**
  - [check_admin.php](file:///C:/xampp/htdocs/Doan_be1/admin/check_admin.php): Middleware bảo vệ cổng Admin.
  - [admin_login.php](file:///C:/xampp/htdocs/Doan_be1/admin/admin_login.php): Đăng nhập Admin với nút 1-Click Demo.
  - [admin_logout.php](file:///C:/xampp/htdocs/Doan_be1/admin/admin_logout.php): Đăng xuất Admin.
  - [index.php](file:///C:/xampp/htdocs/Doan_be1/admin/index.php): Bảng điều khiển quản trị hiển thị 6 thẻ thống kê vĩ mô, bảng người dùng mới nhất và thông tin máy chủ.
  - [list_users.php](file:///C:/xampp/htdocs/Doan_be1/admin/list_users.php): Quản lý danh sách người dùng, tìm kiếm đa năng và nút **Khóa / Mở Khóa tài khoản** người dùng ngay lập tức.
- **Dashboard Người Dùng Hoàn Chỉnh (`index.php`):**
  - Chào mừng cá nhân hóa, 4 thẻ thống kê (Tổng tài sản, Thu tháng này, Chi tháng này, Tích lũy ròng).
  - Cảnh báo ngân sách VÀNG ($\ge 80\%$) và ĐỎ ($\ge 100\%$) tự động hiển thị nếu vượt ngưỡng.
  - Danh sách ví tiền hiện có, phân bổ theo quy tắc 50/30/20 kèm lời khuyên tài chính.
  - Danh sách 5 giao dịch gần nhất và biểu đồ tròn Chart.js Donut.

---

## 2. TÀI KHOẢN VÀ MẬT KHẨU DEMO

| Vai trò | Email đăng nhập | Mật khẩu | Chức năng nổi bật |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@gmail.com` | `Admin@123456` | Truy cập `http://localhost/Doan_be1/admin`, xem thống kê, Khóa/Mở khóa User |
| **User A (Trưởng nhóm)** | `user1@gmail.com` | `User@123456` | Có 3 ví, 20+ giao dịch, cảnh báo ngân sách Đỏ danh mục Ăn uống |
| **User B (Thành viên)** | `user2@gmail.com` | `User@123456` | Thành viên nhóm du lịch Đà Lạt |
| **User C (Thành viên)** | `user3@gmail.com` | `User@123456` | Thành viên nhóm du lịch Đà Lạt |
| **User D (Bạn bè)** | `user4@gmail.com` | `User@123456` | Dùng để kiểm thử tính năng Khóa / Mở khóa tài khoản |

---

## 3. KỊCH BẢN 3 PHÚT DEMO NHANH CHO GIẢNG VIÊN

1. **Bước 1: Truy cập trang đăng nhập:**
   - Mở trình duyệt vào: `http://localhost/Doan_be1/users/login.php`
   - Bấm nút **"Phan Quốc Minh (Trưởng nhóm)"** ở khối 1-Click Demo phía dưới.
   - Hệ thống tự động đăng nhập và đưa vào Dashboard: hiển thị tên "Phan Quốc Minh", 4 thẻ tài chính, cảnh báo vượt định mức ngân sách màu ĐỎ danh mục "Ăn uống", và biểu đồ tròn Donut chi tiêu.
2. **Bước 2: Kiểm thử Đăng ký tài khoản mới:**
   - Đăng xuất (`users/logout.php`), bấm "Đăng ký".
   - Nhập thông tin tài khoản mới bất kỳ. Bấm "Hoàn Tất Đăng Ký".
   - Hệ thống tự động mã hóa bcrypt và tự động tạo ngay **"Ví Tiền Mặt" mặc định (0 đ)** trong CSDL.
3. **Bước 3: Kiểm thử Phân quyền & Khóa tài khoản (Admin):**
   - Vào `http://localhost/Doan_be1/admin/admin_login.php`.
   - Bấm nút 1-Click Admin demo để vào Dashboard Admin.
   - Bấm sang "Quản lý Người dùng" (`list_users.php`).
   - Bấm nút **"Khóa tài khoản"** của bất kỳ User nào (ví dụ User 4).
   - Mở tab ẩn danh hoặc tab khác để đăng nhập tài khoản User đó: hệ thống sẽ từ chối ngay lập tức với thông báo *"Tài khoản này đang bị KHÓA bởi Quản trị viên!"*.
   - Bấm "Mở khóa": tài khoản lập tức đăng nhập lại bình thường.
