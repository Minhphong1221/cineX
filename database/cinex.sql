-- =====================================================================
-- DATABASE: cinex (Schema Mới Hoàn Chỉnh)
-- =====================================================================

DROP DATABASE IF EXISTS `cinex`;
CREATE DATABASE `cinex` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cinex`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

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
  `Avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
  PRIMARY KEY (`BookingDetail_ID`),
  UNIQUE KEY `uq_booking_details_showtime_seat` (`Showtime_ID`,`Seat_ID`),
  KEY `fk_booking_details_booking_showtime` (`Booking_ID`,`Showtime_ID`),
  KEY `fk_booking_details_seats` (`Seat_ID`),
  CONSTRAINT `fk_booking_details_booking_showtime` FOREIGN KEY (`Booking_ID`,`Showtime_ID`) REFERENCES `bookings` (`Booking_ID`, `Showtime_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_details_seats` FOREIGN KEY (`Seat_ID`) REFERENCES `seats` (`Seat_ID`) ON DELETE RESTRICT ON UPDATE CASCADE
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
  `Booking_ID` int NOT NULL,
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

-- =====================================================================
-- SEED DATA CHUẨN
-- =====================================================================

INSERT INTO `roles` (`Role_ID`, `Name`, `Description`) VALUES
(1, 'admin', 'Quản trị viên hệ thống CineX'),
(2, 'staff', 'Nhân viên rạp chiếu phim'),
(3, 'customer', 'Khách hàng thành viên');

-- Mật khẩu mặc định: 123456
INSERT INTO `users` (`User_ID`, `Role_ID`, `Full_name`, `Email`, `Password`, `Phone`) VALUES
(1, 1, 'Quản Trị Viên CineX', 'admin@cinx.vn', '$2y$10$bQtNyRkz9HB3CSrR9fGxveiZltw7b4yWswB3Mpq0PiLTnfxKkSEQi', '0901234567'),
(2, 3, 'Nguyễn Minh Anh', 'khach@cinx.vn', '$2y$10$bQtNyRkz9HB3CSrR9fGxveiZltw7b4yWswB3Mpq0PiLTnfxKkSEQi', '0912345678');

INSERT INTO `cinemas` (`Cinema_ID`, `Name`, `Address`, `Phone`, `Status`) VALUES
(1, 'CineX Parkcity Hà Nội', 'Tầng 3, TTTM The LINC, Khu đô thị ParkCity Hanoi, 165 Lê Trọng Tấn, Q. Hà Đông, Hà Nội', '02473008886', 1);

INSERT INTO `genres` (`Genre_ID`, `Name`) VALUES
(1, 'Hành Động'),
(2, 'Tình Cảm - Tâm Lý'),
(3, 'Hài Hước'),
(4, 'Kinh Dị'),
(5, 'Hoạt Hình'),
(6, 'Khoa Học Viễn Tưởng');

INSERT INTO `movies` (`Movie_ID`, `Title`, `Description`, `Poster`, `Trailer`, `Duration`, `Release_date`, `Director`, `Actors`, `Age_rating`, `Status`) VALUES
(1, 'Chị Chị Em Em 3', 'Câu chuyện kịch tính về những bí mật hào môn, tình chị em và cuộc chiến quyền lực đầy bất ngờ.', 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 115, CURDATE(), 'Nguyễn Hữu Hoàng', 'Lan Ngọc, Chi Pu, Kỳ Duyên', 'T16', 'now_showing'),
(2, 'Dune: Hành Tinh Cát - Phần 2', 'Paul Atreides hợp nhất với Chani và người Fremen trong cuộc chiến báo thù những kẻ đã hủy diệt gia đình mình.', 'https://images.unsplash.com/photo-1534447677768-be436bb09401?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=Way9Dexny3w', 166, CURDATE(), 'Denis Villeneuve', 'Timothée Chalamet, Zendaya', 'T13', 'now_showing'),
(3, 'Những Mảnh Ghép Cảm Xúc 2', 'Bước vào tuổi thiếu niên, tâm trí Riley xuất hiện những cảm xúc hoàn toàn mới khiến trụ sở não bộ đảo lộn.', 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=LEjhY15eCx0', 96, CURDATE(), 'Kelsey Mann', 'Amy Poehler, Maya Hawke', 'P', 'now_showing'),
(4, 'Quật Mộ Trùng Ma', 'Một gia đình giàu có thuê hai pháp sư trẻ để giải mã lời nguyền bí ẩn từ ngôi mộ tổ tiên.', 'https://images.unsplash.com/photo-1509248961158-e54f6934749c?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 134, CURDATE(), 'Jang Jae-hyun', 'Choi Min-sik, Kim Go-eun', 'T16', 'now_showing'),
(5, 'Lật Mặt 8: Vòng Tay Nắng', 'Câu chuyện cảm động xen lẫn tiếng cười về tình cảm gia đình, ước mơ tuổi trẻ và sự thấu hiểu giữa các thế hệ.', 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 130, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Lý Hải', 'Đoàn Thế Vinh, Hồng Thu', 'T13', 'coming_soon'),
(6, 'Godzilla x Kong: Đế Chế Mới', 'Hai quái thú huyền thoại hợp sức đối đầu mối đe dọa khổng lồ ẩn sâu dưới lòng Trái Đất.', 'https://images.unsplash.com/photo-1626814026160-2237a95fc5a0?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=qqrpMRDuPfc', 115, DATE_ADD(CURDATE(), INTERVAL 14 DAY), 'Adam Wingard', 'Rebecca Hall, Brian Tyree Henry', 'T13', 'coming_soon'),
(7, 'Deadpool & Wolverine', 'Cặp bài trùng lầy lội nhất vũ trụ điện ảnh bước vào nhiệm vụ thay đổi lịch sử đa vũ trụ.', 'https://images.unsplash.com/photo-1509347528160-9a9e33742cdb?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=73_1biulkYk', 128, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'Shawn Levy', 'Ryan Reynolds, Hugh Jackman', 'T18', 'coming_soon'),
(8, 'Mai', 'Hành trình tìm kiếm hạnh phúc và vượt qua định kiến của người phụ nữ mang nhiều vết thương lòng.', 'https://images.unsplash.com/photo-1478720568477-152d9b164e26?auto=format&fit=crop&w=600&q=80', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 131, CURDATE(), 'Trấn Thành', 'Phương Anh Đào, Tuấn Trần', 'T18', 'now_showing');

INSERT INTO `movie_genres` (`Movie_ID`, `Genre_ID`) VALUES
(1, 2), (2, 1), (3, 5), (4, 4), (5, 3), (6, 6), (7, 1), (8, 2);

INSERT INTO `rooms` (`Cinema_ID`, `Name`, `Room_type`, `Total_seats`)
SELECT `Cinema_ID`, 'Rạp 01', NULL, 279 FROM `cinemas`;

INSERT INTO `rooms` (`Cinema_ID`, `Name`, `Room_type`, `Total_seats`)
SELECT `Cinema_ID`, 'Rạp 02', NULL, 279 FROM `cinemas`;

INSERT INTO `rooms` (`Cinema_ID`, `Name`, `Room_type`, `Total_seats`)
SELECT `Cinema_ID`, 'Rạp 03', NULL, 279 FROM `cinemas`;

INSERT INTO `showtimes` (`Movie_ID`, `Room_ID`, `Start_time`, `End_time`, `Ticket_price`, `Status`, `Format`)
SELECT m.Movie_ID, r.Room_ID,
       TIMESTAMP(d.dt, t.st),
       ADDTIME(TIMESTAMP(d.dt, t.st), SEC_TO_TIME(m.Duration * 60)),
       CASE WHEN r.Cinema_ID = 6 THEN 49000.00 ELSE 75000.00 END,
       'scheduled',
       '2D'
FROM `movies` m
CROSS JOIN `rooms` r
CROSS JOIN (
  SELECT CURDATE() AS dt
  UNION ALL SELECT DATE_ADD(CURDATE(), INTERVAL 1 DAY)
  UNION ALL SELECT DATE_ADD(CURDATE(), INTERVAL 2 DAY)
) d
CROSS JOIN (
  SELECT '10:15:00' AS st
  UNION ALL SELECT '14:55:00'
  UNION ALL SELECT '18:30:00'
  UNION ALL SELECT '21:15:00'
) t
WHERE m.Status = 'now_showing';

INSERT INTO `products` (`Name`, `Description`, `Price`, `Category`, `Stock`, `Status`) VALUES
('COMBO NHÀ GẤU', '1 Bánh Que + 1 Coke 32oz + 1 Bắp 2 Ngăn 64oz Phô Mai & Caramel', 274000.00, 'COMBO', 100, 1),
('COMBO GẤU', '1 Coke 32oz + 1 Bắp Ngọt 64oz', 134000.00, 'COMBO', 100, 1),
('COMBO CÓ GẤU', '2 Coke 32oz + 1 Bắp 2 Ngăn 64oz', 144000.00, 'COMBO', 100, 1),
('BẮP NGỌT / PHÔ MAI 64OZ', '1 Hộp Bắp Lớn 64oz (Chọn vị Ngọt / Phô Mai / Caramel)', 65000.00, 'SNACK', 100, 1),
('COCA-COLA / PEPSI 32OZ', '1 Ly Nước Ngọt Tươi 32oz mát lạnh', 37000.00, 'DRINK', 100, 1),
('NƯỚC SUỐI AQUAFINA', '1 Chai Nước Tinh Khiết 500ml', 20000.00, 'DRINK', 100, 1);

INSERT INTO `vouchers` (`Code`, `Title`, `Description`, `Conditions`, `Notes`, `Discount_type`, `Discount_value`, `Min_order`, `Start_date`, `End_date`, `Usage_limit`, `Status`) VALUES
('CINX45K', 'HAPPY DAY | THỨ 2 - ĐỒNG GIÁ 45K CHO MỌI SUẤT CHIẾU', 'Thứ 2 hàng tuần, đồng giá vé 45K / vé 2D cho mọi khách hàng tại CineX', 'Đồng giá 45.000đ / vé 2D;\nĐồng giá 55.000đ / vé 3D;\nĐồng giá 95.000đ / vé C''MÊ (giường nằm).', 'Khách hàng có thể mua trực tiếp tại rạp, app/web CineX.\nKhông áp dụng vào các ngày Lễ, Tết hoặc suất chiếu đặc biệt.', 'percent', 30.00, 0.00, NOW(), DATE_ADD(NOW(), INTERVAL 90 DAY), 1000, 1),
('CSCHOOL45K', 'C''SCHOOL | ƯU ĐÃI GIÁ VÉ TỪ 45K DÀNH RIÊNG CHO HSSV/U22/GIÁO VIÊN', 'Ưu đãi giá vé chỉ từ 45K dành cho Học sinh Sinh viên, U22 và Giáo viên cả tuần', 'Giá vé ưu đãi 45.000đ / vé 2D áp dụng vào Thứ 2 và trước 10h00;\nGiá vé ưu đãi 49.000đ / vé 2D áp dụng tất cả các suất chiếu còn lại.', 'Xuất trình thẻ HSSV hoặc CCCD/VNeID dưới 22 tuổi tại rạp.', 'percent', 20.00, 0.00, NOW(), DATE_ADD(NOW(), INTERVAL 90 DAY), 1000, 1);

INSERT INTO `banners` (`id`, `title`, `image`, `link_url`, `sort_order`, `status`) VALUES
(1, 'Hành trình 12 năm CineX Quốc Thanh', '/public/images/slides/slide-5.jpg', '#promotions', 1, 'active'),
(2, 'Chị Chị Em Em 3 - Suất chiếu đặc biệt', '/public/images/slides/slide-3.jpg', '#now-showing', 2, 'active'),
(3, 'Tuần lễ văn hóa Việt Nam - Vui Hội Rinh Quà', '/public/images/slides/slide-2.jpg', '#promotions', 3, 'active'),
(4, 'Giảm ngay 10% bắp nước - Mã CNS10ONL', '/public/images/slides/slide-1.jpg', '#promotions', 4, 'active'),
(5, 'C-Morning - Tặng ngay 1 bắp ngọt suất trước 12:00', '/public/images/slides/slide-4.jpg', '#promotions', 5, 'active');

SET FOREIGN_KEY_CHECKS = 1;
