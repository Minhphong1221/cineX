# CineX V6.2 — Website đặt vé xem phim 
PHP MVC, PDO và MySQL. Tích hợp V5.1 (đặt ghế) và V5.2 (vé in PDF), nâng cấp nghiệp vụ và quản trị. Chưa đẩy GitHub.

## Cập nhật lên V6.2
- Website chỉ sử dụng PHP OOP MVC, HTML, CSS, JavaScript và MySQL/SQL. Python và Node.js không phải yêu cầu cài đặt/chạy web: đã bỏ các script kiểm thử Python và Node độc lập. Giữ checklist kiểm thử thủ công và công cụ kiểm tra CSDL bằng PHP.
- Thư mục database chỉ còn **cinex.sql**: tạo database, 21 bảng theo schema cuối V6, seed và lịch chiếu demo. Cài mới chỉ import một lần. Không còn script nâng cấp phụ.
- Nếu đang dùng V6/V6.1/V6.1.1 hoạt động bình thường, giữ nguyên CSDL cũ, không import file SQL. Sao lưu source, ảnh upload và config/local.php, sau đó cập nhật source. Không xóa dữ liệu lịch sử đặt vé để cài lại.
- Nếu dùng schema V5 hoặc cũ hơn: V6.2 không migration tự động. Giữ bản sao DB và dùng bản V6 cũ để nâng cấp trước; hoặc cài mới vào một database trống khác. Không xóa DB đang sử dụng.
- File cinex.sql có guard: nếu DB đích đã có bảng, toàn bộ cài đặt bị bỏ qua (kết quả SKIPPED), không ghi đè/tạo seed trùng. Nếu quá trình cài mới bị gián đoạn, kiểm tra lỗi, tạo database trống khác để thử lại; không chạy lại lên schema dở dang.
- Giữ bộ lọc, QR chung/riêng, in PDF, no email, giao diện V6.1.1. Không cần SMTP. Xem docs/V6.1_CHANGES.md và tests/acceptance.md.

## 1. Cài đặt trên Laragon
Yêu cầu PHP 8.1+ (khuyến nghị PHP 8.2–8.4), PDO MySQL, mbstring, fileinfo, openssl, Apache mod_rewrite/AllowOverride All, MySQL 8.0+ (khuyến nghị MySQL 8.4 trên Laragon; MariaDB cần kiểm thử lại).
1. Dừng web khi nâng cấp; sao lưu SQL bằng phpMyAdmin, thư mục code và ảnh upload, config/local.php.
2. Giải nén thư mục cineX vào thư mục www của Laragon. Có thể dùng D:\laragon\www\webphim\cineX như trước.
3. CSDL:
   - Cài mới: mở phpMyAdmin > Import **database/cinex.sql**. File tự tạo database cinex nếu chưa có. Cài một lần bằng tài khoản có quyền tạo database/bảng/thủ tục (root Laragon). Kết quả mong đợi: install_status OK, 43 phim, 20 phòng, 1850 vị trí ghế, có suất chiếu tương lai.
   - Đã có V6 trở lên: giữ nguyên DB, không import thêm SQL.
   - Cài thử mà muốn giữ DB chính: chỉnh đúng hai tên database trong CREATE DATABASE và USE ở đầu file thành cinex_test, rồi chỉnh CINEX_DB_NAME=cinex_test tại bản code kiểm thử. Import chỉ khi DB đích trống. Không ghi đè DB chính.
4. Copy config/local.example.php thành config/local.php. Giữ mật khẩu riêng, không commit. CINEX_DB_HOST=127.0.0.1, CINEX_DB_PORT=3306 (hoặc 3307 tùy máy), CINEX_DB_NAME=cinex, CINEX_DB_USER=root, CINEX_DB_PASS theo máy. Kiểm tra cổng MySQL Laragon/phpMyAdmin; không đổi chung code config.php/Database.php cho từng máy. Tùy chọn CINEX_BASE_URL nếu URL tự nhận sai.
5. Trong Laragon Terminal, cd vào cineX và chạy `php tools/check_install.php`. Chỉ tiếp tục khi cấu trúc đúng; kiểm tra từng WARN về dữ liệu cũ. 
6. Mở http://localhost/webphim/cineX/ (đổi đường dẫn theo thư mục thực). 
7. Không công khai tài khoản demo hoặc config/local.php.

## 2. Dữ liệu demo (cài mới)
Mật khẩu chung **123456**, chỉ cho môi trường đồ án:
| Email | Vai trò |
|---|---|
| admin@cinx.vn | Admin |
| khach@cinx.vn | Khách hàng |
| khach2@cinx.vn | Khách hàng thứ hai |
| staff@cinx.vn | Nhân viên được phân công CineX Parkcity Hà Nội |
43 phim, 10 rạp, 20 phòng, bắp nước, mã giảm giá, banner và 3 hạng membership. Lịch demo tạo cho 7 ngày tính từ ngày import, tùy thời hạn phim và thời gian trong ngày. Xem MOVIE_SOURCES.md; đây là dữ liệu minh họa đồ án, không phải lịch rạp thực tế.
Standard: 126 ghế đơn + 7 ghế đôi (133 bản ghi ghế, 140 chỗ ngồi). Deluxe: 48 ghế đơn + 4 ghế đôi (52 bản ghi, 56 chỗ). Nâng cấp không đổi phòng cũ; Admin > Phòng chiếu > Thêm hàng ghế đôi khi phòng chưa có. Ngày khác có thể dùng phòng khác, không phải lỗi ngày.
Nếu lịch hết hạn, dùng Admin > Phim / Suất chiếu để cập nhật ngày/trạng thái phim và tạo lịch mới. Không import lại chỉ để tạo lịch.

