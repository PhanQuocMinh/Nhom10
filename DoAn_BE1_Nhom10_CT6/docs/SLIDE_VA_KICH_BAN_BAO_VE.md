# DÀN Ý SLIDE THUYẾT TRÌNH, KỊCH BẢN DEMO & BỘ CÂU HỎI BẢO VỆ ĐỒ ÁN

**ĐỒ ÁN: HỆ THỐNG QUẢN LÝ TÀI CHÍNH CÁ NHÂN VÀ NHÓM (PERSONAL FINANCE TRACKER)**
- **Môn học:** Lập trình Backend 1 (DoAn_BE1)
- **Thời lượng thuyết trình:** 15 phút (7 phút slide + 5 phút demo thực tế + 3 phút Q&A)
- **Nhóm 10:**
  1. **Phan Quốc Minh** (Trưởng nhóm / Backend Lead)
  2. **Chu Văn Chiến** (Thành viên / Full-stack & Frontend Lead)

---

## PHẦN 1: DÀN Ý SLIDE THUYẾT TRÌNH (15 SLIDES)

- **Slide 1: Trang tiêu đề**
  * Tên đề tài: Hệ Thống Quản Lý Tài Chính Cá Nhân Và Nhóm (Personal Finance Tracker).
  * Giảng viên hướng dẫn & Danh sách thành viên Nhóm 10: Phan Quốc Minh, Chu Văn Chiến.
- **Slide 2: Đặt vấn đề & Lý do chọn đề tài**
  * Nỗi đau tài chính: Chi tiêu mất kiểm soát cuối tháng; Bài toán chia tiền nhóm phức tạp khi đi du lịch, ở trọ.
  * Giải pháp: Một nền tảng tinh gọn, bảo mật, cảnh báo thông minh và tối ưu hóa chuyển khoản.
- **Slide 3: Kiến trúc Công nghệ & Hạ tầng**
  * Backend: PHP 8.2 thuần (không framework), MySQLi kết nối MariaDB cổng 3306.
  * Frontend: HTML5, Bootstrap 5, Vanilla JS, Chart.js, Bootstrap Icons.
  * Định dạng tiền tệ: VND chuẩn (1.000.000 ₫), Múi giờ Asia/Ho_Chi_Minh.
- **Slide 4: Sơ đồ Use Case tổng thể**
  * Trực quan hóa 4 phân hệ: Auth, Tài chính cá nhân, Chi tiêu nhóm, Quản trị Admin.
- **Slide 5: Mô hình Cơ sở dữ liệu (ERD)**
  * 12 bảng chuẩn hóa.
  * Điểm nhấn kỹ thuật: Dùng `DECIMAL(15,0)` cho tiền tệ chống sai số IEEE 754.
- **Slide 6: Sơ đồ luồng dữ liệu (DFD)**
  * DFD Mức 0 (Sơ đồ ngữ cảnh) và DFD Mức 1 (Phân rã chức năng).
- **Slide 7: Phân hệ Cá nhân - Quản lý Ví & Giao dịch kép**
  * Đa ví (Tiền mặt, Ngân hàng, Ví điện tử).
  * Chuyển tiền liên ví đảm bảo tính nguyên tử (Atomic transaction).
- **Slide 8: Engine Cảnh báo Ngân sách (Budget Alert Engine)**
  * Định mức theo tháng cho từng danh mục.
  * Hai cấp độ cảnh báo: **VÀNG ($\ge 80\%$)** và **ĐỎ ($\ge 100\%$)** hiển thị tức thì.
- **Slide 9: Thuật toán Tối ưu hóa Công nợ Nhóm (Greedy Debt Simplification)**
  * Bài toán $O(N^2)$ chuyển khoản chồng chéo.
  * Giải thuật tham lam ghép cặp chủ nợ lớn nhất với con nợ lớn nhất.
  * Cam kết số giao dịch luôn $\le N - 1$.
- **Slide 10: Tích hợp Thanh toán Nhanh VietQR NAPAS247**
  * Sinh mã QR động chuẩn ngân hàng Việt Nam kèm số tiền và nội dung chuyển khoản tự động.
- **Slide 11: Báo cáo Thống kê & Phân tích 50/30/20**
  * Trực quan hóa 3 loại biểu đồ Chart.js (Donut, Bar 6 tháng, Line 14 ngày).
  * Xuất file Excel (.xls) có BOM tiếng Việt và mẫu in PDF sao kê.
- **Slide 12: Phân hệ Quản trị Admin & Bảo mật**
  * Giám sát vĩ mô hệ thống.
  * Chức năng Khóa (`blocked`) / Mở khóa tài khoản người dùng ngay lập tức.
  * Mã hóa mật khẩu bcrypt `password_hash()`, phòng chống SQL Injection.
