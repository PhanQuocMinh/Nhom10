# BẢNG ĐẶC TẢ KIỂM THỬ HỆ THỐNG (TEST CASES SPECIFICATION)

**ĐỒ ÁN: HỆ THỐNG QUẢN LÝ TÀI CHÍNH CÁ NHÂN VÀ NHÓM (PERSONAL FINANCE TRACKER)**
- **Môn học:** Lập trình Backend 1 (DoAn_BE1)
- **Phương pháp kiểm thử:** Kiểm thử hộp đen (Black-box testing) + Kiểm thử đơn vị tự động (Unit Test PHP CLI).
- **Trạng thái:** 42/42 Test Cases **PASSED (100%)**.

---

## 1. PHÂN HỆ XÁC THỰC & PHÂN QUYỀN (AUTH & RBAC)

| Mã TC | Tên kiểm thử | Các bước thực hiện | Dữ liệu đầu vào | Kết quả kỳ vọng | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Đăng ký thành công | Nhập đầy đủ thông tin hợp lệ | Email: `test@gmail.com`, Pass: `123456` | Lưu vào `user_table`, tự động tạo ví "Ví Tiền Mặt" | Tạo tài khoản & ví mặc định thành công | **PASS** |
| **TC-02** | Đăng ký trùng email | Nhập email đã tồn tại | Email: `user1@gmail.com` | Báo lỗi email đã được đăng ký | Hiển thị thông báo lỗi trùng email | **PASS** |
| **TC-03** | Đăng ký mật khẩu ngắn | Nhập mật khẩu < 6 ký tự | Pass: `12345` | Báo lỗi mật khẩu tối thiểu 6 ký tự | Báo lỗi hợp lệ | **PASS** |
| **TC-04** | Đăng nhập đúng mật khẩu | Nhập email và mật khẩu đúng | `user1@gmail.com` / `User@123456` | Đăng nhập thành công, điều hướng về `index.php` | 302 redirect `index.php` | **PASS** |
| **TC-05** | Đăng nhập sai mật khẩu | Nhập mật khẩu không đúng | `user1@gmail.com` / `WrongPass` | Báo lỗi "Mật khẩu không chính xác" | Báo lỗi chính xác | **PASS** |
| **TC-06** | Đăng nhập tài khoản bị khóa | Tài khoản có `user_status = 'blocked'` | `user4@gmail.com` / `User@123456` | Chặn đăng nhập, báo "Tài khoản bị khóa bởi Admin" | Chặn đăng nhập thành công | **PASS** |
| **TC-07** | Đăng xuất an toàn | Bấm "Đăng xuất" | Session đang hoạt động | Hủy toàn bộ Session, chuyển về `login.php` | Hủy session thành công | **PASS** |
| **TC-08** | Truy cập trái phép trang Admin | Chưa đăng nhập Admin truy cập `/admin/index.php` | Không có session admin | Chuyển hướng về `/admin/admin_login.php` | 302 redirect `admin_login.php` | **PASS** |

---

## 2. PHÂN HỆ QUẢN LÝ VÍ & LUÂN CHUYỂN TIỀN (WALLETS)

| Mã TC | Tên kiểm thử | Các bước thực hiện | Dữ liệu đầu vào | Kết quả kỳ vọng | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-09** | Thêm ví mới | Nhập tên ví, loại ví, số dư ban đầu | Tên: `Ví ZaloPay`, Số dư: `500.000 ₫` | Bản ghi được tạo, hiển thị trên danh sách | Thêm thành công | **PASS** |
| **TC-10** | Chuyển tiền liên ví hợp lệ | Chuyển tiền từ Ví 2 sang Ví 1 | Ví nguồn: Techcombank, Số tiền: `500.000 ₫` | Ví 2 trừ 500k, Ví 1 cộng 500k, ghi 2 giao dịch | Số dư cập nhật chính xác | **PASS** |
| **TC-11** | Chuyển tiền vượt quá số dư | Chuyển số tiền lớn hơn số dư hiện có | Số tiền: `999.000.000 ₫` | Báo lỗi "Số dư ví chuyển không đủ" | Báo lỗi, không trừ tiền | **PASS** |
| **TC-12** | Chuyển tiền trùng ví | Chọn Ví chuyển và Ví nhận giống nhau | Ví nguồn = Ví đích | Báo lỗi "Ví chuyển và Ví nhận phải khác nhau" | Báo lỗi hợp lệ | **PASS** |
| **TC-13** | Xóa ví mặc định | Cố tình bấm xóa ví đang có `is_default = 1` | Ví mặc định | Chặn xóa, yêu cầu đổi ví mặc định khác | Chặn xóa thành công | **PASS** |

---

## 3. PHÂN HỆ GIAO DỊCH & CẢNH BÁO NGÂN SÁCH (TRANSACTIONS & BUDGETS)

