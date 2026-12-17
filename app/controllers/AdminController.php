<?php
require_once ROOT_PATH . '/app/services/MovieFormats.php';
require_once ROOT_PATH . '/app/services/Pricing.php';
/**
 * AdminController - Trang quản trị hệ thống CineX Cinema (Schema mới)
 */
class AdminController extends Controller
{
    private function requireAdmin(): void
    {
        $this->requireLogin();
        if (($_SESSION['user']['role'] ?? '') !== 'admin') {
            $this->setFlash('warning', 'Bạn không có quyền truy cập trang Quản trị Admin.');
            $this->redirect('home/index');
        }
    }

    private function requireMutation(): void
    {
        if ($_SERVER['REQUEST_METHOD']!=='POST' || !$this->verifyCsrf($_POST['csrf_token']??null)) {
            $this->setFlash('warning','Thao tác không hợp lệ.'); $this->redirect('admin/index');
        }
    }

    public function toggleUserStatus(string $id='0'): void
    {
        $this->requireAdmin(); $this->requireMutation();
        $userId=(int)$id;
        if ($userId===(int)$_SESSION['user']['id']) {$this->setFlash('warning','Không thể khóa tài khoản của chính bạn.');$this->redirect('admin/index#users-panel');}
        $db=Database::getConnection();
        if($db && $userId>0){
            $q=$db->prepare("UPDATE users u JOIN roles r ON r.Role_ID=u.Role_ID SET u.Status=IF(u.Status='active','locked','active'), u.Session_version=u.Session_version+1 WHERE u.User_ID=? AND r.Name<>'admin'");
            $db->beginTransaction();
            try { $q->execute([$userId]); if($q->rowCount()) $db->prepare('DELETE FROM seat_holds WHERE User_ID=?')->execute([$userId]); $db->commit(); } catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
            $this->setFlash($q->rowCount()?'success':'warning',$q->rowCount()?'Đã cập nhật trạng thái tài khoản.':'Không thể thay đổi tài khoản quản trị.');
        } $this->redirect('admin/index#users-panel');
    }