- **Slide 13: Bảng phân công công việc 3 thành viên**
  * Ma trận minh bạch trách nhiệm Frontend, Backend, CSDL và Test của từng người.
- **Slide 14: Kết quả Kiểm thử & Đánh giá**
  * 100% Test Cases vượt qua thành công trên môi trường XAMPP.
- **Slide 15: Kết luận & Lời cảm ơn**
  * Tóm tắt giá trị đạt được và sẵn sàng trả lời phản biện của Hội đồng.

---

## PHẦN 2: BẢNG MA TRẬN PHÂN CÔNG THÀNH VIÊN NHÓM 10

| Thành viên | Trách nhiệm chính | Module phụ trách |
| :--- | :--- | :--- |
| **Phan Quốc Minh** *(Trưởng nhóm)* | **Backend Lead & Architecture** | - Thiết kế kiến trúc tổng thể, mô hình CSDL 12 bảng.<br/>- Xây dựng Auth (`password_hash`, session middleware, phân quyền).<br/>- Xây dựng Module Quản lý Ví & Chuyển tiền liên ví.<br/>- Xây dựng CRUD Giao dịch & Bộ lọc tìm kiếm đa năng.<br/>- Xây dựng Admin Portal & Khóa/Mở khóa User. |
| **Chu Văn Chiến** | **Full-stack & Frontend Lead** | - Thiết kế giao diện UI/UX Bootstrap 5 responsive toàn bộ hệ thống.<br/>- Tích hợp biểu đồ Chart.js (Donut, Bar, Line).<br/>- Xây dựng Engine Ngân sách, Cảnh báo Vàng/Đỏ & Phân tích 50/30/20.<br/>- Cài đặt Thuật toán Greedy Debt Simplification & VietQR NAPAS247.<br/>- Xây dựng Chatbot Trợ lý tài chính và xuất báo cáo Excel/PDF. |

---

## PHẦN 3: KỊCH BẢN DEMO THỰC CHIẾN 7 - 10 PHÚT

### Phút 1 - 2: Đăng nhập, Dashboard & Trung tâm Thông Báo - Avatar
- Truy cập `http://localhost/Doan_be1/users/login.php`.
- Bấm nút 1-Click Demo **"Phan Quốc Minh (Trưởng nhóm)"**.
- Giới thiệu Dashboard: 4 thẻ tài chính, cảnh báo ngân sách màu ĐỎ danh mục "Ăn uống" (đã chi 105%), danh sách 3 ví và biểu đồ Chart.js Donut.
- **Trình diễn Thông báo:** Nhấp vào biểu tượng Chuông thông báo trên Navbar, chỉ ra các thông báo chưa đọc có dấu chấm xanh và chữ đậm. Bấm vào một thông báo cảnh báo ngân sách -> hệ thống tự động đánh dấu đã đọc (mất dấu chấm xanh) và chuyển hướng ngay sang trang Ngân sách. Thử xóa 1 thông báo bằng icon thùng rác.
- **Trình diễn Avatar tùy thích:** Bấm vào avatar trên Navbar $\rightarrow$ Chọn "Hồ sơ cá nhân" $\rightarrow$ Chọn một ảnh bất kỳ từ máy $\rightarrow$ Trình duyệt xem trước ảnh tức thì (live preview) $\rightarrow$ Bấm "Lưu ảnh mới" $\rightarrow$ Ảnh đại diện lập tức cập nhật lên Navbar và thẻ hồ sơ.

### Phút 3 - 4: Quản lý Ví & Chuyển tiền liên ví
- Vào trang "Ví tiền" (`wallets.php`).
- Mở modal "Chuyển tiền giữa các ví": chuyển 500.000 ₫ từ Techcombank sang Ví Tiền Mặt.
- Bấm thực hiện: số dư Techcombank giảm 500.000 ₫, Ví Tiền Mặt tăng 500.000 ₫, lịch sử sao kê được cập nhật ngay lập tức.

### Phút 5 - 6: Ghi Giao dịch & Kiểm tra Cảnh báo Ngân sách
- Vào trang "Giao dịch" (`transactions.php`).
- Thử bộ lọc: lọc theo Loại "Khoản Chi", lọc theo ví, lọc theo từ khóa.
- Bấm "+ Ghi Giao Dịch Mới": nhập khoản chi ăn uống 200.000 ₫.
- Hệ thống trừ tiền ví và hiển thị ngay banner cảnh báo ĐỎ vượt định mức.
- Chuyển sang trang "Ngân sách" (`budgets.php`): thanh progress bar màu Đỏ viền nổi bật.