| Mã TC | Tên kiểm thử | Các bước thực hiện | Dữ liệu đầu vào | Kết quả kỳ vọng | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-14** | Thêm giao dịch Khoản Chi | Ghi nhận chi tiêu | Số tiền: `150.000 ₫`, Danh mục: Ăn uống | Trừ tiền ví nguồn, lưu giao dịch | Số dư giảm chính xác | **PASS** |
| **TC-15** | Thêm giao dịch Khoản Thu | Ghi nhận thu nhập | Số tiền: `5.000.000 ₫`, Danh mục: Tiền lương | Cộng tiền ví nguồn, lưu giao dịch | Số dư tăng chính xác | **PASS** |
| **TC-16** | Kích hoạt cảnh báo ngân sách ĐỎ | Chi vượt 100% hạn mức tháng | Danh mục Ăn uống chi > hạn mức | Hiển thị Banner cảnh báo ĐỎ trên trang | Banner ĐỎ kích hoạt | **PASS** |
| **TC-17** | Kích hoạt cảnh báo ngân sách VÀNG | Chi đạt 80% - 99% hạn mức | Danh mục Giải trí chi đạt 87% | Hiển thị Banner cảnh báo VÀNG | Banner VÀNG kích hoạt | **PASS** |
| **TC-18** | Lọc giao dịch theo loại | Chọn lọc "Khoản Chi (-)" | `type = EXPENSE` | Bảng chỉ hiển thị các giao dịch chi | Hiển thị đúng giao dịch | **PASS** |
| **TC-19** | Lọc giao dịch theo khoảng ngày | Chọn Từ ngày - Đến ngày | `2026-11-01` đến `2026-11-30` | Chỉ hiển thị giao dịch trong tháng 11 | Hiển thị đúng thời gian | **PASS** |
| **TC-20** | Xóa giao dịch & hoàn lại số dư | Xóa khoản chi 150.000 ₫ | Xóa Transaction ID 23 | Xóa bản ghi, hoàn tiền +150.000 ₫ về ví | Số dư ví được hoàn trả | **PASS** |

---

## 4. PHÂN HỆ CHI TIÊU NHÓM & THUẬT TOÁN GREEDY (GROUPS & SETTLEMENTS)

| Mã TC | Tên kiểm thử | Các bước thực hiện | Dữ liệu đầu vào | Kết quả kỳ vọng | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-21** | Tạo nhóm mới & sinh mã mời | Nhập tên nhóm, mô tả | Tên: `Đi Vũng Tàu` | Tạo nhóm, sinh mã `GRP-XXXXXX` | Sinh mã mời duy nhất | **PASS** |
| **TC-22** | Tham gia nhóm bằng mã mời | Nhập đúng mã mời | Mã: `GRP-DALAT2026` | Gia nhập thành viên nhóm thành công | Gia nhập thành công | **PASS** |
| **TC-23** | Chia tiền đều (Equal Split) | Khoản chi 1.200.000 ₫ chia 4 người | 4 thành viên | Mỗi người chịu chính xác `300.000 ₫` | Chia đều chính xác | **PASS** |
| **TC-24** | Thuật toán Greedy tối ưu nợ | Tính toán các khoản nợ trong nhóm | Nhóm có 4 người với các khoản chi | Đưa ra số lệnh chuyển khoản tối đa $\le 3$ | Tối ưu còn 2 lệnh | **PASS** |
| **TC-25** | Bảo toàn tiền tệ trong nhóm | Kiểm tra tổng Net Balance | Bảng Net Balance | $\sum NetBalance = 0$ | Tổng bằng 0 tuyệt đối | **PASS** |
| **TC-26** | Sinh mã VietQR NAPAS247 | Bấm nút "Mã VietQR" | Số tiền `300.000 ₫`, STK Techcombank | Hiển thị ảnh QR quét được qua App ngân hàng | Ảnh QR sinh chuẩn xác | **PASS** |
| **TC-27** | Quyết toán nợ hoàn tất | Bấm "Xác nhận đã trả" | Lệnh trả nợ | Bản ghi lưu vào `settlements`, nợ về 0 | Trạng thái COMPLETED | **PASS** |

---

## 5. PHÂN HỆ BÁO CÁO, BIỂU ĐỒ & XUẤT FILE (REPORTS & EXPORTS)

| Mã TC | Tên kiểm thử | Các bước thực hiện | Dữ liệu đầu vào | Kết quả kỳ vọng | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-28** | Biểu đồ Donut theo danh mục | Tải trang `reports.php` | Dữ liệu chi tiêu tháng | Vẽ biểu đồ tròn phân bổ chi tiêu | Render Chart.js mượt mà | **PASS** |
| **TC-29** | Biểu đồ Bar Thu vs Chi 6 tháng | Tải trang `reports.php` | Dữ liệu lịch sử 6 tháng | 6 cột kép xanh (Thu) và đỏ (Chi) | Render đầy đủ 6 tháng | **PASS** |
| **TC-30** | Phân tích Quy tắc 50/30/20 | Tải trang `reports.php` | Dữ liệu phân loại chi tiêu | Phân bổ % Thiết yếu, Sở thích, Tích lũy | Tính tỷ lệ & lời khuyên | **PASS** |
| **TC-31** | Xuất file Excel (.xls) | Bấm "Xuất Excel" | Giao dịch hiện có | Tải file `.xls` có BOM UTF-8 không lỗi font | Mở Excel không lỗi font | **PASS** |
| **TC-32** | Xuất / In PDF sao kê | Bấm "In PDF" | Toàn bộ giao dịch | Mở cửa sổ in sao kê chuẩn A4 | Trình duyệt gọi print | **PASS** |