    public function index(): void
    {
        $this->requireAdmin();

        $db = Database::getConnection();
        $movieModel = $this->model('Movie');
        $cinemaModel = $this->model('Cinema');
        $this->model('User');

        $nowShowing = $movieModel->getByStatus('now_showing', 100, true);
        $comingSoon = $movieModel->getByStatus('coming_soon', 100, true);
        $movies = array_merge($nowShowing, $comingSoon);
        $genres = $movieModel->getGenres();
        $cinemas = $cinemaModel->getAll();
        $promotions = $cinemaModel->getPromotions(50);

        $fromDate = trim($_GET['from'] ?? '');
        $toDate = trim($_GET['to'] ?? '');

        $users = [];
        $revenueSummary = [
            'total_revenue'  => 0,
            'today_revenue'  => 0,
            'month_revenue'  => 0,
            'total_discount' => 0,
            'total_bookings' => 0,
        ];
        $revenueByCinema = [];
        $revenueByMovie = [];
        $recentBookings = [];
        $foodDrinks = [];
        $banners = [];
        $rooms = [];

        if ($db) {
            $rooms = $db->query("SELECT Room_ID AS id, Name AS name, Room_type AS room_type, Total_seats AS total_seats FROM rooms WHERE Status=1 ORDER BY Room_ID ASC")->fetchAll();
            $uSql = "SELECT u.User_ID AS id, u.Full_name AS full_name, u.Email AS email,
                            u.Phone AS phone, r.Name AS role, u.Status AS status,
                            COALESCE((SELECT SUM(b.Total_amount) FROM bookings b WHERE b.User_ID = u.User_ID AND b.Status = 'confirmed' AND EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid')), 0) AS total_spending
                     FROM users u
                     INNER JOIN roles r ON u.Role_ID = r.Role_ID
                     ORDER BY u.User_ID DESC";
            $users = $db->query($uSql)->fetchAll();
            foreach ($users as &$u) {
                $tier = Pricing::membership($db,(int)$u['id']);
                $u['tier_name'] = $tier['name'];
            }
            unset($u);

            $dateWhere = " WHERE b.Status = 'confirmed' AND EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid')";
            $dateParams = [];
            if ($fromDate !== '') {
                $dateWhere .= " AND DATE(b.Created_at) >= :from_date";
                $dateParams['from_date'] = $fromDate;
            }
            if ($toDate !== '') {
                $dateWhere .= " AND DATE(b.Created_at) <= :to_date";
                $dateParams['to_date'] = $toDate;
            }

            $sumStmt = $db->prepare(
                "SELECT
                    COUNT(*) AS total_bookings,
                    COALESCE(SUM(b.Total_amount), 0) AS total_revenue,
                    COALESCE(SUM(b.Discount_amount), 0) AS total_discount,
                    COALESCE(SUM(CASE WHEN DATE(b.Created_at) = CURDATE() THEN b.Total_amount ELSE 0 END), 0) AS today_revenue,
                    COALESCE(SUM(CASE WHEN YEAR(b.Created_at) = YEAR(CURDATE()) AND MONTH(b.Created_at) = MONTH(CURDATE()) THEN b.Total_amount ELSE 0 END), 0) AS month_revenue
                 FROM bookings b" . $dateWhere
            );
            $sumStmt->execute($dateParams);
            $revenueSummary = $sumStmt->fetch() ?: $revenueSummary;

            $cinStmt = $db->prepare(
                "SELECT COALESCE(c.Name, 'Chưa xác định') AS cinema_name,
                        COUNT(b.Booking_ID) AS orders_count,
                        COALESCE(SUM(b.Total_amount), 0) AS revenue
                 FROM bookings b
                 INNER JOIN showtimes s ON b.Showtime_ID = s.Showtime_ID
                 INNER JOIN rooms r ON s.Room_ID = r.Room_ID
                 INNER JOIN cinemas c ON r.Cinema_ID = c.Cinema_ID" . $dateWhere . "
                 GROUP BY c.Cinema_ID, c.Name
                 ORDER BY revenue DESC"
            );
            $cinStmt->execute($dateParams);
            $revenueByCinema = $cinStmt->fetchAll();

            $movStmt = $db->prepare(
                "SELECT COALESCE(m.Title, 'Vé xem phim') AS movie_title,
                        COUNT(b.Booking_ID) AS orders_count,
                        COALESCE(SUM(b.Total_amount), 0) AS revenue
                 FROM bookings b
                 INNER JOIN showtimes s ON b.Showtime_ID = s.Showtime_ID
                 INNER JOIN movies m ON s.Movie_ID = m.Movie_ID" . $dateWhere . "
                 GROUP BY m.Movie_ID, m.Title
                 ORDER BY revenue DESC"
            );
            $movStmt->execute($dateParams);
            $revenueByMovie = $movStmt->fetchAll();

            $bookStmt = $db->prepare(
                "SELECT b.Booking_ID AS id, b.Booking_code AS booking_code, b.Created_at AS booking_date,
                        b.Total_amount AS final_amount, b.Subtotal AS total_amount, b.Status AS status,
                        u.Full_name AS customer_name, u.Email AS customer_email,
                        c.Name AS cinema_name, m.Title AS movie_title,
                        GROUP_CONCAT(st.Seat_number ORDER BY st.Seat_number SEPARATOR ', ') AS booked_seats
                 FROM bookings b
                 LEFT JOIN users u ON b.User_ID = u.User_ID
                 INNER JOIN showtimes s ON b.Showtime_ID = s.Showtime_ID
                 INNER JOIN movies m ON s.Movie_ID = m.Movie_ID
                 INNER JOIN rooms r ON s.Room_ID = r.Room_ID
                 INNER JOIN cinemas c ON r.Cinema_ID = c.Cinema_ID
                 LEFT JOIN booking_details bd ON b.Booking_ID = bd.Booking_ID
                 LEFT JOIN seats st ON bd.Seat_ID = st.Seat_ID" . $dateWhere . "
                 GROUP BY b.Booking_ID
                 ORDER BY b.Created_at DESC, b.Booking_ID DESC
                 LIMIT 50"
            );
            $bookStmt->execute($dateParams);
            $recentBookings = $bookStmt->fetchAll();

            $foodDrinks = $db->query(
                "SELECT Product_ID AS id, Name AS name, Description AS description, Image AS image,
                        Price AS price, Category AS category, Stock AS stock, Status AS status
                 FROM products ORDER BY Category ASC, Product_ID DESC"
            )->fetchAll();
            $banners = $db->query("SELECT * FROM banners ORDER BY sort_order ASC, id DESC")->fetchAll();
            try {
                $membershipCards = $db->query(
                    "SELECT Card_ID AS id, Tier_code AS tier_code, Name AS name, Subtitle AS subtitle,
                            Ticket_price AS ticket_price, Food_discount AS food_discount,
                            Ticket_discount AS ticket_discount, Min_points AS min_points, Min_spending AS min_spending,
                            Condition_text AS condition_text, Benefits AS benefits,
                            Card_image AS card_image, Status AS status, Sort_order AS sort_order
                     FROM membership_cards ORDER BY Sort_order ASC, Card_ID ASC"
                )->fetchAll();
            } catch (Throwable $e) {
                $membershipCards = [];
            }
        }

        $stats = [
            'now_showing' => count($nowShowing),
            'coming_soon' => count($comingSoon),
            'cinemas'     => count($cinemas),
            'users'       => count($users),
            'promotions'  => count($promotions),
        ];

        $this->view('admin/index', [
            'pageTitle'       => 'Quản trị hệ thống - CineX Admin',
            'stats'           => $stats,
            'revenueSummary'  => $revenueSummary,
            'revenueByCinema' => $revenueByCinema,
            'revenueByMovie'  => $revenueByMovie,
            'recentBookings'  => $recentBookings,
            'foodDrinks'      => $foodDrinks,
            'membershipCards' => $membershipCards ?? [],
            'banners'         => $banners,
            'rooms'           => $rooms,
            'fromDate'        => $fromDate,
            'toDate'          => $toDate,
            'movies'          => $movies,
            'genres'          => $genres,
            'cinemas'         => $cinemas,
            'promotions'      => $promotions,
            'users'           => $users,
            'dbConnected'     => $db !== null,
            'csrfToken'       => $this->csrfToken(),
            'flash'           => $this->getFlash(),
        ]);
    }

    public function exportRevenue(): void
    {
        $this->requireAdmin();
        $db = Database::getConnection();

        $fromDate = trim($_GET['from'] ?? '');
        $toDate = trim($_GET['to'] ?? '');

        $rows = [];
        $summary = ['total_bookings' => 0, 'total_revenue' => 0, 'total_discount' => 0];

        if ($db) {
            $dateWhere = " WHERE b.Status = 'confirmed' AND EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid')";
            $params = [];
            if ($fromDate !== '') {
                $dateWhere .= " AND DATE(b.Created_at) >= :from_date";
                $params['from_date'] = $fromDate;
            }
            if ($toDate !== '') {
                $dateWhere .= " AND DATE(b.Created_at) <= :to_date";
                $params['to_date'] = $toDate;
            }

            $sumStmt = $db->prepare(
                "SELECT COUNT(*) AS total_bookings,
                        COALESCE(SUM(b.Total_amount), 0) AS total_revenue,
                        COALESCE(SUM(b.Discount_amount), 0) AS total_discount
                 FROM bookings b" . $dateWhere
            );
            $sumStmt->execute($params);
            $summary = $sumStmt->fetch() ?: $summary;

            $stmt = $db->prepare(
                "SELECT b.Booking_ID AS id, b.Booking_code AS booking_code, b.Created_at AS booking_date,
                        u.Full_name AS full_name, u.Email AS email,
                        m.Title AS movie_title, c.Name AS cinema_name,
                        GROUP_CONCAT(st.Seat_number ORDER BY st.Seat_number SEPARATOR ', ') AS booked_seats,
                        b.Subtotal AS total_amount, b.Discount_amount AS discount_amount,
                        b.Total_amount AS final_amount, b.Status AS status
                 FROM bookings b
                 LEFT JOIN users u ON b.User_ID = u.User_ID
                 INNER JOIN showtimes s ON b.Showtime_ID = s.Showtime_ID
                 INNER JOIN movies m ON s.Movie_ID = m.Movie_ID
                 INNER JOIN rooms r ON s.Room_ID = r.Room_ID
                 INNER JOIN cinemas c ON r.Cinema_ID = c.Cinema_ID
                 LEFT JOIN booking_details bd ON b.Booking_ID = bd.Booking_ID
                 LEFT JOIN seats st ON bd.Seat_ID = st.Seat_ID" . $dateWhere . "
                 GROUP BY b.Booking_ID
                 ORDER BY b.Created_at DESC, b.Booking_ID DESC"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
        }

        $filename = 'cinex_doanh_thu_' . date('Y-m-d_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['BÁO CÁO DOANH THU HỆ THỐNG RẠP CINEX']);
        fputcsv($out, ['Ngày xuất báo cáo', date('d/m/Y H:i:s')]);
        fputcsv($out, ['Khoảng thời gian', ($fromDate ?: 'Từ đầu') . ' đến ' . ($toDate ?: 'Hiện tại')]);
        fputcsv($out, ['Tổng số đơn vé', (int)$summary['total_bookings']]);
        fputcsv($out, ['Tổng giảm giá (VND)', number_format((float)$summary['total_discount'], 0, ',', '.')]);
        fputcsv($out, ['Tổng doanh thu thực nhận (VND)', number_format((float)$summary['total_revenue'], 0, ',', '.')]);
        fputcsv($out, []);

        fputcsv($out, [
            'ID', 'Mã đặt vé', 'Ngày đặt', 'Khách hàng', 'Email', 'Phim', 'Cụm rạp', 'Ghế',
            'Tổng tiền (VND)', 'Giảm giá (VND)', 'Thành tiền (VND)', 'Trạng thái'
        ]);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                $r['booking_code'] ?: ('CX-' . $r['id']),
                $r['booking_date'],
                $r['full_name'] ?: 'Khách vãng lai',
                $r['email'] ?: '',
                $r['movie_title'] ?: 'Vé xem phim',
                $r['cinema_name'] ?: '',
                $r['booked_seats'] ?: '',
                (float)$r['total_amount'],
                (float)$r['discount_amount'],
                (float)$r['final_amount'],
                $r['status'] ?: 'confirmed',
            ]);
        }

        fclose($out);
        exit;
    }

    private function resolveGenreId(PDO $db, string $genreName): int
    {
        if ($genreName === '') {
            return 1;
        }
        $gStmt = $db->prepare("SELECT Genre_ID FROM genres WHERE LOWER(Name) = LOWER(?) LIMIT 1");
        $gStmt->execute([$genreName]);
        $existingGenre = $gStmt->fetchColumn();
        if ($existingGenre) {
            return (int)$existingGenre;
        }
        $insGenre = $db->prepare("INSERT INTO genres (Name) VALUES (?)");
        $insGenre->execute([$genreName]);
        return (int)$db->lastInsertId();
    }

    private function handlePosterUpload(string $currentImage, string $redirectPath): string
    {
        if (empty($_FILES['poster_file']) || $_FILES['poster_file']['error'] === UPLOAD_ERR_NO_FILE) {
            return $currentImage;
        }
        if ($_FILES['poster_file']['error'] !== UPLOAD_ERR_OK || $_FILES['poster_file']['size'] > 5 * 1024 * 1024) {
            $this->setFlash('warning', 'Ảnh không hợp lệ hoặc vượt quá 5MB.');
            $this->redirect($redirectPath);
        }

        $ext = strtolower(pathinfo($_FILES['poster_file']['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($_FILES['poster_file']['tmp_name']);
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            $this->setFlash('warning', 'Chỉ chấp nhận file ảnh JPG, PNG, WEBP hoặc GIF.');
            $this->redirect($redirectPath);
        }

        $uploadDir = ROOT_PATH . '/public/images/movies';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $fileName = 'movie_' . uniqid('', true) . '.' . $ext;
        if (move_uploaded_file($_FILES['poster_file']['tmp_name'], $uploadDir . '/' . $fileName)) {
            return '/public/images/movies/' . $fileName;
        }
        return $currentImage;
    }

    private function parseShowtimeSlots(array $selectedSlots, string $customTimes): array
    {
        $raw = $selectedSlots;
        if ($customTimes !== '') {
            foreach (preg_split('/[,;\s]+/', $customTimes) as $part) {
                if (trim($part) !== '') {
                    $raw[] = trim($part);
                }
            }
        }
        $valid = [];
        foreach ($raw as $t) {
            if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $t, $m)) {
                $valid[] = str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2] . ':00';
            }
        }
        $valid = array_values(array_unique($valid));
        sort($valid);
        return !empty($valid) ? $valid : ['10:15:00', '14:55:00', '18:30:00', '21:15:00'];
    }