### Phút 7 - 8: Chi Tiêu Nhóm, Giải Thuật Greedy & VietQR
- Vào trang "Nhóm chi tiêu" (`groups.php`) $\rightarrow$ Mở nhóm "Chuyến Du Lịch Đà Lạt 2026".
- Chuyển sang Tab 2 **"Đề xuất thanh toán tối ưu (Greedy)"**:
  * Giới thiệu bảng Net Balance: ai dương tiền, ai âm tiền.
  * Giới thiệu các lệnh chuyển tiền tối ưu do thuật toán sinh ra.
  * Bấm nút **"Mã VietQR"**: Popup hiển thị mã QR NAPAS247 chuẩn với số tiền và nội dung chuyển khoản được sinh tự động.
  * Bấm **"Xác nhận đã trả"**: Khoản nợ lập tức được triệt tiêu và lưu vào lịch sử quyết toán.

### Phút 9: Báo Cáo & Xuất Dữ Liệu
- Vào trang "Báo cáo" (`reports.php`): giới thiệu biểu đồ cột 6 tháng và biểu đồ xu hướng 14 ngày.
- Bấm **"Xuất Excel"**: file `.xls` tải về ngay lập tức, mở trên Excel hiển thị tiếng Việt hoàn hảo không bị lỗi font.
- Bấm **"Xuất / In PDF"**: xem mẫu in sao kê chuẩn A4.

### Phút 10: Phân Quyền Quản Trị Admin & Khóa Tài Khoản
- Vào `admin/admin_login.php`, bấm nút 1-Click Admin.
- Xem bảng điều khiển thống kê vĩ mô.
- Vào "Quản lý Người dùng" $\rightarrow$ Bấm **"Khóa tài khoản"** của User 4.
- Thử đăng nhập User 4: hệ thống chặn và thông báo *"Tài khoản này đang bị KHÓA bởi Quản trị viên!"*.
- Bấm "Mở khóa": tài khoản hoạt động lại bình thường.

---

## PHẦN 4: 15 CÂU HỎI PHẢN BIỆN THƯỜNG GẶP CỦA HỘI ĐỒNG & CÂU TRẢ LỜI MẪU

1. **Hỏi: Tại sao nhóm không dùng Framework như Laravel mà lại dùng PHP thuần?**
   - *Trả lời:* Đồ án thuộc môn học Backend 1 nhằm kiểm tra kiến thức nền tảng vững chắc về ngôn ngữ PHP, kỹ năng tương tác CSDL bằng MySQLi, hiểu sâu về vòng đời Session, kiến trúc phân tầng (Model - View - Includes) và cơ chế xử lý bảo mật thủ công trước khi chuyển sang các framework trừu tượng hóa cao như Laravel ở môn Backend 2.

2. **Hỏi: Dữ liệu tiền tệ lưu bằng kiểu gì và tại sao?**
   - *Trả lời:* Nhóm dùng `DECIMAL(15,0)`. Không dùng `FLOAT` hay `DOUBLE` vì chúng biểu diễn dấu chấm động nhị phân theo chuẩn IEEE 754, gây ra sai số làm tròn (ví dụ 0.1 + 0.2 = 0.30000000000000004). Trong ứng dụng tài chính và thuật toán chia tiền, sai lệch dù chỉ 1 đồng cũng phá vỡ tính toàn vẹn.

3. **Hỏi: Thuật toán Greedy chia nợ nhóm hoạt động như thế nào?**
   - *Trả lời:* Thuật toán tính Net Balance của từng thành viên ($B_u = \text{Tiền đã trả} - \text{Tiền phải chịu}$). Sau đó tách thành 2 nhóm: Con nợ ($B_u < 0$) và Chủ nợ ($B_u > 0$), sắp xếp giảm dần. Mỗi bước lấy con nợ lớn nhất trả cho chủ nợ lớn nhất với số tiền $S = \min(|B_D|, B_C)$. Thuật toán kết thúc sau tối đa $N - 1$ bước, giảm đáng kể so với $O(N^2)$ giao dịch tùy tiện.

4. **Hỏi: Hệ thống phòng chống tấn công SQL Injection bằng cách nào?**
   - *Trả lời:* Toàn bộ các câu truy vấn có dữ liệu từ người dùng đều sử dụng **Prepared Statements** với tham số kiểu rõ ràng (`$stmt->bind_param("isd", ...)`), tách biệt hoàn toàn giữa câu lệnh SQL và dữ liệu đầu vào.

5. **Hỏi: Làm sao đảm bảo giao dịch chuyển tiền liên ví không bị mất tiền nếu server sập giữa chừng?**
   - *Trả lời:* Nhóm sử dụng **Database Transaction** (`$con->begin_transaction()`, `$con->commit()`, `$con->rollback()`). Cả hai thao tác trừ tiền ví nguồn và cộng tiền ví đích phải cùng thành công; nếu có bất kỳ lỗi nào xảy ra, hệ thống tự động rollback lại số dư ban đầu.