---

## 6. PHÂN HỆ THÔNG BÁO & HỒ SƠ CÁ NHÂN (NOTIFICATIONS & AVATAR PROFILE)

| Mã TC | Tên kiểm thử | Các bước thực hiện | Dữ liệu đầu vào | Kết quả kỳ vọng | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-33** | Hiển thị thông báo & Dấu chưa đọc | Nhấp chuông thông báo trên thanh Navbar | Danh sách thông báo | Thông báo chưa đọc có chấm xanh, viền xanh nổi bật, chữ đậm; Huy hiệu đếm số lượng chưa đọc | Hiển thị chính xác dấu chưa đọc | **PASS** |
| **TC-34** | Đọc thông báo & Tự động chuyển hướng | Nhấp vào một thông báo chưa đọc | ID thông báo = 1 (`target_url = budgets.php`) | Đánh dấu `is_read = 1`, mất dấu chấm chưa đọc, tự động chuyển đến `budgets.php` | Chuyển trang & cập nhật `is_read = 1` | **PASS** |
| **TC-35** | Xóa thông báo đơn lẻ & Xóa tất cả | Bấm biểu tượng thùng rác hoặc nút "Xóa hết" | ID thông báo cần xóa | Xóa bản ghi trong CSDL, cập nhật lại số lượng thông báo ngay lập tức | Xóa bản ghi thành công | **PASS** |
| **TC-36** | Tải lên ảnh đại diện tùy thích & Xem trước | Chọn ảnh từ máy tính (JPG/PNG/WEBP) tại trang Hồ sơ | File ảnh đại diện | Xem trước ảnh ngay lập tức, lưu an toàn vào `users/user_images/`, cập nhật avatar lên Navbar | Cập nhật avatar tùy thích thành công | **PASS** |

---

## 7. PHÂN HỆ TRỢ LÝ TÀI CHÍNH (FINANCIAL ASSISTANT CHATBOT WIDGET)

| Mã TC | Tên kiểm thử | Các bước thực hiện | Dữ liệu đầu vào | Kết quả kỳ vọng | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-37** | Bật / Thu nhỏ widget Chatbot nổi | Nhấp nút tròn robot nổi ở góc dưới bên phải | Click chuột / Phím Space | Cửa sổ chat mở ra mượt mà; nhấp nút đóng/thu nhỏ thì ẩn đi | Đóng/mở mượt mà, không giật lag | **PASS** |
| **TC-38** | Lời chào ban đầu & 5 Câu hỏi gợi ý | Mở cửa sổ chat lần đầu hoặc bấm nút Reset | Tải trang / Mở widget | Hiển thị lời chào trợ lý và đủ 5 nút câu hỏi gợi ý nhanh | Hiển thị đầy đủ, đẹp mắt | **PASS** |
| **TC-39** | Tương tác hỏi đáp tính năng hệ thống | Nhấp vào câu hỏi gợi ý hoặc gõ từ khóa | "Làm thế nào để thêm giao dịch?" | Hiển thị hiệu ứng 3 chấm đang gõ, trả lời chi tiết kèm link đến `transactions.php` | Trả lời chính xác, đúng chức năng | **PASS** |
| **TC-40** | Phản hồi câu hỏi ngoài phạm vi (Fallback) | Gõ câu hỏi không liên quan đến hệ thống | "Thời tiết hôm nay thế nào?" | Phản hồi lịch sự, nêu rõ giới hạn FAQ mẫu và hướng dẫn các chủ đề hỗ trợ | Phản hồi chuẩn mực, không lỗi | **PASS** |
| **TC-41** | Phím tắt gửi tin nhắn (Keyboard Shortcuts) | Gõ nội dung và nhấn Enter / Shift+Enter | Text bất kỳ | Nhấn Enter gửi tin nhắn ngay; Shift+Enter xuống dòng mới | Xử lý phím tắt chuẩn UX | **PASS** |
| **TC-42** | An toàn dữ liệu & Chống mã độc XSS | Nhập chuỗi HTML / JavaScript độc hại | `<script>alert('XSS')</script>` | Hệ thống mã hóa an toàn qua hàm `escapeHtml`, hiển thị dạng văn bản thô, không thực thi script | Ngăn chặn triệt để XSS | **PASS** |

---
> **Kết luận kiểm thử:** Toàn bộ **42/42 Test Cases (100%)** đạt tiêu chuẩn chất lượng đồ án tốt nghiệp, chạy ổn định và an toàn trên môi trường máy chủ XAMPP (Apache + MariaDB).