## 3. Nghiệp vụ
- Đăng nhập; chọn phim, suất, loại vé, ghế, combo; checkout tạo giữ ghế 5 phút bằng DB. Hết hạn sẽ không thanh toán được; ghế có thể đặt lại.
- Giá người lớn lấy từ showtimes.Ticket_price; người lớn làm mốc để tính giá học sinh/sinh viên, cao tuổi, hội viên và ghế đôi. Ghế đôi tính 2 lần giá người lớn + 10.000đ. Hạng membership theo chi tiêu đơn đã xác nhận; mức giảm theo thẻ quản trị. Voucher thay ưu đãi phần trăm hạng thành viên, không cộng chồng tùy tiện. Backend tính lại toàn bộ, không tin giá gửi từ trình duyệt.
- QR MoMo chỉ chứa thông tin đơn mô phỏng và đúng số tiền, không phải QR thật chuyển tiền, không kết nối ví. Bấm Đã thanh toán để xác nhận. Backend kiểm tra ghế, trạng thái suất, tồn kho, voucher, số tiền và lưu booking/payment/ticket trong transaction.
- Vé QR nhóm hoặc mã vé individual; PDF logo CineX, thông tin vé, trang in màu. Hồ sơ khách hàng mở lại vé. Top 10 theo doanh thu vé gộp đơn confirmed/payment paid, không tính bắp nước.
- Admin > Đơn đặt vé: lọc, chi tiết, hủy đơn chưa sử dụng trước giờ chiếu. Hủy giả lập làm vô hiệu vé, giải phóng ghế, hoàn kho nếu đơn V6 đã trừ kho, cập nhật payment và voucher; không chuyển tiền thật. Dữ liệu lịch sử V5 không có cờ trừ kho nên không tự cộng kho.
- Admin hoặc nhân viên được phân công rạp > Kiểm tra QR: nhập/scan mã, kiểm tra đơn, xác nhận sử dụng trong khoảng 60 phút trước giờ chiếu đến khi kết thúc; mỗi vé dùng tối đa một lần. Camera phụ thuộc hỗ trợ BarcodeDetector và HTTPS/localhost, dùng máy đọc QR hoặc nhập tay thay thế.
- Admin quản lý phim/thể loại, phòng/ghế, lịch chiếu, sản phẩm, voucher, membership, tài khoản, phân công staff, đánh giá; nhân viên chỉ xem đơn/check-in rạp được gán. Khóa tài khoản vô hiệu hóa phiên cũ ở request tiếp theo.
- Đánh giá dành cho khách đã có đơn confirmed/paid và suất đã kết thúc; admin ẩn/hiện, không xóa lịch sử.

## 4. Thông báo sau đặt vé
V6.1 không gửi email. Vé luôn có thể mở lại trong lịch sử tài khoản và in/lưu PDF. Không cần cấu hình SMTP.
Nếu từng gửi ảnh chụp có mật khẩu ứng dụng hoặc API key, thu hồi/đổi các khóa đó.

## 5. Nghiệm thu
- `php tools/check_install.php`: kết nối, cột & dữ liệu bất thường.
- PowerShell: `Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }`.
- Chạy toàn bộ ca trong tests/acceptance.md. Xem TEST_RESULTS.md để phân biệt kiểm tra tĩnh và kiểm thử cần chạy Laragon.
- Xem docs/ERD.md và docs/V6.1_CHANGES.md; báo cáo Word/Use Case V6 được lưu lịch sử, bổ sung thay đổi nghiệp vụ V6.1 trong tài liệu cập nhật. Các kết quả V5 cũ chỉ nằm trong thư mục lịch sử, không phải bằng chứng V6.

## 6. Giới hạn
Đồ án mô phỏng; không có giao dịch/hoàn tiền thật, đối soát ngân hàng, đổi quà/tích điểm riêng hoặc xác nhận điều kiện vé ưu đãi tại quầy tự động. Không xóa dữ liệu cũ để xử lý lịch trùng. Kiểm thử PHP/MySQL và giao diện thực tế cần môi trường Laragon. Không công khai ảnh poster nếu chưa có quyền sử dụng.

## Giao diện đã cập nhật từ V6.1.1
V6.1.1 trước đó đã sửa hai file `app/views/home/index.php` và `public/css/style.css`. Bốn ô lọc và nút lọc đồng đều 48px, màu sắc tối tím–vàng, hỗ trợ bàn phím, bố cục 5 cột trên desktop, 2 cột trên tablet và 1 cột trên mobile. URL, tên tham số GET, giá trị sắp xếp, backend và CSDL giữ nguyên V6.1. Nếu đã dùng V6.1, chỉ cần chép đè hai file trên, sau đó Ctrl+F5; không import SQL.

Chi tiết bản V6.2: [docs/V6.2_CHANGES.md](docs/V6.2_CHANGES.md).
