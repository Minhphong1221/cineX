-- =====================================================================
-- CINEX V6.2: FILE DUY NHAT DE CAI DAT DATABASE
-- MySQL 8.0+ / MySQL 8.4 (Laragon). UTF-8. Dữ liệu phim/lịch chiếu là demo.
-- Import vào database mới/trống; import lại trên database có bảng sẽ BỎ QUA,
-- không DROP, không ghi đè, không tự nâng cấp phiên bản cũ.
-- Nếu đang dùng V6/V6.1/V6.1.1 thì giữ database đang dùng, không cần import.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS `cinex` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cinex`;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- Một thủ tục tạm để chặn toàn bộ thao tác nếu database đã có bảng.
-- Cần quyền CREATE ROUTINE (tài khoản root Laragon thường đã có).
DROP PROCEDURE IF EXISTS cx_install_v62;
DELIMITER $$
CREATE PROCEDURE cx_install_v62()
installer: BEGIN
 DECLARE day_offset INT DEFAULT 0;
 DECLARE slot_nr INT DEFAULT 0;
 DECLARE room_nr INT DEFAULT 1;
 DECLARE room_count INT DEFAULT 0;
 DECLARE movie_nr INT DEFAULT 0;
 DECLARE movie_count INT DEFAULT 0;
 DECLARE mid INT; DECLARE rid INT; DECLARE mins INT; DECLARE start_at DATETIME; DECLARE end_at DATETIME;

 DECLARE EXIT HANDLER FOR SQLEXCEPTION
 BEGIN
   ROLLBACK;
   RESIGNAL;
 END;

 IF EXISTS(SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()) THEN
   SELECT 'SKIPPED: Database da co bang. Khong thay doi du lieu. Dung database trong neu muon cai moi.' AS install_status;
   LEAVE installer;
 END IF;

 -- 1. CẤU TRÚC CSDL HOÀN CHỈNH: 21 bảng, khóa ngoại bật suốt.
 SET FOREIGN_KEY_CHECKS = 1;
CREATE TABLE `roles` (
  `Role_ID` int NOT NULL AUTO_INCREMENT,
  `Name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`Role_ID`),
  UNIQUE KEY `uq_roles_name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `User_ID` int NOT NULL AUTO_INCREMENT,
  `Role_ID` int NOT NULL,
  `Full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Phone` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Status` varchar(20) NOT NULL DEFAULT 'active',
  `Birth_date` date DEFAULT NULL,
  `Avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Session_version` INT NOT NULL DEFAULT 0,
  `Created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`User_ID`),
  UNIQUE KEY `uq_users_email` (`Email`),
  KEY `fk_users_roles` (`Role_ID`),
  CONSTRAINT `fk_users_roles` FOREIGN KEY (`Role_ID`) REFERENCES `roles` (`Role_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cinemas` (
  `Cinema_ID` int NOT NULL AUTO_INCREMENT,
  `Name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Phone` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Status` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`Cinema_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_cinemas` (
  `User_Cinema_ID` int NOT NULL AUTO_INCREMENT,
  `User_ID` int NOT NULL,
  `Cinema_ID` int NOT NULL,
  `Assigned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Status` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`User_Cinema_ID`),
  UNIQUE KEY `uq_user_cinemas_user_cinema` (`User_ID`,`Cinema_ID`),
  KEY `fk_user_cinemas_cinemas` (`Cinema_ID`),
  CONSTRAINT `fk_user_cinemas_cinemas` FOREIGN KEY (`Cinema_ID`) REFERENCES `cinemas` (`Cinema_ID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_user_cinemas_users` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `genres` (
  `Genre_ID` int NOT NULL AUTO_INCREMENT,
  `Name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`Genre_ID`),
  UNIQUE KEY `uq_genres_name` (`Name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `movies` (
  `Movie_ID` int NOT NULL AUTO_INCREMENT,
  `Title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` text COLLATE utf8mb4_unicode_ci,
  `Poster` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Source_url` varchar(255) DEFAULT NULL,
  `Trailer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Duration` int NOT NULL,
  `Release_date` date DEFAULT NULL,
  `End_date` date DEFAULT NULL,
  `Director` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Actors` text COLLATE utf8mb4_unicode_ci,
  `Producer` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Subtitle_or_dub` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Age_rating` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'upcoming',
  PRIMARY KEY (`Movie_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `movie_genres` (
  `Movie_ID` int NOT NULL,
  `Genre_ID` int NOT NULL,
  PRIMARY KEY (`Movie_ID`,`Genre_ID`),
  KEY `fk_movie_genres_genres` (`Genre_ID`),
  CONSTRAINT `fk_movie_genres_genres` FOREIGN KEY (`Genre_ID`) REFERENCES `genres` (`Genre_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_movie_genres_movies` FOREIGN KEY (`Movie_ID`) REFERENCES `movies` (`Movie_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rooms` (
  `Room_ID` int NOT NULL AUTO_INCREMENT,
  `Cinema_ID` int NOT NULL,
  `Name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Room_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Total_seats` int NOT NULL DEFAULT '0',
  `Status` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`Room_ID`),
  UNIQUE KEY `uq_rooms_cinema_name` (`Cinema_ID`,`Name`),
  CONSTRAINT `fk_rooms_cinemas` FOREIGN KEY (`Cinema_ID`) REFERENCES `cinemas` (`Cinema_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seats` (
  `Seat_ID` int NOT NULL AUTO_INCREMENT,
  `Room_ID` int NOT NULL,
  `Seat_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Seat_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Standard',
  `Price` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`Seat_ID`),
  UNIQUE KEY `uq_seats_room_number` (`Room_ID`,`Seat_number`),
  CONSTRAINT `fk_seats_rooms` FOREIGN KEY (`Room_ID`) REFERENCES `rooms` (`Room_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `showtimes` (
  `Showtime_ID` int NOT NULL AUTO_INCREMENT,
  `Movie_ID` int NOT NULL,
  `Room_ID` int NOT NULL,
  `Start_time` datetime NOT NULL,
  `End_time` datetime NOT NULL,
  `Ticket_price` decimal(10,2) NOT NULL,
  `Status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `Format` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`Showtime_ID`),
  KEY `fk_showtimes_movies` (`Movie_ID`),
  KEY `idx_showtimes_room_time` (`Room_ID`,`Start_time`,`End_time`),
  CONSTRAINT `fk_showtimes_movies` FOREIGN KEY (`Movie_ID`) REFERENCES `movies` (`Movie_ID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_showtimes_rooms` FOREIGN KEY (`Room_ID`) REFERENCES `rooms` (`Room_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `Product_ID` int NOT NULL AUTO_INCREMENT,
  `Name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Description` text COLLATE utf8mb4_unicode_ci,
  `Image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Price` decimal(10,2) NOT NULL,
  `Category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Stock` int NOT NULL DEFAULT '0',
  `Status` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`Product_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vouchers` (
  `Voucher_ID` int NOT NULL AUTO_INCREMENT,
  `Code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Description` text COLLATE utf8mb4_unicode_ci,
  `Image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Conditions` text COLLATE utf8mb4_unicode_ci,
  `Notes` text COLLATE utf8mb4_unicode_ci,
  `Discount_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percent',
  `Discount_value` decimal(10,2) NOT NULL,
  `Min_order` decimal(10,2) NOT NULL DEFAULT '0.00',
  `Max_discount` decimal(10,2) DEFAULT NULL,
  `Start_date` datetime NOT NULL,
  `End_date` datetime NOT NULL,
  `Usage_limit` int DEFAULT NULL,
  `Used_count` int NOT NULL DEFAULT '0',
  `Status` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`Voucher_ID`),
  UNIQUE KEY `uq_vouchers_code` (`Code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bookings` (
  `Booking_ID` int NOT NULL AUTO_INCREMENT,
  `User_ID` int DEFAULT NULL,
  `Showtime_ID` int NOT NULL,
  `Booking_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `Status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `Hold_until` datetime DEFAULT NULL,
  `Created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Voucher_ID` int DEFAULT NULL,
  `Discount_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `Subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  Customer_name VARCHAR(100), Customer_phone VARCHAR(15), Customer_email VARCHAR(254),
  `Email_status` VARCHAR(20) DEFAULT 'not_configured',
  `Stock_deducted` TINYINT NOT NULL DEFAULT 0,
  `Cancelled_at` DATETIME NULL,
  `Cancelled_by` INT NULL,
  `Cancel_reason` VARCHAR(255) NULL,
  PRIMARY KEY (`Booking_ID`),
  UNIQUE KEY `uq_bookings_code` (`Booking_code`),
  UNIQUE KEY `uq_bookings_id_showtime` (`Booking_ID`,`Showtime_ID`),
  KEY `fk_bookings_users` (`User_ID`),
  KEY `fk_bookings_showtimes` (`Showtime_ID`),
  KEY `fk_bookings_vouchers` (`Voucher_ID`),
  CONSTRAINT `fk_bookings_showtimes` FOREIGN KEY (`Showtime_ID`) REFERENCES `showtimes` (`Showtime_ID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_users` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_bookings_vouchers` FOREIGN KEY (`Voucher_ID`) REFERENCES `vouchers` (`Voucher_ID`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_details` (
  `BookingDetail_ID` int NOT NULL AUTO_INCREMENT,
  `Booking_ID` int NOT NULL,
  `Showtime_ID` int NOT NULL,
  `Seat_ID` int NOT NULL,
  `Price` decimal(10,2) NOT NULL,
  `Active` TINYINT NOT NULL DEFAULT 1,
  `Active_seat_id` INT GENERATED ALWAYS AS (CASE WHEN `Active`=1 THEN `Seat_ID` ELSE NULL END) STORED,
  PRIMARY KEY (`BookingDetail_ID`),
  UNIQUE KEY `uq_active_showtime_seat` (`Showtime_ID`,`Active_seat_id`),
  KEY `fk_booking_details_booking_showtime` (`Booking_ID`,`Showtime_ID`),
  KEY `fk_booking_details_seats` (`Seat_ID`),
  CONSTRAINT `fk_booking_details_booking_showtime` FOREIGN KEY (`Booking_ID`,`Showtime_ID`) REFERENCES `bookings` (`Booking_ID`, `Showtime_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_details_seats` FOREIGN KEY (`Seat_ID`) REFERENCES `seats` (`Seat_ID`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_items` (
  `BookingItem_ID` int NOT NULL AUTO_INCREMENT,
  `Booking_ID` int NOT NULL,
  `Product_ID` int NOT NULL,
  `Quantity` int NOT NULL,
  `Unit_price` decimal(10,2) NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`BookingItem_ID`),
  KEY `fk_booking_items_bookings` (`Booking_ID`),
  KEY `fk_booking_items_products` (`Product_ID`),
  CONSTRAINT `fk_booking_items_bookings` FOREIGN KEY (`Booking_ID`) REFERENCES `bookings` (`Booking_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_items_products` FOREIGN KEY (`Product_ID`) REFERENCES `products` (`Product_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `Payment_ID` int NOT NULL AUTO_INCREMENT,
  `Booking_ID` int NOT NULL,
  `Payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `Status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `Transaction_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Paid_at` datetime DEFAULT NULL,
  PRIMARY KEY (`Payment_ID`),
  UNIQUE KEY `uq_payments_transaction` (`Transaction_code`),
  KEY `fk_payments_bookings` (`Booking_ID`),
  CONSTRAINT `fk_payments_bookings` FOREIGN KEY (`Booking_ID`) REFERENCES `bookings` (`Booking_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seat_holds` (
  `SeatHold_ID` int NOT NULL AUTO_INCREMENT,
  `Showtime_ID` int NOT NULL,
  `Seat_ID` int NOT NULL,
  `Booking_ID` int DEFAULT NULL,
  Hold_token CHAR(48) DEFAULT NULL,
  User_ID INT DEFAULT NULL,
  KEY idx_seat_holds_token(Hold_token),
  `Expires_at` datetime NOT NULL,
  `Created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`SeatHold_ID`),
  UNIQUE KEY `uq_seat_holds_showtime_seat` (`Showtime_ID`,`Seat_ID`),
  KEY `fk_seat_holds_seats` (`Seat_ID`),
  KEY `fk_seat_holds_bookings` (`Booking_ID`),
  KEY `idx_seat_holds_expiry` (`Expires_at`),
  CONSTRAINT `fk_seat_holds_bookings` FOREIGN KEY (`Booking_ID`) REFERENCES `bookings` (`Booking_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_seat_holds_seats` FOREIGN KEY (`Seat_ID`) REFERENCES `seats` (`Seat_ID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_seat_holds_showtimes` FOREIGN KEY (`Showtime_ID`) REFERENCES `showtimes` (`Showtime_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tickets` (
  `Ticket_ID` int NOT NULL AUTO_INCREMENT,
  `Booking_Detail_ID` int NOT NULL,
  `Ticket_code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `QR_code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'valid',
  `Checked_at` datetime DEFAULT NULL,
  `Checked_by` INT NULL,
  PRIMARY KEY (`Ticket_ID`),
  UNIQUE KEY `uq_tickets_booking_detail` (`Booking_Detail_ID`),
  UNIQUE KEY `uq_tickets_ticket_code` (`Ticket_code`),
  UNIQUE KEY `uq_tickets_qr_code` (`QR_code`),
  CONSTRAINT `fk_tickets_booking_details` FOREIGN KEY (`Booking_Detail_ID`) REFERENCES `booking_details` (`BookingDetail_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reviews` (
  `Review_ID` int NOT NULL AUTO_INCREMENT,
  `User_ID` int NOT NULL,
  `Movie_ID` int NOT NULL,
  `Rating` tinyint NOT NULL,
  `Comment` text COLLATE utf8mb4_unicode_ci,
  `Created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Status` tinyint NOT NULL DEFAULT '1',
  PRIMARY KEY (`Review_ID`),
  UNIQUE KEY `uq_reviews_user_movie` (`User_ID`,`Movie_ID`),
  KEY `fk_reviews_movies` (`Movie_ID`),
  CONSTRAINT `fk_reviews_movies` FOREIGN KEY (`Movie_ID`) REFERENCES `movies` (`Movie_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_users` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `banners` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '#promotions',
  `sort_order` int DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `membership_cards` (
 Card_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
 Tier_code VARCHAR(30) NOT NULL,
 Name VARCHAR(120) NOT NULL, Subtitle VARCHAR(255) NULL,
 Ticket_price DECIMAL(10,2) NOT NULL DEFAULT 45000,
 Food_discount INT NOT NULL DEFAULT 0, Ticket_discount INT NOT NULL DEFAULT 0,
 Min_points INT NOT NULL DEFAULT 0, Min_spending DECIMAL(14,2) NULL, Condition_text TEXT, Benefits TEXT,
 Card_image VARCHAR(255), Status TINYINT NOT NULL DEFAULT 1, Sort_order INT NOT NULL DEFAULT 1,
 UNIQUE KEY `uq_member_tier` (Tier_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

 -- 2. DỮ LIỆU DEMO; nếu seed không hoàn tất, rollback các INSERT.
 START TRANSACTION;
INSERT INTO `roles` (`Role_ID`, `Name`, `Description`) VALUES
(1, 'admin', 'Quản trị viên hệ thống CineX'),
(2, 'staff', 'Nhân viên rạp chiếu phim'),
(3, 'customer', 'Khách hàng thành viên');

-- Mật khẩu mặc định: 123456
INSERT INTO `users` (`User_ID`, `Role_ID`, `Full_name`, `Email`, `Password`, `Phone`) VALUES
(1, 1, 'Quản Trị Viên CineX', 'admin@cinx.vn', '$2y$10$bQtNyRkz9HB3CSrR9fGxveiZltw7b4yWswB3Mpq0PiLTnfxKkSEQi', '0901234567'),
(2, 3, 'Nguyễn Minh Anh', 'khach@cinx.vn', '$2y$10$bQtNyRkz9HB3CSrR9fGxveiZltw7b4yWswB3Mpq0PiLTnfxKkSEQi', '0912345678'),
(3, 2, 'Nhân viên Demo', 'staff@cinx.vn', '$2y$10$bQtNyRkz9HB3CSrR9fGxveiZltw7b4yWswB3Mpq0PiLTnfxKkSEQi', '0900000000'),
(4, 3, 'Khách Kiểm Thử', 'khach2@cinx.vn', '$2y$10$bQtNyRkz9HB3CSrR9fGxveiZltw7b4yWswB3Mpq0PiLTnfxKkSEQi', '0900000001');

INSERT INTO `cinemas` (Cinema_ID,Name,Address,Phone,Status) VALUES
(1,'CineX Quốc Thanh (TP.HCM)','Địa điểm giả lập CineX',NULL,1),
(2,'CineX Hiệp Phú (TP.HCM)','Địa điểm giả lập CineX',NULL,1),
(3,'CineX Sinh Viên (TP.HCM)','Địa điểm giả lập CineX',NULL,1),
(4,'CineX Đà Lạt (Lâm Đồng)','Địa điểm giả lập CineX',NULL,1),
(5,'CineX Huế (TP. Huế)','Địa điểm giả lập CineX',NULL,1),
(6,'CineX Parkcity Hà Nội','Địa điểm giả lập CineX',NULL,1),
(7,'CineX Kiên Giang (Rạch Sỏi)','Địa điểm giả lập CineX',NULL,1),
(8,'CineX Lâm Đồng (Đức Trọng)','Địa điểm giả lập CineX',NULL,1),
(9,'CineX Mỹ Tho (Đồng Tháp)','Địa điểm giả lập CineX',NULL,1),
(10,'CineX Satra Quận 6 (TP.HCM)','Địa điểm giả lập CineX',NULL,1);
INSERT INTO user_cinemas(User_ID,Cinema_ID,Status) VALUES(3,6,1);

INSERT INTO `genres` (`Genre_ID`, `Name`) VALUES
(1, 'Hành Động'),
(2, 'Tình Cảm - Tâm Lý'),
(3, 'Hài Hước'),
(4, 'Kinh Dị'),
(5, 'Hoạt Hình'),
(6, 'Khoa Học Viễn Tưởng');

INSERT INTO `movies` (`Movie_ID`, `Title`, `Description`, `Poster`, `Trailer`, `Duration`, `Release_date`, `Director`, `Actors`, `Age_rating`, `Status`) VALUES
(1, 'Chị Chị Em Em 3', 'Câu chuyện kịch tính về những bí mật hào môn, tình chị em và cuộc chiến quyền lực đầy bất ngờ.', 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&w=600&q=80', NULL, 115, CURDATE(), 'Nguyễn Hữu Hoàng', 'Lan Ngọc, Chi Pu, Kỳ Duyên', 'T16', 'now_showing'),
(2, 'Dune: Hành Tinh Cát - Phần 2', 'Paul Atreides hợp nhất với Chani và người Fremen trong cuộc chiến báo thù những kẻ đã hủy diệt gia đình mình.', 'https://images.unsplash.com/photo-1534447677768-be436bb09401?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=Way9Dexny3w', 166, CURDATE(), 'Denis Villeneuve', 'Timothée Chalamet, Zendaya', 'T13', 'now_showing'),
(3, 'Những Mảnh Ghép Cảm Xúc 2', 'Bước vào tuổi thiếu niên, tâm trí Riley xuất hiện những cảm xúc hoàn toàn mới khiến trụ sở não bộ đảo lộn.', 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=LEjhY15eCx0', 96, CURDATE(), 'Kelsey Mann', 'Amy Poehler, Maya Hawke', 'P', 'now_showing'),
(4, 'Quật Mộ Trùng Ma', 'Một gia đình giàu có thuê hai pháp sư trẻ để giải mã lời nguyền bí ẩn từ ngôi mộ tổ tiên.', 'https://images.unsplash.com/photo-1509248961158-e54f6934749c?auto=format&fit=crop&w=600&q=80', NULL, 134, CURDATE(), 'Jang Jae-hyun', 'Choi Min-sik, Kim Go-eun', 'T16', 'now_showing'),
(5, 'Lật Mặt 8: Vòng Tay Nắng', 'Câu chuyện cảm động xen lẫn tiếng cười về tình cảm gia đình, ước mơ tuổi trẻ và sự thấu hiểu giữa các thế hệ.', 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=600&q=80', NULL, 130, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Lý Hải', 'Đoàn Thế Vinh, Hồng Thu', 'T13', 'coming_soon'),
(6, 'Godzilla x Kong: Đế Chế Mới', 'Hai quái thú huyền thoại hợp sức đối đầu mối đe dọa khổng lồ ẩn sâu dưới lòng Trái Đất.', 'https://images.unsplash.com/photo-1626814026160-2237a95fc5a0?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=qqrpMRDuPfc', 115, DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Adam Wingard', 'Rebecca Hall, Brian Tyree Henry', 'T13', 'coming_soon'),
(7, 'Deadpool & Wolverine', 'Cặp bài trùng lầy lội nhất vũ trụ điện ảnh bước vào nhiệm vụ thay đổi lịch sử đa vũ trụ.', 'https://images.unsplash.com/photo-1509347528160-9a9e33742cdb?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=73_1biulkYk', 128, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'Shawn Levy', 'Ryan Reynolds, Hugh Jackman', 'T18', 'coming_soon'),
(8, 'Mai', 'Hành trình tìm kiếm hạnh phúc và vượt qua định kiến của người phụ nữ mang nhiều vết thương lòng.', 'https://images.unsplash.com/photo-1478720568477-152d9b164e26?auto=format&fit=crop&w=600&q=80', NULL, 131, CURDATE(), 'Trấn Thành', 'Phương Anh Đào, Tuấn Trần', 'T18', 'now_showing');

INSERT INTO `movie_genres` (`Movie_ID`, `Genre_ID`) VALUES
(1, 2), (2, 1), (3, 5), (4, 4), (5, 3), (6, 6), (7, 1), (8, 2);

INSERT INTO rooms(Cinema_ID,Name,Room_type,Total_seats) SELECT Cinema_ID,'Phòng 01 (Standard)','Standard',133 FROM cinemas;
INSERT INTO rooms(Cinema_ID,Name,Room_type,Total_seats) SELECT Cinema_ID,'Phòng 02 (Deluxe)','Deluxe',52 FROM cinemas;

INSERT INTO `products` (`Name`, `Description`, `Price`, `Category`, `Stock`, `Status`) VALUES
('COMBO NHÀ GẤU', '1 Bánh Que + 1 Coke 32oz + 1 Bắp 2 Ngăn 64oz Phô Mai & Caramel', 274000.00, 'COMBO', 100, 1),
('COMBO GẤU', '1 Coke 32oz + 1 Bắp Ngọt 64oz', 134000.00, 'COMBO', 100, 1),
('COMBO CÓ GẤU', '2 Coke 32oz + 1 Bắp 2 Ngăn 64oz', 144000.00, 'COMBO', 100, 1),
('BẮP NGỌT / PHÔ MAI 64OZ', '1 Hộp Bắp Lớn 64oz (Chọn vị Ngọt / Phô Mai / Caramel)', 65000.00, 'SNACK', 100, 1),
('COCA-COLA / PEPSI 32OZ', '1 Ly Nước Ngọt Tươi 32oz mát lạnh', 37000.00, 'DRINK', 100, 1),
('NƯỚC SUỐI AQUAFINA', '1 Chai Nước Tinh Khiết 500ml', 20000.00, 'DRINK', 100, 1);

INSERT INTO vouchers (Code,Title,Description,Conditions,Notes,Discount_type,Discount_value,Min_order,Start_date,End_date,Usage_limit,Status) VALUES
('CINX45K','Ưu đãi CineX 30% (demo)','Giảm 30% đơn hàng','Áp dụng khi đặt vé trực tuyến','Dữ liệu giả lập','percent',30,0,NOW(),DATE_ADD(NOW(),INTERVAL 90 DAY),1000,1),
('CSCHOOL45K','Ưu đãi CineX 20% (demo)','Giảm 20% đơn hàng','Áp dụng khi đặt vé trực tuyến','Dữ liệu giả lập','percent',20,0,NOW(),DATE_ADD(NOW(),INTERVAL 90 DAY),1000,1);
INSERT INTO `banners` (`id`, `title`, `image`, `link_url`, `sort_order`, `status`) VALUES
(1, 'Hành trình 12 năm CineX Quốc Thanh', '/public/images/slides/slide-5.jpg', '#promotions', 1, 'active'),
(2, 'Chị Chị Em Em 3 - Suất chiếu đặc biệt', '/public/images/slides/slide-3.jpg', '#now-showing', 2, 'active'),
(3, 'Tuần lễ văn hóa Việt Nam - Vui Hội Rinh Quà', '/public/images/slides/slide-2.jpg', '#promotions', 3, 'active'),
(4, 'Ưu đãi thành viên CineX', '/public/images/slides/slide-1.jpg', '#promotions', 4, 'active'),
(5, 'Lịch chiếu CineX', '/public/images/slides/slide-4.jpg', '#promotions', 5, 'active');

-- Danh mục bổ sung (35 phim).
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Ma Mút Con Vượt Kỷ Băng Hà','Chú voi ma mút Fluffy tỉnh giấc giữa một thế giới xa lạ và cùng người bạn nhỏ lên đường tìm mẹ.','/public/images/movies/imported/ma-mut-con-vuot-ky-bang-ha.webp',NULL,'90','2026-11-20',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/ma-mut-con-vuot-ky-bang-ha/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/ma-mut-con-vuot-ky-bang-ha/' OR Title='Ma Mút Con Vượt Kỷ Băng Hà');
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/ma-mut-con-vuot-ky-bang-ha/';
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/ma-mut-con-vuot-ky-bang-ha/';
INSERT IGNORE INTO genres (Name) VALUES ('Gia đình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Gia đình' WHERE m.Source_url='https://moveek.com/phim/ma-mut-con-vuot-ky-bang-ha/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Running Man Việt Nam 2026: Về Nhà','Các thành viên gia tộc R trở về trong chặng cuối của chuyến phiêu lưu, đối diện những bí mật và thử thách bất ngờ.','/public/images/movies/imported/running-man-viet-nam-2026-ve-nha.webp',NULL,'181','2026-11-27',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/running-man-viet-nam-2026-ve-nha/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/running-man-viet-nam-2026-ve-nha/' OR Title='Running Man Việt Nam 2026: Về Nhà');
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/running-man-viet-nam-2026-ve-nha/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Kumanthong Quỷ Thắp Nhang','Ba người bạn sống trong căn nhà gỗ bí ẩn và khám phá một quy tắc đáng sợ phải tuân thủ mỗi đêm.','/public/images/movies/imported/kumanthong-quy-thap-nhang.webp',NULL,'102','2026-11-27',NULL,NULL,NULL,'T18','now_showing','https://moveek.com/phim/kumanthong-quy-thap-nhang/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/kumanthong-quy-thap-nhang/' OR Title='Kumanthong Quỷ Thắp Nhang');
INSERT IGNORE INTO genres (Name) VALUES ('Kinh dị');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Kinh dị' WHERE m.Source_url='https://moveek.com/phim/kumanthong-quy-thap-nhang/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Điểm Mù','Phim tài liệu theo dõi hành trình của Elizabeth Holmes qua góc nhìn của một nhóm làm phim.','/public/images/movies/imported/you-can-see-everything.webp',NULL,'174','2026-11-27',NULL,NULL,NULL,'T16','now_showing','https://moveek.com/phim/you-can-see-everything/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/you-can-see-everything/' OR Title='Điểm Mù');
INSERT IGNORE INTO genres (Name) VALUES ('Tài liệu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Tài liệu' WHERE m.Source_url='https://moveek.com/phim/you-can-see-everything/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Người Tựa Một Vì Sao','Hai học sinh gặp nhau trên một hòn đảo Nhật Bản và phải cân nhắc tương lai trước những ràng buộc gia đình. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/nguoi-tua-mot-vi-sao.webp',NULL,'120','2026-11-27',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/nguoi-tua-mot-vi-sao/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/nguoi-tua-mot-vi-sao/' OR Title='Người Tựa Một Vì Sao');
INSERT IGNORE INTO genres (Name) VALUES ('Lãng mạn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Lãng mạn' WHERE m.Source_url='https://moveek.com/phim/nguoi-tua-mot-vi-sao/';
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/nguoi-tua-mot-vi-sao/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Hexed Thế Giới Phép Thuật','Billie phát hiện sức mạnh phép thuật và cùng mẹ bước vào một thế giới huyền bí, khám phá bí mật gia đình.','/public/images/movies/imported/hexed-the-gioi-phep-thuat.webp',NULL,'110','2026-11-27',NULL,NULL,NULL,'P','now_showing','https://moveek.com/phim/hexed-the-gioi-phep-thuat/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/hexed-the-gioi-phep-thuat/' OR Title='Hexed Thế Giới Phép Thuật');
INSERT IGNORE INTO genres (Name) VALUES ('Hài');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hài' WHERE m.Source_url='https://moveek.com/phim/hexed-the-gioi-phep-thuat/';
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/hexed-the-gioi-phep-thuat/';
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/hexed-the-gioi-phep-thuat/';
INSERT IGNORE INTO genres (Name) VALUES ('Gia đình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Gia đình' WHERE m.Source_url='https://moveek.com/phim/hexed-the-gioi-phep-thuat/';
INSERT IGNORE INTO genres (Name) VALUES ('Giả tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giả tưởng' WHERE m.Source_url='https://moveek.com/phim/hexed-the-gioi-phep-thuat/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Gặp Gỡ Thông Gia: Dâu Mới Trình Làng','Olivia gặp gia đình người yêu và trải qua thử thách để được gia đình anh chấp nhận.','/public/images/movies/imported/focker-in-law.webp',NULL,'106','2026-11-27','John Hamburg','Robert De Niro, Ben Stiller, Ariana Grande, Skyler Gisondo, Owen Wilson','Mỹ',NULL,'now_showing','https://moveek.com/phim/focker-in-law/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/focker-in-law/' OR Title='Gặp Gỡ Thông Gia: Dâu Mới Trình Làng');
INSERT IGNORE INTO genres (Name) VALUES ('Hài');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hài' WHERE m.Source_url='https://moveek.com/phim/focker-in-law/';
INSERT IGNORE INTO genres (Name) VALUES ('Lãng mạn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Lãng mạn' WHERE m.Source_url='https://moveek.com/phim/focker-in-law/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Mẹ Mìn: Giao Kèo Với Quỷ','Một người phụ nữ có khả năng biến điều ước thành hiện thực nhưng mỗi mong muốn đều đi cùng cái giá phải trả.','/public/images/movies/imported/me-min.webp',NULL,'113','2026-12-02',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/me-min/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/me-min/' OR Title='Mẹ Mìn: Giao Kèo Với Quỷ');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/me-min/';
INSERT IGNORE INTO genres (Name) VALUES ('Bí ẩn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Bí ẩn' WHERE m.Source_url='https://moveek.com/phim/me-min/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Túy Đao Độc Hành','Một đao khách trở lại giang hồ khi người dân tại thị trấn sa mạc gặp hiểm nguy.','/public/images/movies/imported/tuy-dao-doc-hanh.webp',NULL,'92','2026-12-04',NULL,NULL,NULL,'T18','now_showing','https://moveek.com/phim/tuy-dao-doc-hanh/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/tuy-dao-doc-hanh/' OR Title='Túy Đao Độc Hành');
INSERT IGNORE INTO genres (Name) VALUES ('Hành động');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hành động' WHERE m.Source_url='https://moveek.com/phim/tuy-dao-doc-hanh/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Wildwood: Lời Tiên Tri Của Khu Rừng','Prue và Curtis tiến vào khu rừng kỳ bí nhằm giải cứu em trai, đồng thời khám phá quyền năng của chính mình.','/public/images/movies/imported/wildwood-loi-tien-tri-cua-khu-rung.webp',NULL,'132','2026-12-04',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/wildwood-loi-tien-tri-cua-khu-rung/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/wildwood-loi-tien-tri-cua-khu-rung/' OR Title='Wildwood: Lời Tiên Tri Của Khu Rừng');
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/wildwood-loi-tien-tri-cua-khu-rung/';
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/wildwood-loi-tien-tri-cua-khu-rung/';
INSERT IGNORE INTO genres (Name) VALUES ('Giả tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giả tưởng' WHERE m.Source_url='https://moveek.com/phim/wildwood-loi-tien-tri-cua-khu-rung/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Con Mắt Thứ Ba','Một người dẫn podcast về tâm linh phát hiện những câu chuyện của mình có liên quan đến các sự kiện đáng sợ.','/public/images/movies/imported/con-mat-thu-ba.webp',NULL,'124','2026-12-04',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/con-mat-thu-ba/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/con-mat-thu-ba/' OR Title='Con Mắt Thứ Ba');
INSERT IGNORE INTO genres (Name) VALUES ('Kinh dị');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Kinh dị' WHERE m.Source_url='https://moveek.com/phim/con-mat-thu-ba/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Bắt Cá Ba Tay','Yên bất ngờ đối diện ba người yêu cũ, khiến cuộc sống tình cảm trở nên nhiều rắc rối.','/public/images/movies/imported/bat-ca-ba-tay.webp',NULL,'119','2026-12-04',NULL,NULL,NULL,'T16','now_showing','https://moveek.com/phim/bat-ca-ba-tay/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/bat-ca-ba-tay/' OR Title='Bắt Cá Ba Tay');
INSERT IGNORE INTO genres (Name) VALUES ('Lãng mạn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Lãng mạn' WHERE m.Source_url='https://moveek.com/phim/bat-ca-ba-tay/';
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/bat-ca-ba-tay/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Look Back: Liệu Ta Có Dám Nhìn Lại (2026)','Hai nữ sinh có tính cách trái ngược kết nối với nhau qua tình yêu vẽ manga.','/public/images/movies/imported/look-back-lieu-ta-co-dam-nhin-lai-2026.webp',NULL,'100','2026-12-04',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/look-back-lieu-ta-co-dam-nhin-lai-2026/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/look-back-lieu-ta-co-dam-nhin-lai-2026/' OR Title='Look Back: Liệu Ta Có Dám Nhìn Lại (2026)');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/look-back-lieu-ta-co-dam-nhin-lai-2026/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Uranus 2324 (Phiên Bản Đặc Biệt)','Một phi hành gia và một vận động viên lặn từng là tri kỷ gặp lại nhau giữa những biến cố vượt xa khoảng cách.','/public/images/movies/imported/uranus-2324-phien-ban-dac-biet.webp',NULL,'147','2026-12-11',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/uranus-2324-phien-ban-dac-biet/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/uranus-2324-phien-ban-dac-biet/' OR Title='Uranus 2324 (Phiên Bản Đặc Biệt)');
INSERT IGNORE INTO genres (Name) VALUES ('Lãng mạn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Lãng mạn' WHERE m.Source_url='https://moveek.com/phim/uranus-2324-phien-ban-dac-biet/';
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/uranus-2324-phien-ban-dac-biet/';
INSERT IGNORE INTO genres (Name) VALUES ('Khoa học viễn tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Khoa học viễn tưởng' WHERE m.Source_url='https://moveek.com/phim/uranus-2324-phien-ban-dac-biet/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Đơn Hàng Ma Ám','Một nhóm sinh viên nhận các kiện hàng khó hiểu, rồi bị cuốn vào những hiện tượng kinh hoàng.','/public/images/movies/imported/paket-santet-don-hang-ma-am.webp',NULL,'98','2026-12-11',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/paket-santet-don-hang-ma-am/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/paket-santet-don-hang-ma-am/' OR Title='Đơn Hàng Ma Ám');
INSERT IGNORE INTO genres (Name) VALUES ('Bí ẩn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Bí ẩn' WHERE m.Source_url='https://moveek.com/phim/paket-santet-don-hang-ma-am/';
INSERT IGNORE INTO genres (Name) VALUES ('Giật gân');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giật gân' WHERE m.Source_url='https://moveek.com/phim/paket-santet-don-hang-ma-am/';
INSERT IGNORE INTO genres (Name) VALUES ('Kinh dị');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Kinh dị' WHERE m.Source_url='https://moveek.com/phim/paket-santet-don-hang-ma-am/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Pororo: Giải Cứu Lâu Đài Bánh Kẹo','Pororo và nhóm bạn bước vào hành trình giải cứu kỳ thú trong một thế giới bánh kẹo.','/public/images/movies/imported/pororo-giai-cuu-lau-dai-banh-keo.webp',NULL,'67','2026-12-11',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/pororo-giai-cuu-lau-dai-banh-keo/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/pororo-giai-cuu-lau-dai-banh-keo/' OR Title='Pororo: Giải Cứu Lâu Đài Bánh Kẹo');
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/pororo-giai-cuu-lau-dai-banh-keo/';
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/pororo-giai-cuu-lau-dai-banh-keo/';
INSERT IGNORE INTO genres (Name) VALUES ('Gia đình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Gia đình' WHERE m.Source_url='https://moveek.com/phim/pororo-giai-cuu-lau-dai-banh-keo/';
INSERT IGNORE INTO genres (Name) VALUES ('Giả tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giả tưởng' WHERE m.Source_url='https://moveek.com/phim/pororo-giai-cuu-lau-dai-banh-keo/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Người Một Nhà','Một người cha đơn thân tìm cách bảo vệ con gái khi cô vướng vào một vụ việc nghiêm trọng.','/public/images/movies/imported/nguoi-mot-nha.webp',NULL,'110','2026-12-11',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/nguoi-mot-nha/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/nguoi-mot-nha/' OR Title='Người Một Nhà');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/nguoi-mot-nha/';
INSERT IGNORE INTO genres (Name) VALUES ('Tội phạm');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Tội phạm' WHERE m.Source_url='https://moveek.com/phim/nguoi-mot-nha/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Phi Vụ Bông Tuyết Vàng','Một gia đình tham gia buổi đấu giá trên du thuyền đêm Giáng sinh, từ đó gặp nhiều tình huống trớ trêu.','/public/images/movies/imported/phi-vu-bong-tuyet-vang.webp',NULL,'85','2026-12-11',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/phi-vu-bong-tuyet-vang/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/phi-vu-bong-tuyet-vang/' OR Title='Phi Vụ Bông Tuyết Vàng');
INSERT IGNORE INTO genres (Name) VALUES ('Hài');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hài' WHERE m.Source_url='https://moveek.com/phim/phi-vu-bong-tuyet-vang/';
INSERT IGNORE INTO genres (Name) VALUES ('Lãng mạn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Lãng mạn' WHERE m.Source_url='https://moveek.com/phim/phi-vu-bong-tuyet-vang/';
INSERT IGNORE INTO genres (Name) VALUES ('Hành động');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hành động' WHERE m.Source_url='https://moveek.com/phim/phi-vu-bong-tuyet-vang/';
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/phi-vu-bong-tuyet-vang/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Ma Pháp Thiếu Nữ Madoka Magica - Đêm Walpurgis Xoay Chuyển','Phần tiếp nối Madoka Magica, mở ra những biến động mới trong thế giới của các thiếu nữ phép thuật.','/public/images/movies/imported/ma-phap-thieu-nu-madoka-magica-dem-walpurgis-xoay-chuyen.webp',NULL,'120','2026-12-11',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/ma-phap-thieu-nu-madoka-magica-dem-walpurgis-xoay-chuyen/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/ma-phap-thieu-nu-madoka-magica-dem-walpurgis-xoay-chuyen/' OR Title='Ma Pháp Thiếu Nữ Madoka Magica - Đêm Walpurgis Xoay Chuyển');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/ma-phap-thieu-nu-madoka-magica-dem-walpurgis-xoay-chuyen/';
INSERT IGNORE INTO genres (Name) VALUES ('Bí ẩn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Bí ẩn' WHERE m.Source_url='https://moveek.com/phim/ma-phap-thieu-nu-madoka-magica-dem-walpurgis-xoay-chuyen/';
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/ma-phap-thieu-nu-madoka-magica-dem-walpurgis-xoay-chuyen/';
INSERT IGNORE INTO genres (Name) VALUES ('Giả tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giả tưởng' WHERE m.Source_url='https://moveek.com/phim/ma-phap-thieu-nu-madoka-magica-dem-walpurgis-xoay-chuyen/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Khởi Nguyên Giáng Sinh','Ma-ri-a và Giu-se phải tìm nơi an toàn trong một hành trình đầy hiểm nguy.','/public/images/movies/imported/khoi-nguyen-giang-sinh.webp',NULL,'115','2026-12-11',NULL,NULL,NULL,NULL,'now_showing','https://moveek.com/phim/khoi-nguyen-giang-sinh/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/khoi-nguyen-giang-sinh/' OR Title='Khởi Nguyên Giáng Sinh');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/khoi-nguyen-giang-sinh/';
INSERT IGNORE INTO genres (Name) VALUES ('Giật gân');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giật gân' WHERE m.Source_url='https://moveek.com/phim/khoi-nguyen-giang-sinh/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Avengers: Ngày Tận Thế','Những anh hùng từ nhiều vũ trụ hội tụ trong thử thách có thể thay đổi số phận của họ.','/public/images/movies/imported/avengers-doomsday.webp',NULL,'152','2026-12-18',NULL,NULL,NULL,'T13','coming_soon','https://moveek.com/phim/avengers-doomsday/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/avengers-doomsday/' OR Title='Avengers: Ngày Tận Thế');
INSERT IGNORE INTO genres (Name) VALUES ('Hành động');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hành động' WHERE m.Source_url='https://moveek.com/phim/avengers-doomsday/';
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/avengers-doomsday/';
INSERT IGNORE INTO genres (Name) VALUES ('Khoa học viễn tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Khoa học viễn tưởng' WHERE m.Source_url='https://moveek.com/phim/avengers-doomsday/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Dune 3: Hành Tinh Cát','Paul Atreides phải đối diện hệ quả từ quyền lực và những lựa chọn của mình.','/public/images/movies/imported/dune-part-three.webp',NULL,'151','2026-12-18',NULL,NULL,NULL,'T16','coming_soon','https://moveek.com/phim/dune-part-three/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/dune-part-three/' OR Title='Dune 3: Hành Tinh Cát');
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/dune-part-three/';
INSERT IGNORE INTO genres (Name) VALUES ('Khoa học viễn tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Khoa học viễn tưởng' WHERE m.Source_url='https://moveek.com/phim/dune-part-three/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Jumanji: Thế Giới Đảo Chiều','Trò chơi Jumanji vượt khỏi ranh giới ảo, buộc nhóm bạn trở lại một cuộc phiêu lưu khó lường. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/jumanji-the-gioi-dao-chieu.webp',NULL,'120','2026-12-25','Jake Kasdan','Dwayne Johnson, Kevin Hart, Jack Black, Karen Gillan, Awkwafina','Mỹ',NULL,'coming_soon','https://moveek.com/phim/jumanji-the-gioi-dao-chieu/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/jumanji-the-gioi-dao-chieu/' OR Title='Jumanji: Thế Giới Đảo Chiều');
INSERT IGNORE INTO genres (Name) VALUES ('Hài');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hài' WHERE m.Source_url='https://moveek.com/phim/jumanji-the-gioi-dao-chieu/';
INSERT IGNORE INTO genres (Name) VALUES ('Phiêu lưu');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Phiêu lưu' WHERE m.Source_url='https://moveek.com/phim/jumanji-the-gioi-dao-chieu/';
INSERT IGNORE INTO genres (Name) VALUES ('Giả tưởng');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giả tưởng' WHERE m.Source_url='https://moveek.com/phim/jumanji-the-gioi-dao-chieu/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Huyết Thống','Một bác sĩ và một thầy pháp hợp sức giúp cô bé, rồi chạm trán những bí ẩn liên quan đến quá khứ.','/public/images/movies/imported/huyet-thong.webp',NULL,'106','2026-12-25',NULL,NULL,NULL,'T18','coming_soon','https://moveek.com/phim/huyet-thong/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/huyet-thong/' OR Title='Huyết Thống');
INSERT IGNORE INTO genres (Name) VALUES ('Kinh dị');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Kinh dị' WHERE m.Source_url='https://moveek.com/phim/huyet-thong/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Muông Thú Bánh Quy','Nhóm bạn thú bánh quy cùng nhau tìm cách cứu Pegasus, học về tình bạn và gia đình.','/public/images/movies/imported/muong-thu-banh-quy.webp',NULL,'90','2026-12-25','Hitoshi Takekiyo','Genta Matsuda, Kenshi Okada, Akari Takaishi, Shingo Fujimori, Shouta Aoi','Nhật Bản',NULL,'coming_soon','https://moveek.com/phim/muong-thu-banh-quy/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/muong-thu-banh-quy/' OR Title='Muông Thú Bánh Quy');
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/muong-thu-banh-quy/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Người Mẹ Xấu','Một người con muốn thay đổi cuộc đời nhưng bị cuốn vào ân oán cũ của mẹ. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/nguoi-me-xau.webp',NULL,'120','2026-12-31','Hoàng Tuấn Cường','Hồng Đào, Steven Nguyễn, Doãn Quốc Đam','Việt Nam',NULL,'coming_soon','https://moveek.com/phim/nguoi-me-xau/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/nguoi-me-xau/' OR Title='Người Mẹ Xấu');
INSERT IGNORE INTO genres (Name) VALUES ('Hành động');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hành động' WHERE m.Source_url='https://moveek.com/phim/nguoi-me-xau/';
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/nguoi-me-xau/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Angry Birds 3','Red đối mặt thử thách mới khi vừa học cách làm cha vừa bảo vệ thế giới của mình.','/public/images/movies/imported/the-angry-birds-movie-3.webp',NULL,'98','2027-01-01',NULL,NULL,NULL,'P','coming_soon','https://moveek.com/phim/the-angry-birds-movie-3/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/the-angry-birds-movie-3/' OR Title='Angry Birds 3');
INSERT IGNORE INTO genres (Name) VALUES ('Hài');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hài' WHERE m.Source_url='https://moveek.com/phim/the-angry-birds-movie-3/';
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/the-angry-birds-movie-3/';
INSERT IGNORE INTO genres (Name) VALUES ('Gia đình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Gia đình' WHERE m.Source_url='https://moveek.com/phim/the-angry-birds-movie-3/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Trên Con Đường Mới','Trung tìm con đường mới giữa các xung đột gia đình, quyền lực và quá khứ. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/tren-con-duong-moi.webp',NULL,'120','2027-01-01','Trần Bảo Sơn','Trần Bảo Sơn, Juliet Bảo Ngọc, Doãn Quốc Đam, Huỳnh Kiến An','Việt Nam','T18','coming_soon','https://moveek.com/phim/tren-con-duong-moi/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/tren-con-duong-moi/' OR Title='Trên Con Đường Mới');
INSERT IGNORE INTO genres (Name) VALUES ('Lãng mạn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Lãng mạn' WHERE m.Source_url='https://moveek.com/phim/tren-con-duong-moi/';
INSERT IGNORE INTO genres (Name) VALUES ('Hành động');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hành động' WHERE m.Source_url='https://moveek.com/phim/tren-con-duong-moi/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Độc Phụ','Một phụ nữ mất tích nhiều năm trở về với vẻ ngoài khác thường, khơi lại bí mật của gia đình.','/public/images/movies/imported/doc-phu.webp',NULL,'128','2027-01-01','Banjong Pisanthanakun',NULL,'Thái Lan',NULL,'coming_soon','https://moveek.com/phim/doc-phu/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/doc-phu/' OR Title='Độc Phụ');
INSERT IGNORE INTO genres (Name) VALUES ('Bí ẩn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Bí ẩn' WHERE m.Source_url='https://moveek.com/phim/doc-phu/';
INSERT IGNORE INTO genres (Name) VALUES ('Kinh dị');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Kinh dị' WHERE m.Source_url='https://moveek.com/phim/doc-phu/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Cộng Trừ Nhân Chia','Một nữ sinh tìm hiểu những vụ việc bí ẩn tại ngôi trường mới và phát hiện mặt tối phía sau. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/cong-tru-nhan-chia.webp',NULL,'120','2027-01-08','Lý Chí Vỹ (Irving Ly)','Anh Thư, Lâm Thanh Mỹ','Việt Nam',NULL,'coming_soon','https://moveek.com/phim/cong-tru-nhan-chia/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/cong-tru-nhan-chia/' OR Title='Cộng Trừ Nhân Chia');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/cong-tru-nhan-chia/';
INSERT IGNORE INTO genres (Name) VALUES ('Giật gân');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giật gân' WHERE m.Source_url='https://moveek.com/phim/cong-tru-nhan-chia/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Viên Đạn Cuối Cùng','Hành trình của vận động viên Hoàng Xuân Vinh qua khó khăn và nỗ lực chinh phục mục tiêu thể thao. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/vien-dan-cuoi-cung.webp',NULL,'120','2027-01-08','Đinh Tuấn Vũ','Nhan Phúc Vinh','Việt Nam',NULL,'coming_soon','https://moveek.com/phim/vien-dan-cuoi-cung/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/vien-dan-cuoi-cung/' OR Title='Viên Đạn Cuối Cùng');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/vien-dan-cuoi-cung/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Lái Chị Vào Tim Em','Những chuyến xe thường ngày của Diễm và Phúc dần trở thành khởi đầu cho một mối quan hệ. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/lai-chi-vao-tim-em.webp',NULL,'120','2027-01-08','Quản Phương Thanh','Đỗ Nhật Hoàng, Steven Nguyễn, LAMOON, Tạ Lâm, Hứa Minh Đạt','Việt Nam',NULL,'coming_soon','https://moveek.com/phim/lai-chi-vao-tim-em/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/lai-chi-vao-tim-em/' OR Title='Lái Chị Vào Tim Em');
INSERT IGNORE INTO genres (Name) VALUES ('Lãng mạn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Lãng mạn' WHERE m.Source_url='https://moveek.com/phim/lai-chi-vao-tim-em/';
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/lai-chi-vao-tim-em/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Conan: Vụ Án Mạng Số 30','Conan và nhóm bạn lần theo bí ẩn về tiền giả sau một vụ án ở nhà máy in tiền.','/public/images/movies/imported/conan-vu-an-mang-so-30.webp',NULL,'93','2027-01-08',NULL,NULL,NULL,'T13','coming_soon','https://moveek.com/phim/conan-vu-an-mang-so-30/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/conan-vu-an-mang-so-30/' OR Title='Conan: Vụ Án Mạng Số 30');
INSERT IGNORE INTO genres (Name) VALUES ('Hành động');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hành động' WHERE m.Source_url='https://moveek.com/phim/conan-vu-an-mang-so-30/';
INSERT IGNORE INTO genres (Name) VALUES ('Bí ẩn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Bí ẩn' WHERE m.Source_url='https://moveek.com/phim/conan-vu-an-mang-so-30/';
INSERT IGNORE INTO genres (Name) VALUES ('Hoạt hình');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Hoạt hình' WHERE m.Source_url='https://moveek.com/phim/conan-vu-an-mang-so-30/';
INSERT IGNORE INTO genres (Name) VALUES ('Tội phạm');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Tội phạm' WHERE m.Source_url='https://moveek.com/phim/conan-vu-an-mang-so-30/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Ma Cúp Bế','Một tai nạn dẫn Nala đến cô bé và búp bê bí ẩn, khởi đầu chuỗi hiện tượng kỳ lạ.','/public/images/movies/imported/the-doll-ghawiah.webp',NULL,'110','2027-01-08','Guntur Soeharjanto','Titi Kamal, Darius Sinathrya, Sara Wijayanto, Aisyah Aqilah, Laura Moane','Indonesia',NULL,'coming_soon','https://moveek.com/phim/the-doll-ghawiah/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/the-doll-ghawiah/' OR Title='Ma Cúp Bế');
INSERT IGNORE INTO genres (Name) VALUES ('Bí ẩn');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Bí ẩn' WHERE m.Source_url='https://moveek.com/phim/the-doll-ghawiah/';
INSERT IGNORE INTO genres (Name) VALUES ('Giật gân');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Giật gân' WHERE m.Source_url='https://moveek.com/phim/the-doll-ghawiah/';
INSERT IGNORE INTO genres (Name) VALUES ('Kinh dị');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Kinh dị' WHERE m.Source_url='https://moveek.com/phim/the-doll-ghawiah/';
INSERT INTO movies (Title,Description,Poster,Trailer,Duration,Release_date,Director,Actors,Producer,Age_rating,Status,Source_url) SELECT 'Nhất Quỷ Nhì Ma','Lớp học 11A6 đối diện những bí ẩn xoay quanh một giao ước với thế lực ma quỷ. (Thời lượng 120 phút dùng để lập lịch demo, chưa xác nhận.)','/public/images/movies/imported/nhat-quy-nhi-ma.webp',NULL,'120','2027-01-15',NULL,NULL,'Việt Nam',NULL,'coming_soon','https://moveek.com/phim/nhat-quy-nhi-ma/' FROM DUAL WHERE NOT EXISTS(SELECT 1 FROM movies WHERE Source_url='https://moveek.com/phim/nhat-quy-nhi-ma/' OR Title='Nhất Quỷ Nhì Ma');
INSERT IGNORE INTO genres (Name) VALUES ('Chính kịch');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Chính kịch' WHERE m.Source_url='https://moveek.com/phim/nhat-quy-nhi-ma/';
INSERT IGNORE INTO genres (Name) VALUES ('Kinh dị');
INSERT IGNORE INTO movie_genres (Movie_ID,Genre_ID) SELECT m.Movie_ID,g.Genre_ID FROM movies m JOIN genres g ON g.Name='Kinh dị' WHERE m.Source_url='https://moveek.com/phim/nhat-quy-nhi-ma/';

-- Mỗi hàng ghế từ CSDL; fresh demo Standard 126 đơn + 7 đôi, Deluxe 48 đơn + 4 đôi.
CREATE TEMPORARY TABLE cx_n(n INT PRIMARY KEY);
INSERT INTO cx_n VALUES (1),(2),(3),(4),(5),(6),(7),(8),(9),(10),(11),(12),(13),(14);
CREATE TEMPORARY TABLE cx_layout(room_type VARCHAR(30),row_letter CHAR(1),qty INT,seat_type VARCHAR(30));
INSERT INTO cx_layout VALUES ('Standard','A',14,'Standard'),('Standard','B',14,'Standard'),('Standard','C',14,'Standard'),('Standard','D',14,'Standard'),('Standard','E',14,'Standard'),('Standard','F',14,'Standard'),('Standard','G',14,'Standard'),('Standard','H',14,'Standard'),('Standard','I',14,'Standard'),('Standard','J',7,'Couple'),('Deluxe','A',8,'Standard'),('Deluxe','B',8,'Standard'),('Deluxe','C',8,'Standard'),('Deluxe','D',8,'Standard'),('Deluxe','E',8,'Standard'),('Deluxe','F',8,'Standard'),('Deluxe','G',4,'Couple');
INSERT INTO seats(Room_ID,Seat_number,Seat_type,Price)
SELECT r.Room_ID,CONCAT(l.row_letter,LPAD(n.n,2,'0')),l.seat_type,0 FROM rooms r JOIN cx_layout l ON l.room_type=r.Room_type JOIN cx_n n ON n.n<=l.qty;
DROP TEMPORARY TABLE cx_layout,cx_n;

-- Chính sách thành viên.
INSERT INTO membership_cards (Tier_code,Name,Subtitle,Ticket_price,Food_discount,Ticket_discount,Min_points,Min_spending,Condition_text,Benefits,Sort_order)
VALUES ('CFRIEND','C-Friend','Thành viên mới',45000,10,5,0,0,'Chi tiêu tích lũy từ 0đ','Giá vé thành viên; ưu đãi vé và bắp nước',1),
('CVIP','C-VIP','Thành viên VIP',45000,15,10,500,2000000,'Chi tiêu tích lũy từ 2.000.000đ','Ưu đãi thành viên VIP',2),
('CDIAMOND','C-Diamond','Thành viên Kim Cương',45000,20,15,1000,10000000,'Chi tiêu tích lũy từ 10.000.000đ','Ưu đãi thành viên Kim Cương',3);

-- 3. LỊCH CHIẾU DEMO 7 NGÀY, KHÔNG CHỒNG SUẤT.
DROP TEMPORARY TABLE IF EXISTS cx_movies;
 DROP TEMPORARY TABLE IF EXISTS cx_rooms;
 CREATE TEMPORARY TABLE cx_movies(seq INT AUTO_INCREMENT PRIMARY KEY, id INT, duration INT, release_day DATE, end_day DATE);
 INSERT INTO cx_movies (id,duration,release_day,end_day) SELECT Movie_ID,Duration,Release_date,End_date FROM movies WHERE Status='now_showing' AND Duration BETWEEN 1 AND 220 AND (Release_date IS NULL OR Release_date<=DATE_ADD(CURDATE(),INTERVAL 7 DAY)) AND (End_date IS NULL OR End_date>=CURDATE()) ORDER BY Movie_ID;
 CREATE TEMPORARY TABLE cx_rooms(seq INT AUTO_INCREMENT PRIMARY KEY,id INT);
 INSERT INTO cx_rooms(id) SELECT r.Room_ID FROM rooms r JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID WHERE c.Status=1 AND r.Status=1 AND EXISTS(SELECT 1 FROM seats se WHERE se.Room_ID=r.Room_ID) ORDER BY r.Room_ID;
 SELECT COUNT(*) INTO movie_count FROM cx_movies;
 SELECT COUNT(*) INTO room_count FROM cx_rooms;
 IF movie_count>0 AND room_count>0 THEN
 WHILE day_offset<7 DO
  SET slot_nr=0;
  WHILE slot_nr<4 DO
   SET room_nr=1;
   WHILE room_nr<=room_count DO
    SELECT id INTO rid FROM cx_rooms WHERE seq=room_nr;
    SET movie_nr=movie_nr+1;
    SELECT id,duration INTO mid,mins FROM cx_movies WHERE seq=MOD(movie_nr-1,movie_count)+1;
    SET start_at=TIMESTAMP(DATE_ADD(CURDATE(),INTERVAL day_offset DAY),MAKETIME(9+4*slot_nr,30,0));
    SET end_at=DATE_ADD(start_at,INTERVAL mins MINUTE);
    IF start_at>NOW() AND EXISTS(SELECT 1 FROM cx_movies WHERE id=mid AND (release_day IS NULL OR release_day<=DATE(start_at)) AND (end_day IS NULL OR end_day>=DATE(start_at))) AND NOT EXISTS (SELECT 1 FROM showtimes WHERE Room_ID=rid AND Status='scheduled' AND Start_time<end_at AND End_time>start_at) THEN
      INSERT INTO showtimes(Movie_ID,Room_ID,Start_time,End_time,Ticket_price,Status,Format) VALUES(mid,rid,start_at,end_at,IF(EXISTS(SELECT 1 FROM rooms r JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID WHERE r.Room_ID=rid AND c.Name LIKE '%Hà Nội%'),49000,75000),'scheduled','2D');
    END IF;
    SET room_nr=room_nr+1;
   END WHILE;
   SET slot_nr=slot_nr+1;
  END WHILE;
  SET day_offset=day_offset+1;
 END WHILE;
 END IF;
 DROP TEMPORARY TABLE cx_movies,cx_rooms;

 -- 4. Kiểm tra điều kiện cơ bản trước khi commit seed.
 IF (SELECT COUNT(*) FROM movies) <> 43
    OR (SELECT COUNT(*) FROM cinemas) <> 10
    OR (SELECT COUNT(*) FROM rooms) <> 20
    OR (SELECT COUNT(*) FROM seats) <> 1850
    OR (SELECT COUNT(*) FROM membership_cards) <> 3
    OR EXISTS(SELECT 1 FROM rooms r WHERE r.Total_seats<>(SELECT COUNT(*) FROM seats s WHERE s.Room_ID=r.Room_ID))
    OR NOT EXISTS(SELECT 1 FROM showtimes WHERE Start_time>NOW() AND Status='scheduled')
 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CineX demo seed validation failed; use a new empty database to retry.';
 END IF;

 COMMIT;
 SELECT 'OK: CineX V6.2 installed' AS install_status,
        (SELECT COUNT(*) FROM movies) AS movies,
        (SELECT COUNT(*) FROM rooms) AS rooms,
        (SELECT COUNT(*) FROM seats) AS seats,
        (SELECT COUNT(*) FROM showtimes) AS showtimes;
END$$
DELIMITER ;
CALL cx_install_v62();
DROP PROCEDURE IF EXISTS cx_install_v62;