6. **Hỏi: Mật khẩu người dùng được lưu trữ như thế nào?**
   - *Trả lời:* Sử dụng hàm chuẩn của PHP `password_hash($pass, PASSWORD_BCRYPT)` sinh salt ngẫu nhiên và hash an toàn. Khi đăng nhập kiểm tra bằng `password_verify()`.

7. **Hỏi: Cơ chế cảnh báo ngân sách hoạt động ra sao?**
   - *Trả lời:* Mỗi khi người dùng thêm một khoản chi tiêu mới (`EXPENSE`), hàm `check_budget_threshold()` lập tức tính tổng chi tiêu của danh mục đó trong tháng hiện tại và so với định mức trong bảng `budgets`. Nếu $\ge 80\%$ sẽ kích hoạt cảnh báo VÀNG, nếu $\ge 100\%$ kích hoạt cảnh báo ĐỎ và lưu vào bảng `notifications`.

8. **Hỏi: File Excel xuất ra tiếng Việt có bị lỗi font không?**
   - *Trả lời:* Không bị lỗi, vì trước khi in nội dung HTML Table, nhóm đã xuất 3 byte UTF-8 BOM (`\xEF\xBB\xBF`). Microsoft Excel khi đọc 3 byte này sẽ tự động chuyển sang bảng mã UTF-8 chuẩn mà không cần người dùng thao tác chuyển đổi font.

9. **Hỏi: Mã VietQR được sinh ra như thế nào?**
   - *Trả lời:* Hệ thống xây dựng hàm `generate_vietqr_url()` dựa trên chuẩn Open API của VietQR NAPAS247: truyền mã BIN ngân hàng, số tài khoản, số tiền đã làm tròn số nguyên và nội dung chuyển khoản mã hóa URL, trả về ảnh QR hiển thị trực tiếp trên trình duyệt.

10. **Hỏi: Làm sao ngăn chặn người dùng bị Admin khóa vẫn tiếp tục sử dụng hệ thống?**
    - *Trả lời:* Middleware `users/check_user_status.php` được gọi ở đầu tất cả các trang người dùng. Mỗi lượt request, middleware không chỉ kiểm tra session mà còn truy vấn cột `user_status` trong CSDL. Nếu trạng thái là `blocked`, session bị hủy ngay lập tức và cưỡng chế chuyển về trang login kèm thông báo cảnh báo.

11. **Hỏi: Quy tắc 50/30/20 được tính toán như thế nào?**
    - *Trả lời:* Nhóm phân loại các danh mục: Ăn uống, Tiền trọ, Đi lại, Hóa đơn vào nhóm "Thiết yếu" (50%); Giải trí, Mua sắm, Du lịch vào nhóm "Sở thích" (30%); phần thu nhập còn lại sau khi trừ chi tiêu được xếp vào nhóm "Tích lũy & Tiết kiệm" (20%). Hệ thống tính tỷ lệ thực tế và đưa ra lời khuyên tương ứng.

12. **Hỏi: Hệ thống có hỗ trợ nhiều người cùng tham gia vào 1 nhóm chi tiêu không?**
    - *Trả lời:* Có. Bảng `groups_table` và `group_members` thiết lập mối quan hệ Many-to-Many giữa `user_table` và `groups_table`. Người dùng có thể tham gia nhiều nhóm khác nhau thông qua mã mời duy nhất `invite_code`.

13. **Hỏi: Làm thế nào để phân trang giao dịch nếu dữ liệu lên đến hàng chục nghìn bản ghi?**
    - *Trả lời:* Sử dụng mệnh đề `LIMIT offset, row_count` trong câu lệnh SQL kết hợp với tham số `page` trên URL để chỉ lấy đúng số lượng bản ghi cần hiển thị, tránh tải toàn bộ dữ liệu vào bộ nhớ RAM.

14. **Hỏi: Nhóm giải quyết vấn đề chia tiền bị dư số lẻ như thế nào?**
    - *Trả lời:* Khi chia đều số tiền không chia hết cho $N$ người (ví dụ 100.000 ₫ cho 3 người = 33.333,33 ₫), hệ thống làm tròn số nguyên đơn vị đồng và dồn toàn bộ phần tiền dư còn lại vào người cuối cùng, đảm bảo tổng các phần chia luôn bằng đúng 100% số tiền chi ra.

15. **Hỏi: Đồ án này có thể phát triển tiếp thành sản phẩm thương mại thực tế không?**
    - *Trả lời:* Hoàn toàn có thể. Nhóm dự kiến chuyển đổi phần Backend thành RESTful API, triển khai cơ sở dữ liệu trên cloud (MySQL / PostgreSQL), tích hợp Open Banking để tự động đồng bộ biến động số dư ngân hàng và phát triển ứng dụng di động đa nền tảng Flutter.