    private function parseSpecificDates(string $listRaw, string $singleRaw): array
    {
        $parts = [];
        if ($listRaw !== '') {
            $parts = array_merge($parts, preg_split('/[,;\s]+/', $listRaw));
        }
        if ($singleRaw !== '') {
            $parts[] = $singleRaw;
        }
        $today = date('Y-m-d');
        $valid = [];
        foreach ($parts as $d) {
            $d = trim($d);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && $d >= $today) {
                $valid[] = $d;
            }
        }
        $valid = array_values(array_unique($valid));
        sort($valid);
        return $valid;
    }

    private function parseRoomTimeMap(array $roomIds, array $roomTimesPost, array $roomCustomPost): array
    {
        $map = [];
        foreach ($roomIds as $rid) {
            $slots = $roomTimesPost[$rid] ?? ($roomTimesPost[(string)$rid] ?? []);
            $custom = trim((string)($roomCustomPost[$rid] ?? ($roomCustomPost[(string)$rid] ?? '')));
            if (!is_array($slots)) {
                $slots = [];
            }
            $parsed = $this->parseShowtimeSlots($slots, $custom);
            if (!empty($parsed)) {
                $map[$rid] = $parsed;
            }
        }
        return $map;
    }

    /**
     * Sinh suất chiếu theo từng phòng riêng biệt, tự động kiểm tra và chặn trùng giờ trong cùng phòng rạp.
     * Trả về ['created' => int, 'conflicts' => string[]].
     */
    private function generateMovieShowtimes(PDO $db, int $movieId, array $roomTimeMap, string $weekStartYmd, int $duration, string $format = '2D', array $weekdays = [], array $specificDates = []): array
    {
        $todayTs = strtotime(date('Y-m-d'));
        $movieQ=$db->prepare('SELECT Release_date,End_date FROM movies WHERE Movie_ID=?');
        $movieQ->execute([$movieId]); $movieDates=$movieQ->fetch()?:[];
        $targetDates = [];

        if ($weekStartYmd !== '' && !empty($weekdays)) {
            $mondayTs = strtotime($weekStartYmd);
            if ($mondayTs) {
                for ($offset = 0; $offset < 7; $offset++) {
                    $ts = strtotime('+' . $offset . ' days', $mondayTs);
                    if ($ts < $todayTs) {
                        continue;
                    }
                    $isoDow = (int)date('N', $ts);
                    if (in_array($isoDow, $weekdays, true)) {
                        $targetDates[] = date('Y-m-d', $ts);
                    }
                }
            }
        }

        foreach ($specificDates as $sd) {
            $ts = strtotime($sd);
            if ($ts && $ts >= $todayTs) {
                $targetDates[] = date('Y-m-d', $ts);
            }
        }

        $targetDates = array_values(array_unique($targetDates));
        sort($targetDates);
        if (empty($targetDates) || empty($roomTimeMap)) {
            return ['created' => 0, 'conflicts' => []];
        }

        $overlapStmt = $db->prepare(
            "SELECT m.Title AS movie_title, r.Name AS room_name,
                    TIME_FORMAT(s.Start_time, '%H:%i') AS s_time,
                    TIME_FORMAT(s.End_time, '%H:%i') AS e_time
             FROM showtimes s
             INNER JOIN movies m ON s.Movie_ID = m.Movie_ID
             INNER JOIN rooms r ON s.Room_ID = r.Room_ID
             WHERE s.Room_ID = ? AND s.Status != 'cancelled'
               AND s.Start_time < ? AND s.End_time > ?
             LIMIT 1 FOR UPDATE"
        );
        $insStmt = $db->prepare(
            "INSERT INTO showtimes (Movie_ID, Room_ID, Start_time, End_time, Ticket_price, Status, Format)
             VALUES (?, ?, ?, ?, ?, 'scheduled', ?)"
        );

        $created = 0;
        $conflicts = [];
        $nowStr = date('Y-m-d H:i:s');

        foreach ($targetDates as $dayStr) {
            if ((!empty($movieDates['Release_date']) && $dayStr<$movieDates['Release_date']) || (!empty($movieDates['End_date']) && $dayStr>$movieDates['End_date'])) continue;
            foreach ($roomTimeMap as $rid => $timeSlots) {
                foreach ($timeSlots as $tm) {
                    $startDt = $dayStr . ' ' . $tm;
                    if ($startDt < $nowStr) {
                        continue;
                    }
                    $endDt = date('Y-m-d H:i:s', strtotime($startDt) + $duration * 60);

                    try {
                        $db->beginTransaction();
                        $lock=$db->prepare("SELECT c.Name FROM rooms r JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID WHERE r.Room_ID=? AND r.Status=1 AND c.Status=1 AND EXISTS(SELECT 1 FROM seats se WHERE se.Room_ID=r.Room_ID) FOR UPDATE");
                        $lock->execute([$rid]); $cinema=$lock->fetchColumn();
                        if(!$cinema) {$db->rollBack();continue;}
                        $overlapStmt->execute([$rid, $endDt, $startDt]);
                        $conflict = $overlapStmt->fetch();
                        if ($conflict) {
                            if (count($conflicts) < 5) $conflicts[] = $conflict['room_name'].' ('.date('d/m',strtotime($dayStr)).' '.substr($tm,0,5).' trùng '.$conflict['movie_title'].')';
                            $db->rollBack();continue;
                        }
                        $insStmt->execute([$movieId,$rid,$startDt,$endDt,Pricing::defaultAdult((string)$cinema),$format]);
                        $db->commit();$created++;
                    } catch(Throwable $e) {
                        if($db->inTransaction())$db->rollBack();
                        error_log('CineX schedule: '.$e->getMessage());
                        if(count($conflicts)<5)$conflicts[]='Không tạo được suất '.$dayStr.' '.$tm.' phòng #'.$rid;
                    }
                }
            }
        }

        return ['created' => $created, 'conflicts' => $conflicts];
    }

    public function addMovie(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->setFlash('warning', 'Yêu cầu không hợp lệ.');
            $this->redirect('admin/index');
        }

        $db = Database::getConnection();
        if (!$db) {
            $this->setFlash('warning', 'Chưa kết nối được cơ sở dữ liệu.');
            $this->redirect('admin/index');
        }

        $title = trim($_POST['title'] ?? '');
        $genreName = trim($_POST['genre_name'] ?? '');
        $duration = (int)($_POST['duration'] ?? 0);
        $releaseDate = trim($_POST['release_date'] ?? date('Y-m-d')) ?: date('Y-m-d');
        $endDate = trim($_POST['end_date'] ?? '') ?: date('Y-m-d', strtotime('+30 days', strtotime($releaseDate)));
        $trailer = trim($_POST['trailer'] ?? '');
        $ageRating = trim($_POST['age_rating'] ?? 'P') ?: 'P';

        if (mb_strlen($title) < 1 || mb_strlen($title) > 255) {
            $this->setFlash('warning', 'Tên phim phải từ 1 đến 255 ký tự.');
            $this->redirect('admin/index#movies-panel');
        }
        if ($genreName === '' || mb_strlen($genreName) > 100) {
            $this->setFlash('warning', 'Vui lòng nhập thể loại phim hợp lệ (tối đa 100 ký tự).');
            $this->redirect('admin/index#movies-panel');
        }
        if ($duration < 30 || $duration > 400) {
            $this->setFlash('warning', 'Thời lượng phim phải từ 30 đến 400 phút.');
            $this->redirect('admin/index#movies-panel');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $releaseDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $this->setFlash('warning', 'Ngày bắt đầu hoặc ngày kết thúc không đúng định dạng.');
            $this->redirect('admin/index#movies-panel');
        }
        if ($endDate < $releaseDate) {
            $this->setFlash('warning', 'Ngày kết thúc / hết hạn phải lớn hơn hoặc bằng ngày bắt đầu chiếu.');
            $this->redirect('admin/index#movies-panel');
        }
        if ($trailer !== '' && !filter_var($trailer, FILTER_VALIDATE_URL)) {
            $this->setFlash('warning', 'URL Trailer YouTube không hợp lệ.');
            $this->redirect('admin/index#movies-panel');
        }
        if (mb_strlen($ageRating) > 10) {
            $this->setFlash('warning', 'Độ tuổi phân loại tối đa 10 ký tự (VD: P, K, T13, T16, T18).');
            $this->redirect('admin/index#movies-panel');
        }

        $genreId = $this->resolveGenreId($db, $genreName);
        $roomIds = array_values(array_unique(array_filter(array_map('intval', $_POST['room_ids'] ?? []))));
        if (empty($roomIds)) {
            $firstRoomId = (int)($db->query("SELECT Room_ID FROM rooms WHERE Status=1 ORDER BY Room_ID ASC LIMIT 1")->fetchColumn() ?: 1);
            $roomIds = [$firstRoomId];
        }

        $format = trim((string)($_POST['format'] ?? '2D')) ?: '2D';
        if (!in_array($format, MovieFormats::SCHEDULE, true)) { $this->setFlash('warning','Định dạng suất chiếu không hợp lệ.'); $this->redirect('admin/index'); }
        $subtitleOrDub = trim($_POST['subtitle_or_dub'] ?? '') ?: 'Phụ Đề Việt';
        $producer = trim($_POST['producer'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['now_showing', 'coming_soon'], true) ? $_POST['status'] : 'now_showing';
        $roomTimeMap = $this->parseRoomTimeMap($roomIds, $_POST['room_times'] ?? [], $_POST['room_custom_times'] ?? []);
        $weekStart = trim($_POST['schedule_week'] ?? '');
        $weekdays = array_values(array_unique(array_filter(array_map('intval', $_POST['show_weekdays'] ?? []), fn($d) => $d >= 1 && $d <= 7)));
        $specificDates = $this->parseSpecificDates(trim($_POST['specific_dates'] ?? ''), trim($_POST['specific_date_picker'] ?? ''));
        $director = trim($_POST['director'] ?? '');
        $actors = trim($_POST['cast'] ?? '');
        $description = trim($_POST['description'] ?? 'Phim mới tại hệ thống rạp CineX.');
        $poster = $this->handlePosterUpload('https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&w=600&q=80', 'admin/index');

        $stmt = $db->prepare(
            "INSERT INTO movies (Title, Description, Poster, Trailer, Duration, Release_date, End_date, Director, Actors, Producer, Subtitle_or_dub, Age_rating, Status)
             VALUES (:title, :description, :poster, :trailer, :duration, :release_date, :end_date, :director, :actors, :producer, :subtitle_or_dub, :age_rating, :status)"
        );
        $stmt->execute([
            'title'           => $title,
            'description'     => $description,
            'poster'          => $poster,
            'trailer'         => $trailer,
            'duration'        => $duration,
            'release_date'    => $releaseDate,
            'end_date'        => $endDate !== '' ? $endDate : null,
            'director'        => $director !== '' ? $director : null,
            'actors'          => $actors !== '' ? $actors : null,
            'producer'        => $producer !== '' ? $producer : null,
            'subtitle_or_dub' => $subtitleOrDub,
            'age_rating'      => $ageRating,
            'status'          => $status,
        ]);

        $newMovieId = (int)$db->lastInsertId();
        $scheduleReport = ['created' => 0, 'conflicts' => []];
        if ($newMovieId > 0) {
            $db->prepare("INSERT IGNORE INTO movie_genres (Movie_ID, Genre_ID) VALUES (?, ?)")->execute([$newMovieId, $genreId]);

            if ($status === 'now_showing' && !empty($roomTimeMap) && (($weekStart !== '' && !empty($weekdays)) || !empty($specificDates))) {
                $scheduleReport = $this->generateMovieShowtimes($db, $newMovieId, $roomTimeMap, $weekStart, $duration, $format, $weekdays, $specificDates);
            }
        }

        $msg = 'Đã thêm phim "' . $title . '" (chiếu đến ' . date('d/m/Y', strtotime($endDate)) . ', tạo ' . $scheduleReport['created'] . ' suất chiếu)!';
        if (!empty($scheduleReport['conflicts'])) {
            $msg .= ' Bỏ qua suất trùng giờ: ' . implode('; ', $scheduleReport['conflicts']);
        }
        $this->setFlash(!empty($scheduleReport['conflicts']) ? 'warning' : 'success', $msg);
        $this->redirect('admin/index#movie-list-panel');
    }

    public function editMovie(string $id = '0'): void
    {
        $this->requireAdmin();
        $movieId = (int)$id;
        $db = Database::getConnection();
        if (!$db || $movieId <= 0) {
            $this->setFlash('warning', 'Không tìm thấy phim cần chỉnh sửa.');
            $this->redirect('admin/index');
        }

        $movieModel = $this->model('Movie');
        $cinemaModel = $this->model('Cinema');
        $movie = $movieModel->getById($movieId);
        if (!$movie) {
            $this->setFlash('warning', 'Phim không tồn tại.');
            $this->redirect('admin/index');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $this->setFlash('warning', 'Phiên làm việc không hợp lệ (CSRF).');
                $this->redirect('admin/editMovie/' . $movieId);
            }

            $title = trim($_POST['title'] ?? '');
            $genreName = trim($_POST['genre_name'] ?? '');
            $duration = (int)($_POST['duration'] ?? 0);
            $releaseDate = trim($_POST['release_date'] ?? date('Y-m-d')) ?: date('Y-m-d');
            $endDate = trim($_POST['end_date'] ?? '');
            $trailer = trim($_POST['trailer'] ?? '');
            $ageRating = trim($_POST['age_rating'] ?? 'P') ?: 'P';

            if (mb_strlen($title) < 1 || mb_strlen($title) > 255) {
                $this->setFlash('warning', 'Tên phim phải từ 1 đến 255 ký tự.');
                $this->redirect('admin/editMovie/' . $movieId);
            }
            if ($genreName === '' || mb_strlen($genreName) > 100) {
                $this->setFlash('warning', 'Thể loại phim không hợp lệ.');
                $this->redirect('admin/editMovie/' . $movieId);
            }
            if ($duration < 30 || $duration > 400) {
                $this->setFlash('warning', 'Thời lượng phim phải từ 30 đến 400 phút.');
                $this->redirect('admin/editMovie/' . $movieId);
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $releaseDate) || ($endDate!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) || $endDate < $releaseDate))) {
                $this->setFlash('warning', 'Ngày kết thúc / hết hạn phải lớn hơn hoặc bằng ngày bắt đầu chiếu.');
                $this->redirect('admin/editMovie/' . $movieId);
            }
            if ($trailer !== '' && !filter_var($trailer, FILTER_VALIDATE_URL)) {
                $this->setFlash('warning', 'URL Trailer YouTube không hợp lệ.');
                $this->redirect('admin/editMovie/' . $movieId);
            }
            if (mb_strlen($ageRating) > 10) {
                $this->setFlash('warning', 'Độ tuổi phân loại tối đa 10 ký tự.');
                $this->redirect('admin/editMovie/' . $movieId);
            }

            $genreId = $this->resolveGenreId($db, $genreName);
            $subtitleOrDub = trim($_POST['subtitle_or_dub'] ?? '') ?: 'Phụ Đề Việt';
            $producer = trim($_POST['producer'] ?? '');
            $status = in_array($_POST['status'] ?? '', ['now_showing', 'coming_soon'], true) ? $_POST['status'] : 'now_showing';
            $weekStart = trim($_POST['schedule_week'] ?? '');
            $weekdays = array_values(array_unique(array_filter(array_map('intval', $_POST['show_weekdays'] ?? []), fn($d) => $d >= 1 && $d <= 7)));
            $specificDates = $this->parseSpecificDates(trim($_POST['specific_dates'] ?? ''), trim($_POST['specific_date_picker'] ?? ''));
            $director = trim($_POST['director'] ?? '');
            $actors = trim($_POST['cast'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $poster = $this->handlePosterUpload($movie['image'] ?? '', 'admin/editMovie/' . $movieId);

            if((int)$movie['duration']!==$duration || ($movie['status']??'')!==$status || ($movie['release_date']??'')!==$releaseDate || ($movie['end_date']??'')!==$endDate) {
                $q=$db->prepare("SELECT COUNT(*) FROM showtimes WHERE Movie_ID=? AND Status='scheduled' AND End_time>NOW()");
                $q->execute([$movieId]);
                if((int)$q->fetchColumn()>0) {$this->setFlash('warning','Không đổi thời lượng/trạng thái/ngày chiếu khi còn lịch đang mở. Xử lý lịch hợp lệ trong Quản lý suất chiếu trước.');$this->redirect('admin/editMovie/'.$movieId);}
            }
            $stmt = $db->prepare(
                "UPDATE movies
                 SET Title = :title, Description = :description, Poster = :poster, Trailer = :trailer,
                     Duration = :duration, Release_date = :release_date, End_date = :end_date, Director = :director,
                     Actors = :actors, Producer = :producer, Subtitle_or_dub = :subtitle_or_dub,
                     Age_rating = :age_rating, Status = :status
                 WHERE Movie_ID = :id"
            );
            $stmt->execute([
                'title'           => $title,
                'description'     => $description,
                'poster'          => $poster,
                'trailer'         => $trailer,
                'duration'        => $duration,
                'release_date'    => $releaseDate,
                'end_date'        => $endDate !== '' ? $endDate : null,
                'director'        => $director !== '' ? $director : null,
                'actors'          => $actors !== '' ? $actors : null,
                'producer'        => $producer !== '' ? $producer : null,
                'subtitle_or_dub' => $subtitleOrDub,
                'age_rating'      => $ageRating,
                'status'          => $status,
                'id'              => $movieId,
            ]);

            $db->prepare("DELETE FROM movie_genres WHERE Movie_ID = ?")->execute([$movieId]);
            $db->prepare("INSERT IGNORE INTO movie_genres (Movie_ID, Genre_ID) VALUES (?, ?)")->execute([$movieId, $genreId]);

            $roomIds = array_values(array_unique(array_filter(array_map('intval', $_POST['room_ids'] ?? []))));
            $roomTimeMap = $this->parseRoomTimeMap($roomIds, $_POST['room_times'] ?? [], $_POST['room_custom_times'] ?? []);
            // Retain existing schedules unless the administrator explicitly requests replacement.
            if (!empty($_POST['replace_schedule']) && !empty($roomTimeMap) && (($weekStart!=='' && !empty($weekdays)) || !empty($specificDates))) {
                $db->prepare("UPDATE showtimes s SET s.Status='cancelled' WHERE s.Movie_ID=? AND s.Start_time>NOW() AND s.Status='scheduled' AND NOT EXISTS(SELECT 1 FROM bookings b WHERE b.Showtime_ID=s.Showtime_ID) AND NOT EXISTS(SELECT 1 FROM seat_holds h WHERE h.Showtime_ID=s.Showtime_ID AND h.Expires_at>NOW())")->execute([$movieId]);
            }
            $scheduleReport = ['created' => 0, 'conflicts' => []];
            if ($status === 'now_showing' && !empty($roomTimeMap) && (($weekStart !== '' && !empty($weekdays)) || !empty($specificDates))) {
                $scheduleReport = $this->generateMovieShowtimes($db, $movieId, $roomTimeMap, $weekStart, $duration, (in_array($_POST['format'] ?? '2D',MovieFormats::SCHEDULE,true)?($_POST['format']??'2D'):'2D'), $weekdays, $specificDates);
            }

            $msg = 'Đã cập nhật phim "' . $title . '" (' . $scheduleReport['created'] . ' suất chiếu)!';
            if (!empty($scheduleReport['conflicts'])) {
                $msg .= ' Đã chặn suất trùng giờ: ' . implode('; ', $scheduleReport['conflicts']);
            }
            $this->setFlash(!empty($scheduleReport['conflicts']) ? 'warning' : 'success', $msg);
            $this->redirect('admin/index#movie-list-panel');
        }

        $rooms = $db->query("SELECT Room_ID AS id, Name AS name, Room_type AS room_type, Total_seats AS total_seats FROM rooms WHERE Status=1 ORDER BY Room_ID ASC")->fetchAll();
        $srStmt = $db->prepare("SELECT DISTINCT Room_ID FROM showtimes WHERE Movie_ID = ? AND DATE(Start_time) >= CURDATE()");
        $srStmt->execute([$movieId]);
        $selectedRooms = array_map('intval', $srStmt->fetchAll(PDO::FETCH_COLUMN));

        $rtStmt = $db->prepare("SELECT Room_ID, TIME_FORMAT(Start_time, '%H:%i') AS tm FROM showtimes WHERE Movie_ID = ? AND DATE(Start_time) >= CURDATE() GROUP BY Room_ID, tm ORDER BY tm ASC");
        $rtStmt->execute([$movieId]);
        $selectedRoomTimes = [];
        foreach ($rtStmt->fetchAll() as $row) {
            $selectedRoomTimes[(int)$row['Room_ID']][] = $row['tm'];
        }

        $wdStmt = $db->prepare("SELECT DISTINCT (WEEKDAY(Start_time) + 1) FROM showtimes WHERE Movie_ID = ? AND DATE(Start_time) >= CURDATE() ORDER BY 1 ASC");
        $wdStmt->execute([$movieId]);
        $selectedWeekdays = array_map('intval', $wdStmt->fetchAll(PDO::FETCH_COLUMN));

        $dtStmt = $db->prepare("SELECT DISTINCT DATE(Start_time) FROM showtimes WHERE Movie_ID = ? AND DATE(Start_time) >= CURDATE() ORDER BY 1 ASC");
        $dtStmt->execute([$movieId]);
        $scheduledDates = $dtStmt->fetchAll(PDO::FETCH_COLUMN);

        $this->view('admin/edit_movie', [
            'pageTitle'         => 'Chỉnh sửa phim - CineX Admin',
            'movie'             => $movie,
            'genres'            => $movieModel->getGenres(),
            'cinemas'           => $cinemaModel->getAll(),
            'rooms'             => $rooms,
            'selectedRooms'     => $selectedRooms,
            'selectedRoomTimes' => $selectedRoomTimes,
            'selectedWeekdays'  => $selectedWeekdays,
            'scheduledDates'    => $scheduledDates,
            'csrfToken'         => $this->csrfToken(),
            'flash'             => $this->getFlash(),
        ]);
    }

    public function deleteMovie(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $movieId = (int)$id;
        $db = Database::getConnection();
        if ($db && $movieId > 0) {
            try {
                $db->beginTransaction();
                $q=$db->prepare("SELECT Showtime_ID FROM showtimes WHERE Movie_ID=? FOR UPDATE");$q->execute([$movieId]);$q->fetchAll();
                $q=$db->prepare("SELECT EXISTS(SELECT 1 FROM bookings b JOIN showtimes s ON s.Showtime_ID=b.Showtime_ID WHERE s.Movie_ID=?) OR EXISTS(SELECT 1 FROM seat_holds h JOIN showtimes s ON s.Showtime_ID=h.Showtime_ID WHERE s.Movie_ID=? AND h.Expires_at>NOW()) OR EXISTS(SELECT 1 FROM reviews WHERE Movie_ID=?)");$q->execute([$movieId,$movieId,$movieId]);
                if($q->fetchColumn())throw new RuntimeException('Không thể xóa phim có đơn, ghế đang giữ hoặc đánh giá.');
                $db->prepare("DELETE FROM showtimes WHERE Movie_ID = ?")->execute([$movieId]);
                $db->prepare("DELETE FROM movies WHERE Movie_ID = ?")->execute([$movieId]);
                $db->commit();
                $this->setFlash('success', 'Đã xóa phim #' . $movieId . '.');
            } catch (Throwable $e) {
                if($db->inTransaction()) $db->rollBack();
                $this->setFlash('warning', 'Không thể xóa phim có lịch sử hoặc ghế đang giữ.');
            }
        }
        $this->redirect('admin/index#movie-list-panel');
    }

    public function addBanner(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->setFlash('warning', 'Yêu cầu không hợp lệ.');
            $this->redirect('admin/index#banners-panel');
        }

        $db = Database::getConnection();
        if (!$db) {
            $this->setFlash('warning', 'Chưa kết nối được cơ sở dữ liệu.');
            $this->redirect('admin/index#banners-panel');
        }

        $title = 'Banner #' . date('d/m H:i');
        $linkUrl = trim($_POST['link_url'] ?? '#promotions') ?: '#promotions';
        if (!preg_match('#^(#|/|https?://)#i', $linkUrl)) {
            $this->setFlash('warning', 'Liên kết banner phải bắt đầu bằng #, / hoặc http(s)://.');
            $this->redirect('admin/index#banners-panel');
        }
        $sortOrder = max(0, (int)($_POST['sort_order'] ?? 1));

        if (empty($_FILES['banner_file']) || $_FILES['banner_file']['error'] === UPLOAD_ERR_NO_FILE) {
            $this->setFlash('warning', 'Vui lòng chọn ảnh banner.');
            $this->redirect('admin/index#banners-panel');
        }

        $imagePath = '';
        if ($_FILES['banner_file']['error'] === UPLOAD_ERR_OK && $_FILES['banner_file']['size'] <= 6 * 1024 * 1024) {
            $ext = strtolower(pathinfo($_FILES['banner_file']['name'], PATHINFO_EXTENSION));
            $mime = mime_content_type($_FILES['banner_file']['tmp_name']);
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                $dir = ROOT_PATH . '/public/images/slides';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $fileName = 'slide_' . uniqid('', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['banner_file']['tmp_name'], $dir . '/' . $fileName)) {
                    $imagePath = '/public/images/slides/' . $fileName;
                }
            }
        }

        if ($imagePath === '') {
            $this->setFlash('warning', 'File ảnh không hợp lệ hoặc vượt quá 6MB.');
            $this->redirect('admin/index#banners-panel');
        }

        $stmt = $db->prepare("INSERT INTO banners (title, image, link_url, sort_order, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->execute([$title, $imagePath, $linkUrl, $sortOrder]);

        $this->setFlash('success', 'Đã thêm banner mới lên trang chủ!');
        $this->redirect('admin/index#banners-panel');
    }

    public function toggleBannerStatus(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $bannerId = (int)$id;
        $db = Database::getConnection();
        if ($db && $bannerId > 0) {
            $db->prepare("UPDATE banners SET status = IF(status = 'active', 'hidden', 'active') WHERE id = ?")->execute([$bannerId]);
            $this->setFlash('success', 'Đã cập nhật trạng thái banner #' . $bannerId . '.');
        }
        $this->redirect('admin/index#banners-panel');
    }

    public function deleteBanner(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $bannerId = (int)$id;
        $db = Database::getConnection();
        if ($db && $bannerId > 0) {
            $db->prepare("DELETE FROM banners WHERE id = ?")->execute([$bannerId]);
            $this->setFlash('success', 'Đã xóa banner #' . $bannerId . '.');
        }
        $this->redirect('admin/index#banners-panel');
    }

    public function addPromotion(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->setFlash('warning', 'Yêu cầu không hợp lệ.');
            $this->redirect('admin/index#promotions-panel');
        }

        $db = Database::getConnection();
        if (!$db) {
            $this->setFlash('warning', 'Chưa kết nối được cơ sở dữ liệu.');
            $this->redirect('admin/index#promotions-panel');
        }

        $code = strtoupper(trim($_POST['code'] ?? ''));
        if ($code === '') {
            $code = 'CINEX' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        }
        if (!preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
            $this->setFlash('warning', 'Mã khuyến mãi chỉ gồm chữ in hoa, số, gạch ngang/dưới (3-50 ký tự).');
            $this->redirect('admin/index#promotions-panel');
        }
        $title = trim($_POST['title'] ?? '');
        $discountType = ($_POST['discount_type']??'percent')==='fixed'?'fixed':'percent';
        $discountPercent = (float)($_POST['discount_percent'] ?? 0);
        $minOrder=max(0,(float)($_POST['min_order']??0)); $maxDiscount=trim((string)($_POST['max_discount']??''))===''?null:max(0,(float)$_POST['max_discount']);
        $usageLimit=max(1,min(1000000,(int)($_POST['usage_limit']??1000)));
        $startRaw = trim($_POST['start_date'] ?? '') ?: date('Y-m-d');
        $endRaw = trim($_POST['end_date'] ?? '') ?: date('Y-m-d', strtotime('+60 days'));
        $description = trim($_POST['description'] ?? '');
        $conditions = trim($_POST['conditions'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if (mb_strlen($title) < 2 || mb_strlen($title) > 200) {
            $this->setFlash('warning', 'Tiêu đề khuyến mãi phải từ 2 đến 200 ký tự.');
            $this->redirect('admin/index#promotions-panel');
        }
        if ($discountPercent < 1 || $discountPercent > ($discountType==='fixed'?10000000:100)) {
            $this->setFlash('warning', 'Mức giảm không hợp lệ.');
            $this->redirect('admin/index#promotions-panel');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startRaw) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endRaw) || $endRaw < $startRaw) {
            $this->setFlash('warning', 'Ngày kết thúc khuyến mãi phải lớn hơn hoặc bằng ngày bắt đầu.');
            $this->redirect('admin/index#promotions-panel');
        }
        $startDate = $startRaw . ' 00:00:00';
        $endDate = $endRaw . ' 23:59:59';

        $image = null;
        if (!empty($_FILES['promo_image']) && $_FILES['promo_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['promo_image']['error'] === UPLOAD_ERR_OK && $_FILES['promo_image']['size'] <= 5 * 1024 * 1024) {
                $ext = strtolower(pathinfo($_FILES['promo_image']['name'], PATHINFO_EXTENSION));
                $mime = mime_content_type($_FILES['promo_image']['tmp_name']);
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                    $dir = ROOT_PATH . '/public/images/promotions';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    $fileName = 'promo_' . uniqid('', true) . '.' . $ext;
                    if (move_uploaded_file($_FILES['promo_image']['tmp_name'], $dir . '/' . $fileName)) {
                        $image = '/public/images/promotions/' . $fileName;
                    }
                }
            }
        }

        try {
            $stmt = $db->prepare(
                "INSERT INTO vouchers (Code, Title, Description, Image, Conditions, Notes, Discount_type, Discount_value, Min_order, Max_discount, Start_date, End_date, Usage_limit, Status)
                 VALUES (:code, :title, :description, :image, :conditions, :notes, :discount_type, :discount_value, :min_order, :max_discount, :start_date, :end_date, :usage_limit, 1)"
            );
            $stmt->execute([
                'code'           => $code,
                'title'          => $title,
                'description'    => $description,
                'image'          => $image,
                'conditions'     => $conditions !== '' ? $conditions : null,
                'notes'          => $notes !== '' ? $notes : null,
                'discount_value' => $discountPercent,
                'discount_type'=>$discountType,'min_order'=>$minOrder,'max_discount'=>$maxDiscount,'usage_limit'=>$usageLimit,
                'start_date'     => $startDate,
                'end_date'       => $endDate,
            ]);
            $this->setFlash('success', 'Đã thêm chương trình khuyến mãi "' . $title . '"!');
        } catch (PDOException $e) {
            $this->setFlash('warning', 'Mã khuyến mãi "' . $code . '" đã tồn tại hoặc dữ liệu không hợp lệ.');
        }

        $this->redirect('admin/index#promotions-panel');
    }

    public function editPromotion(string $id = '0'): void
    {
        $this->requireAdmin();
        $promoId = (int)$id;
        $db = Database::getConnection();
        if (!$db || $promoId <= 0) {
            $this->setFlash('warning', 'Không tìm thấy khuyến mãi cần chỉnh sửa.');
            $this->redirect('admin/index#promotions-panel');
        }

        $stmt = $db->prepare(
            "SELECT Voucher_ID AS id, Code AS code, Title AS title, Discount_value AS discount_percent, Discount_type AS discount_type, Min_order AS min_order, Max_discount AS max_discount, Usage_limit AS usage_limit,
                    DATE(Start_date) AS start_date, DATE(End_date) AS end_date,
                    Description AS description, Image AS image, Conditions AS conditions, Notes AS notes,
                    CASE WHEN Status = 1 THEN 'active' ELSE 'inactive' END AS status
             FROM vouchers WHERE Voucher_ID = ? LIMIT 1"
        );
        $stmt->execute([$promoId]);
        $promo = $stmt->fetch();
        if (!$promo) {
            $this->setFlash('warning', 'Khuyến mãi không tồn tại.');
            $this->redirect('admin/index#promotions-panel');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $this->setFlash('warning', 'Phiên làm việc không hợp lệ (CSRF).');
                $this->redirect('admin/editPromotion/' . $promoId);
            }

            $code = strtoupper(trim($_POST['code'] ?? ''));
            if ($code === '') {
                $code = 'CINEX' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            }
            if (!preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
                $this->setFlash('warning', 'Mã khuyến mãi chỉ gồm chữ in hoa, số, gạch ngang/dưới (3-50 ký tự).');
                $this->redirect('admin/editPromotion/' . $promoId);
            }
            $title = trim($_POST['title'] ?? '');
            if (mb_strlen($title) < 2 || mb_strlen($title) > 200) {
                $this->setFlash('warning', 'Tiêu đề khuyến mãi phải từ 2 đến 200 ký tự.');
                $this->redirect('admin/editPromotion/' . $promoId);
            }

            $discountType = ($_POST['discount_type']??'percent')==='fixed'?'fixed':'percent';
        $discountPercent = (float)($_POST['discount_percent'] ?? 0);
        $minOrder=max(0,(float)($_POST['min_order']??0)); $maxDiscount=trim((string)($_POST['max_discount']??''))===''?null:max(0,(float)$_POST['max_discount']);
        $usageLimit=max(1,min(1000000,(int)($_POST['usage_limit']??1000)));
            if ($discountPercent < 1 || $discountPercent > ($discountType==='fixed'?10000000:100)) {
                $this->setFlash('warning', 'Mức giảm không hợp lệ.');
                $this->redirect('admin/editPromotion/' . $promoId);
            }
            $startRaw = trim($_POST['start_date'] ?? '') ?: date('Y-m-d');
            $endRaw = trim($_POST['end_date'] ?? '') ?: date('Y-m-d', strtotime('+60 days'));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startRaw) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endRaw) || $endRaw < $startRaw) {
                $this->setFlash('warning', 'Ngày kết thúc khuyến mãi phải lớn hơn hoặc bằng ngày bắt đầu.');
                $this->redirect('admin/editPromotion/' . $promoId);
            }
            $startDate = $startRaw . ' 00:00:00';
            $endDate = $endRaw . ' 23:59:59';
            $statusVal = (($_POST['status'] ?? '') === 'inactive') ? 0 : 1;
            $description = trim($_POST['description'] ?? '');
            $conditions = trim($_POST['conditions'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            $image = $promo['image'] ?? null;
            if (!empty($_FILES['promo_image']) && $_FILES['promo_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['promo_image']['error'] === UPLOAD_ERR_OK && $_FILES['promo_image']['size'] <= 5 * 1024 * 1024) {
                    $ext = strtolower(pathinfo($_FILES['promo_image']['name'], PATHINFO_EXTENSION));
                    $mime = mime_content_type($_FILES['promo_image']['tmp_name']);
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                        $dir = ROOT_PATH . '/public/images/promotions';
                        if (!is_dir($dir)) {
                            mkdir($dir, 0775, true);
                        }
                        $fileName = 'promo_' . uniqid('', true) . '.' . $ext;
                        if (move_uploaded_file($_FILES['promo_image']['tmp_name'], $dir . '/' . $fileName)) {
                            $image = '/public/images/promotions/' . $fileName;
                        }
                    }
                }
            }

            try {
                $upd = $db->prepare(
                    "UPDATE vouchers
                     SET Code = :code, Title = :title, Discount_type=:discount_type, Discount_value = :discount_value, Min_order=:min_order, Max_discount=:max_discount, Usage_limit=:usage_limit,
                         Start_date = :start_date, End_date = :end_date, Description = :description,
                         Image = :image, Conditions = :conditions, Notes = :notes, Status = :status
                     WHERE Voucher_ID = :id"
                );
                $upd->execute([
                    'code'           => $code,
                    'title'          => $title,
                    'discount_value' => $discountPercent,
                'discount_type'=>$discountType,'min_order'=>$minOrder,'max_discount'=>$maxDiscount,'usage_limit'=>$usageLimit,
                    'start_date'     => $startDate,
                    'end_date'       => $endDate,
                    'description'    => $description,
                    'image'          => $image,
                    'conditions'     => $conditions !== '' ? $conditions : null,
                    'notes'          => $notes !== '' ? $notes : null,
                    'status'         => $statusVal,
                    'id'             => $promoId,
                ]);
                $this->setFlash('success', 'Đã cập nhật khuyến mãi "' . $title . '"!');
                $this->redirect('admin/index#promotions-panel');
            } catch (PDOException $e) {
                $this->setFlash('warning', 'Mã khuyến mãi "' . $code . '" đã tồn tại.');
                $this->redirect('admin/editPromotion/' . $promoId);
            }
        }

        $this->view('admin/edit_promotion', [
            'pageTitle' => 'Chỉnh sửa khuyến mãi - CineX Admin',
            'promo'     => $promo,
            'csrfToken' => $this->csrfToken(),
            'flash'     => $this->getFlash(),
        ]);
    }

    public function deletePromotion(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $promoId = (int)$id;
        $db = Database::getConnection();
        if ($db && $promoId > 0) {
            $db->prepare("UPDATE vouchers SET Status=0 WHERE Voucher_ID = ?")->execute([$promoId]);
            $this->setFlash('success', 'Đã ngừng khuyến mãi #' . $promoId . '.');
        }
        $this->redirect('admin/index#promotions-panel');
    }

    private function handleProductImageUpload(?string $currentImage): ?string
    {
        if (empty($_FILES['product_image']) || $_FILES['product_image']['error'] === UPLOAD_ERR_NO_FILE) {
            return $currentImage;
        }
        if ($_FILES['product_image']['error'] === UPLOAD_ERR_OK && $_FILES['product_image']['size'] <= 5 * 1024 * 1024) {
            $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $mime = mime_content_type($_FILES['product_image']['tmp_name']);
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                $dir = ROOT_PATH . '/public/images/products';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $fileName = 'prod_' . uniqid('', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['product_image']['tmp_name'], $dir . '/' . $fileName)) {
                    return '/webphim/public/images/products/' . $fileName;
                }
            }
        }
        return $currentImage;
    }

    private function resolveProductCategory(string $productType, string $singleGroup): string
    {
        if ($productType === 'combo') {
            return 'COMBO BẮP NƯỚC';
        }
        $allowed = ['BẮP RANG', 'NƯỚC NGỌT', 'SNACKS - KẸO'];
        return in_array($singleGroup, $allowed, true) ? $singleGroup : 'BẮP RANG';
    }

    public function addProduct(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->setFlash('warning', 'Yêu cầu không hợp lệ.');
            $this->redirect('admin/index#products-panel');
        }

        $db = Database::getConnection();
        if (!$db) {
            $this->setFlash('warning', 'Chưa kết nối được cơ sở dữ liệu.');
            $this->redirect('admin/index#products-panel');
        }

        $name = trim($_POST['name'] ?? '');
        $productType = trim($_POST['product_type'] ?? 'combo');
        $singleGroup = trim($_POST['single_group'] ?? 'BẮP RANG');
        $category = $this->resolveProductCategory($productType, $singleGroup);
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 100);
        $description = trim($_POST['description'] ?? '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $this->setFlash('warning', 'Tên sản phẩm phải từ 2 đến 150 ký tự.');
            $this->redirect('admin/index#products-panel');
        }
        if ($price < 1000 || $price > 50000000) {
            $this->setFlash('warning', 'Giá bán sản phẩm phải từ 1.000đ đến 50.000.000đ.');
            $this->redirect('admin/index#products-panel');
        }
        if ($stock < 0 || $stock > 100000) {
            $this->setFlash('warning', 'Số lượng tồn kho phải từ 0 đến 100.000.');
            $this->redirect('admin/index#products-panel');
        }

        $image = $this->handleProductImageUpload(null);

        $stmt = $db->prepare(
            "INSERT INTO products (Name, Description, Image, Price, Category, Stock, Status)
             VALUES (:name, :description, :image, :price, :category, :stock, 1)"
        );
        $stmt->execute([
            'name'        => $name,
            'description' => $description,
            'image'       => $image,
            'price'       => $price,
            'category'    => $category,
            'stock'       => $stock,
        ]);

        $this->setFlash('success', 'Đã thêm sản phẩm "' . $name . '" vào danh mục ' . $category . '!');
        $this->redirect('admin/index#products-panel');
    }

    public function editProduct(string $id = '0'): void
    {
        $this->requireAdmin();
        $productId = (int)$id;
        $db = Database::getConnection();
        if (!$db || $productId <= 0) {
            $this->setFlash('warning', 'Không tìm thấy sản phẩm.');
            $this->redirect('admin/index#products-panel');
        }

        $stmt = $db->prepare(
            "SELECT Product_ID AS id, Name AS name, Description AS description, Image AS image,
                    Price AS price, Category AS category, Stock AS stock, Status AS status
             FROM products WHERE Product_ID = ? LIMIT 1"
        );
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) {
            $this->setFlash('warning', 'Sản phẩm không tồn tại.');
            $this->redirect('admin/index#products-panel');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $this->setFlash('warning', 'Phiên làm việc không hợp lệ (CSRF).');
                $this->redirect('admin/editProduct/' . $productId);
            }

            $name = trim($_POST['name'] ?? '');
            $productType = trim($_POST['product_type'] ?? 'combo');
            $singleGroup = trim($_POST['single_group'] ?? 'BẮP RANG');
            $category = $this->resolveProductCategory($productType, $singleGroup);
            $price = (float)($_POST['price'] ?? 0);
            $stock = (int)($_POST['stock'] ?? 100);
            $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;
            $description = trim($_POST['description'] ?? '');

            if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
                $this->setFlash('warning', 'Tên sản phẩm phải từ 2 đến 150 ký tự.');
                $this->redirect('admin/editProduct/' . $productId);
            }
            if ($price < 1000 || $price > 50000000) {
                $this->setFlash('warning', 'Giá bán sản phẩm phải từ 1.000đ đến 50.000.000đ.');
                $this->redirect('admin/editProduct/' . $productId);
            }
            if ($stock < 0 || $stock > 100000) {
                $this->setFlash('warning', 'Số lượng tồn kho phải từ 0 đến 100.000.');
                $this->redirect('admin/editProduct/' . $productId);
            }

            $image = $this->handleProductImageUpload($product['image'] ?? null);

            $upd = $db->prepare(
                "UPDATE products
                 SET Name = :name, Description = :description, Image = :image,
                     Price = :price, Category = :category, Stock = :stock, Status = :status
                 WHERE Product_ID = :id"
            );
            $upd->execute([
                'name'        => $name,
                'description' => $description,
                'image'       => $image,
                'price'       => $price,
                'category'    => $category,
                'stock'       => $stock,
                'status'      => $status,
                'id'          => $productId,
            ]);

            $this->setFlash('success', 'Đã cập nhật sản phẩm "' . $name . '"!');
            $this->redirect('admin/index#products-panel');
        }

        $this->view('admin/edit_product', [
            'pageTitle' => 'Chỉnh sửa đồ ăn / đồ uống - CineX Admin',
            'product'   => $product,
            'csrfToken' => $this->csrfToken(),
            'flash'     => $this->getFlash(),
        ]);
    }

    public function toggleProductStatus(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $productId = (int)$id;
        $db = Database::getConnection();
        if ($db && $productId > 0) {
            $db->prepare("UPDATE products SET Status = IF(Status = 1, 0, 1) WHERE Product_ID = ?")->execute([$productId]);
            $this->setFlash('success', 'Đã đổi trạng thái sản phẩm #' . $productId . '.');
        }
        $this->redirect('admin/index#products-panel');
    }

    public function deleteProduct(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $productId = (int)$id;
        $db = Database::getConnection();
        if ($db && $productId > 0) {
            try {
                $db->prepare("DELETE FROM products WHERE Product_ID = ?")->execute([$productId]);
                $this->setFlash('success', 'Đã xóa sản phẩm #' . $productId . '.');
            } catch (PDOException $e) {
                $this->setFlash('warning', 'Không thể xóa sản phẩm đã có trong đơn hàng; hãy chọn Ẩn sản phẩm.');
            }
        }
        $this->redirect('admin/index#products-panel');
    }

    // ==================== QUẢN LÝ VÉ THÀNH VIÊN (MEMBERSHIP) ====================
    private function handleMembershipImageUpload(?string $currentImage): ?string
    {
        if (empty($_FILES['card_image']) || $_FILES['card_image']['error'] === UPLOAD_ERR_NO_FILE) {
            return $currentImage;
        }
        if ($_FILES['card_image']['error'] === UPLOAD_ERR_OK && $_FILES['card_image']['size'] <= 5 * 1024 * 1024) {
            $ext = strtolower(pathinfo($_FILES['card_image']['name'], PATHINFO_EXTENSION));
            $mime = mime_content_type($_FILES['card_image']['tmp_name']);
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                $dir = ROOT_PATH . '/public/images/membership';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $fileName = 'member_' . uniqid('', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['card_image']['tmp_name'], $dir . '/' . $fileName)) {
                    return '/public/images/membership/' . $fileName;
                }
            }
        }
        return $currentImage;
    }

    public function addMembership(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->setFlash('warning', 'Yêu cầu không hợp lệ.');
            $this->redirect('admin/index#membership-panel');
        }
        $db = Database::getConnection();
        if (!$db) {
            $this->setFlash('warning', 'Chưa kết nối được cơ sở dữ liệu.');
            $this->redirect('admin/index#membership-panel');
        }

        $tierCode = strtoupper(trim($_POST['tier_code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $ticketPrice = (float)($_POST['ticket_price'] ?? 45000);
        $foodDiscount = (int)($_POST['food_discount'] ?? 10);
        $ticketDiscount = (int)($_POST['ticket_discount'] ?? 5);
        $minPoints = max(0, (int)($_POST['min_points'] ?? 0));
        $minSpending = max(0, min(99999999999, (int)($_POST['min_spending'] ?? 0)));
        $conditionText = trim($_POST['condition_text'] ?? '');
        $benefits = trim($_POST['benefits'] ?? '');
        $sortOrder = max(1, (int)($_POST['sort_order'] ?? 1));

        if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $tierCode)) {
            $this->setFlash('warning', 'Mã hạng thẻ chỉ gồm chữ in hoa, số (2-30 ký tự, VD: CFRIEND, CVIP).');
            $this->redirect('admin/index#membership-panel');
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $this->setFlash('warning', 'Tên hạng vé thành viên phải từ 2 đến 120 ký tự.');
            $this->redirect('admin/index#membership-panel');
        }
        if ($ticketPrice < 1000 || $ticketPrice > 5000000) {
            $this->setFlash('warning', 'Giá vé thành viên phải từ 1.000đ đến 5.000.000đ.');
            $this->redirect('admin/index#membership-panel');
        }
        if ($foodDiscount < 0 || $foodDiscount > 100 || $ticketDiscount < 0 || $ticketDiscount > 100) {
            $this->setFlash('warning', 'Mức giảm giá phải từ 0% đến 100%.');
            $this->redirect('admin/index#membership-panel');
        }

        $image = $this->handleMembershipImageUpload(null);
        try {
            $stmt = $db->prepare(
                "INSERT INTO membership_cards (Tier_code, Name, Subtitle, Ticket_price, Food_discount, Ticket_discount, Min_points, Min_spending, Condition_text, Benefits, Card_image, Status, Sort_order)
                 VALUES (:code, :name, :subtitle, :price, :fdisc, :tdisc, :points, :spending, :cond, :ben, :img, 1, :ord)"
            );
            $stmt->execute([
                'code'     => $tierCode,
                'name'     => $name,
                'subtitle' => $subtitle !== '' ? $subtitle : null,
                'price'    => $ticketPrice,
                'fdisc'    => $foodDiscount,
                'tdisc'    => $ticketDiscount,
                'points'   => $minPoints,
                    'spending' => $minSpending,
                'cond'     => $conditionText !== '' ? $conditionText : null,
                'ben'      => $benefits !== '' ? $benefits : null,
                'img'      => $image,
                'ord'      => $sortOrder,
            ]);
            $this->setFlash('success', 'Đã thêm gói vé thành viên "' . $name . '"!');
        } catch (PDOException $e) {
            $this->setFlash('warning', 'Mã hạng thẻ "' . $tierCode . '" đã tồn tại.');
        }
        $this->redirect('admin/index#membership-panel');
    }

    public function editMembership(string $id = '0'): void
    {
        $this->requireAdmin();
        $cardId = (int)$id;
        $db = Database::getConnection();
        if (!$db || $cardId <= 0) {
            $this->setFlash('warning', 'Không tìm thấy gói vé thành viên.');
            $this->redirect('admin/index#membership-panel');
        }

        $stmt = $db->prepare(
            "SELECT Card_ID AS id, Tier_code AS tier_code, Name AS name, Subtitle AS subtitle,
                    Ticket_price AS ticket_price, Food_discount AS food_discount,
                    Ticket_discount AS ticket_discount, Min_points AS min_points, Min_spending AS min_spending,
                    Condition_text AS condition_text, Benefits AS benefits,
                    Card_image AS card_image, Status AS status, Sort_order AS sort_order
             FROM membership_cards WHERE Card_ID = ? LIMIT 1"
        );
        $stmt->execute([$cardId]);
        $card = $stmt->fetch();
        if (!$card) {
            $this->setFlash('warning', 'Gói vé thành viên không tồn tại.');
            $this->redirect('admin/index#membership-panel');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $this->setFlash('warning', 'Phiên làm việc không hợp lệ (CSRF).');
                $this->redirect('admin/editMembership/' . $cardId);
            }

            $tierCode = strtoupper(trim($_POST['tier_code'] ?? ''));
            $name = trim($_POST['name'] ?? '');
            $subtitle = trim($_POST['subtitle'] ?? '');
            $ticketPrice = (float)($_POST['ticket_price'] ?? 45000);
            $foodDiscount = (int)($_POST['food_discount'] ?? 10);
            $ticketDiscount = (int)($_POST['ticket_discount'] ?? 5);
            $minPoints = max(0, (int)($_POST['min_points'] ?? 0));
        $minSpending = max(0, min(99999999999, (int)($_POST['min_spending'] ?? 0)));
            $conditionText = trim($_POST['condition_text'] ?? '');
            $benefits = trim($_POST['benefits'] ?? '');
            $status = (int)($_POST['status'] ?? 1) === 1 ? 1 : 0;
            $sortOrder = max(1, (int)($_POST['sort_order'] ?? 1));

            if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $tierCode) || mb_strlen($name) < 2 || $ticketPrice < 1000) {
                $this->setFlash('warning', 'Thông tin gói vé thành viên không hợp lệ.');
                $this->redirect('admin/editMembership/' . $cardId);
            }

            $image = $this->handleMembershipImageUpload($card['card_image'] ?? null);
            try {
                $upd = $db->prepare(
                    "UPDATE membership_cards
                     SET Tier_code = :code, Name = :name, Subtitle = :subtitle, Ticket_price = :price,
                         Food_discount = :fdisc, Ticket_discount = :tdisc, Min_points = :points, Min_spending = :spending,
                         Condition_text = :cond, Benefits = :ben, Card_image = :img, Status = :status, Sort_order = :ord
                     WHERE Card_ID = :id"
                );
                $upd->execute([
                    'code'     => $tierCode,
                    'name'     => $name,
                    'subtitle' => $subtitle !== '' ? $subtitle : null,
                    'price'    => $ticketPrice,
                    'fdisc'    => max(0, min(100, $foodDiscount)),
                    'tdisc'    => max(0, min(100, $ticketDiscount)),
                    'points'   => $minPoints,
                    'spending' => $minSpending,
                    'cond'     => $conditionText !== '' ? $conditionText : null,
                    'ben'      => $benefits !== '' ? $benefits : null,
                    'img'      => $image,
                    'status'   => $status,
                    'ord'      => $sortOrder,
                    'id'       => $cardId,
                ]);
                $this->setFlash('success', 'Đã cập nhật gói vé thành viên "' . $name . '"!');
                $this->redirect('admin/index#membership-panel');
            } catch (PDOException $e) {
                $this->setFlash('warning', 'Mã hạng thẻ "' . $tierCode . '" đã tồn tại.');
                $this->redirect('admin/editMembership/' . $cardId);
            }
        }

        $this->view('admin/edit_membership', [
            'pageTitle' => 'Chỉnh sửa vé thành viên - CineX Admin',
            'card'      => $card,
            'csrfToken' => $this->csrfToken(),
            'flash'     => $this->getFlash(),
        ]);
    }

    public function toggleMembershipStatus(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $cardId = (int)$id;
        $db = Database::getConnection();
        if ($db && $cardId > 0) {
            $db->prepare("UPDATE membership_cards SET Status = IF(Status = 1, 0, 1) WHERE Card_ID = ?")->execute([$cardId]);
            $this->setFlash('success', 'Đã đổi trạng thái gói vé thành viên #' . $cardId . '.');
        }
        $this->redirect('admin/index#membership-panel');
    }

    public function deleteMembership(string $id = '0'): void
    {
        $this->requireAdmin();
        $this->requireMutation();
        $cardId = (int)$id;
        $db = Database::getConnection();
        if ($db && $cardId > 0) {
            $db->prepare("DELETE FROM membership_cards WHERE Card_ID = ?")->execute([$cardId]);
            $this->setFlash('success', 'Đã xóa gói vé thành viên #' . $cardId . '.');
        }
        $this->redirect('admin/index#membership-panel');
    }
}
