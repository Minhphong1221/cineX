# CineX V6.2 – kiểm tra bản gộp database (17/12/2026)

| Hạng mục | Kết quả |
|---|---|
| 21 bảng, các cột PHP check_install yêu cầu | PASS – kiểm tra cấu trúc |
| Dữ liệu mẫu | PASS – 43 phim, 10 rạp, 20 phòng, 1.850 bản ghi ghế, 3 hạng thành viên, 4 tài khoản |
| Liên kết khóa ngoại & số bản ghi ghế từng phòng | PASS – fixture SQLite chuyển đổi cú pháp từ SQL MySQL |
| Mô phỏng vòng lặp tạo lịch | PASS – 480 suất tương lai, 0 trùng thời gian trong cùng phòng (mốc 17/12/2026 22:30) |
| Chỉ một file .sql, không script Python hay Node riêng | PASS – kiểm tra file đóng gói |
| Không đổi PHP/JS vận hành website | PASS – so sánh app/core/public với V6.1.1 |

## Kiểm tra còn lại
Kiểm tra dữ liệu bằng SQLite điều chỉnh cú pháp là kiểm tra hỗ trợ, không phải kết quả import MySQL thật. Không có PHP CLI/MySQL server trong môi trường thực hiện. Cần import vào database trống trên Laragon, kiểm tra install_status, chạy php tools/check_install.php, PHP lint và tests/acceptance.md; kiểm tra import lần hai trả về SKIPPED. Kiểm thử chức năng và giao diện trên Laragon vẫn cần xác nhận như bản V6.1.1. Các báo cáo cũ trong docs là lịch sử, không phải kết quả V6.2. Các script test Python/Node được nhắc ở báo cáo cũ đã loại khỏi gói này.
