<?php
/**
 * BookingController - Quy trình đặt vé theo Schema mới (bookings, booking_details, booking_items, seats, seat_holds, tickets, payments, vouchers, products)
 */
class BookingController extends Controller
{
    private function getTicketCatalog(bool $isHanoi = false): array
    {
        if ($isHanoi) {
            return [
                'adult'   => ['label' => 'NGƯỜI LỚN', 'seat_label' => 'ĐƠN', 'price' => 49000],
                'student' => ['label' => 'HSSV-U22-GV', 'seat_label' => 'ĐƠN', 'price' => 49000],
                'senior'  => ['label' => 'NGƯỜI CAO TUỔI', 'seat_label' => 'ĐƠN', 'price' => 49000],
                'member'  => ['label' => 'GIÁ VÉ THÀNH VIÊN', 'seat_label' => 'ĐƠN', 'price' => 45000],
                'couple'  => ['label' => 'NGƯỜI LỚN', 'seat_label' => 'ĐÔI', 'price' => 108000],
            ];
        }
        return [
            'adult'   => ['label' => 'NGƯỜI LỚN', 'seat_label' => 'ĐƠN', 'price' => 75000],
            'student' => ['label' => 'HSSV-U22-GV', 'seat_label' => 'ĐƠN', 'price' => 49000],
            'senior'  => ['label' => 'NGƯỜI CAO TUỔI', 'seat_label' => 'ĐƠN', 'price' => 55000],
            'member'  => ['label' => 'GIÁ VÉ THÀNH VIÊN', 'seat_label' => 'ĐƠN', 'price' => 45000],
            'couple'  => ['label' => 'NGƯỜI LỚN', 'seat_label' => 'ĐÔI', 'price' => 160000],
        ];
    }

    private function getBookedSeatsForShowtime(PDO $db, int $showtimeId): array
    {
        $stmt = $db->prepare(
            "SELECT DISTINCT s.Seat_number
             FROM booking_details bd
             INNER JOIN bookings b ON bd.Booking_ID = b.Booking_ID
             INNER JOIN seats s ON bd.Seat_ID = s.Seat_ID
             WHERE bd.Showtime_ID = ? AND b.Status != 'cancelled'"
        );
        $stmt->execute([$showtimeId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_unique(array_map(fn($c) => strtoupper(trim((string)$c)), $rows)));
    }

    private function resolveOrCreateSeatId(PDO $db, int $roomId, string $seatCode, float $price): int
    {
        $stmt = $db->prepare("SELECT Seat_ID FROM seats WHERE Room_ID = ? AND Seat_number = ? LIMIT 1");
        $stmt->execute([$roomId, $seatCode]);
        $seatId = $stmt->fetchColumn();
        if ($seatId) {
            return (int)$seatId;
        }
        $seatType = (str_starts_with(strtoupper($seatCode), 'O') || str_contains($seatCode, '-')) ? 'Couple' : 'Standard';
        $ins = $db->prepare("INSERT INTO seats (Room_ID, Seat_number, Seat_type, Price) VALUES (?, ?, ?, ?)");
        $ins->execute([$roomId, $seatCode, $seatType, $price]);
        return (int)$db->lastInsertId();
    }

    public function showtimeData(string $id = '0'): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $showtimeId = (int)$id;
        $db = Database::getConnection();
        if (!$db || $showtimeId <= 0) {
            echo json_encode(['bookedSeats' => []]);
            exit;
        }
        echo json_encode([
            'bookedSeats' => $this->getBookedSeatsForShowtime($db, $showtimeId),
        ]);
        exit;
    }

    public function checkout(): void
    {
        $redirectPath = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $movieIdBack = (int)($_POST['movie_id'] ?? 0);
            $redirectPath = $movieIdBack > 0 ? ('movie/detail/' . $movieIdBack) : 'home/index';
        }
        $this->requireLogin('Vui lòng đăng nhập để đặt vé.', $redirectPath);

        $db = Database::getConnection();
        if (!$db) {
            $this->setFlash('warning', 'Chưa kết nối được cơ sở dữ liệu.');
            $this->redirect('home/index');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $this->setFlash('warning', 'Phiên làm việc không hợp lệ.');
                $this->redirect('home/index');
            }

            $showtimeId = (int)($_POST['showtime_id'] ?? 0);
            $seatsRaw = trim($_POST['selected_seats'] ?? '');
            $seatList = array_values(array_unique(array_filter(array_map(fn($s) => strtoupper(trim($s)), explode(',', $seatsRaw)))));

            $stStmt = $db->prepare(
                "SELECT s.Showtime_ID AS id, s.Movie_ID AS movie_id, s.Room_ID AS room_id,
                        s.Start_time AS full_start_time, s.Status AS showtime_status,
                        DATE(s.Start_time) AS show_date, TIME(s.Start_time) AS start_time, s.Format AS format,
                        m.Title AS movie_title, m.Poster AS movie_image, m.Age_rating AS age_rating,
                        m.Status AS movie_status, m.End_date AS movie_end_date,
                        r.Name AS room_name, c.Cinema_ID AS cinema_id, c.Name AS cinema_name, c.Address AS cinema_address
                 FROM showtimes s
                 INNER JOIN movies m ON s.Movie_ID = m.Movie_ID
                 INNER JOIN rooms r ON s.Room_ID = r.Room_ID
                 INNER JOIN cinemas c ON r.Cinema_ID = c.Cinema_ID
                 WHERE s.Showtime_ID = ? LIMIT 1"
            );
            $stStmt->execute([$showtimeId]);
            $showtime = $stStmt->fetch();
            if (!$showtime || ($showtime['showtime_status'] ?? '') !== 'scheduled' || strtotime($showtime['full_start_time']) < time()) {
                $this->setFlash('warning', 'Suất chiếu không tồn tại hoặc đã quá giờ chiếu.');
                $this->redirect('home/index');
            }
            if (($showtime['movie_status'] ?? '') === 'coming_soon' || (!empty($showtime['movie_end_date']) && $showtime['movie_end_date'] < date('Y-m-d'))) {
                $this->setFlash('warning', 'Phim hiện chưa mở bán vé hoặc đã hết hạn chiếu.');
                $this->redirect('home/index');
            }

            $isHanoi = ((int)$showtime['cinema_id'] === 6) || str_contains(mb_strtolower($showtime['cinema_name'] ?? ''), 'hà nội');
            $ticketsInput = $_POST['tickets'] ?? [];
            $catalog = $this->getTicketCatalog($isHanoi);
            $ticketItems = [];
            $totalTicketQty = 0;
            $singleTicketQty = 0;
            $coupleTicketQty = 0;
            $ticketSubtotal = 0;

            foreach ($catalog as $key => $info) {
                $qty = max(0, min(10, (int)($ticketsInput[$key] ?? 0)));
                if ($qty > 0) {
                    $ticketItems[] = [
                        'key'   => $key,
                        'label' => $info['label'] . ' (' . $info['seat_label'] . ')',
                        'qty'   => $qty,
                        'price' => $info['price'],
                        'total' => $qty * $info['price'],
                    ];
                    $totalTicketQty += $qty;
                    if ($key === 'couple') {
                        $coupleTicketQty += $qty;
                    } else {
                        $singleTicketQty += $qty;
                    }
                    $ticketSubtotal += $qty * $info['price'];
                }
            }

            $movieIdBack = (int)($_POST['movie_id'] ?? $showtime['movie_id']);
            if ($showtimeId <= 0 || $totalTicketQty <= 0 || count($seatList) !== $totalTicketQty) {
                $this->setFlash('warning', 'Vui lòng chọn suất chiếu, số lượng vé và đủ số ghế tương ứng.');
                $this->redirect($movieIdBack > 0 ? 'movie/detail/' . $movieIdBack : 'home/index');
            }

            // Validate định dạng mã ghế, khớp loại ghế đơn/đôi và quy tắc ghế đơn liền nhau trên cùng hàng
            $selectedSingleByRow = [];
            $selectedCoupleSeats = 0;
            foreach ($seatList as $sc) {
                if (!preg_match('/^([A-O])(\d{2})$/', $sc, $sm)) {
                    $this->setFlash('warning', 'Mã ghế "' . $sc . '" không hợp lệ.');
                    $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
                }
                $rChar = $sm[1];
                $sNum = (int)$sm[2];
                if ($rChar === 'O') {
                    if ($sNum < 1 || $sNum > 7) {
                        $this->setFlash('warning', 'Ghế đôi "' . $sc . '" không hợp lệ.');
                        $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
                    }
                    $selectedCoupleSeats++;
                } else {
                    $selectedSingleByRow[$rChar][] = $sNum;
                }
            }
            $selectedSingleCount = $totalTicketQty - $selectedCoupleSeats;
            if ($selectedSingleCount !== $singleTicketQty || $selectedCoupleSeats !== $coupleTicketQty) {
                $this->setFlash('warning', 'Số lượng ghế ĐƠN và ghế ĐÔI phải khớp với loại vé đã chọn.');
                $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
            }
            foreach ($selectedSingleByRow as $rChar => $nums) {
                if (count($nums) > 1) {
                    sort($nums);
                    for ($i = 1; $i < count($nums); $i++) {
                        if ($nums[$i] !== $nums[$i - 1] + 1) {
                            $this->setFlash('warning', 'Chỉ được chọn các ghế đơn liền nhau trên cùng hàng (hàng ' . $rChar . ').');
                            $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
                        }
                    }
                }
            }

            $alreadyBooked = $this->getBookedSeatsForShowtime($db, $showtimeId);
            $conflict = array_intersect($seatList, $alreadyBooked);
            if (!empty($conflict)) {
                $this->setFlash('warning', 'Ghế ' . implode(', ', $conflict) . ' vừa có người khác đặt. Vui lòng chọn lại.');
                $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
            }

            // Tính tiền bắp nước từ bảng products
            $foodInput = $_POST['foods'] ?? [];
            $foodItems = [];
            $foodSubtotal = 0;
            if (!empty($foodInput) && is_array($foodInput)) {
                $allFoods = $db->query("SELECT Product_ID AS id, Name AS name, Price AS price, Stock AS stock FROM products WHERE Status = 1")->fetchAll();
                $foodMap = [];
                foreach ($allFoods as $f) {
                    $foodMap[(int)$f['id']] = $f;
                }
                foreach ($foodInput as $fid => $qtyRaw) {
                    $fid = (int)$fid;
                    $qty = max(0, min(10, (int)$qtyRaw));
                    if ($qty > 0 && isset($foodMap[$fid])) {
                        $f = $foodMap[$fid];
                        if ($qty > (int)$f['stock']) {
                            $this->setFlash('warning', 'Sản phẩm "' . $f['name'] . '" chỉ còn ' . (int)$f['stock'] . ' phần trong kho.');
                            $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
                        }
                        $lineTotal = $qty * (float)$f['price'];
                        $foodItems[] = [
                            'id'    => $fid,
                            'name'  => $f['name'],
                            'qty'   => $qty,
                            'price' => (float)$f['price'],
                            'total' => $lineTotal,
                        ];
                        $foodSubtotal += $lineTotal;
                    }
                }
            }

            $_SESSION['pending_booking'] = [
                'showtime'        => $showtime,
                'seats'           => $seatList,
                'ticket_items'    => $ticketItems,
                'ticket_subtotal' => $ticketSubtotal,
                'food_items'      => $foodItems,
                'food_subtotal'   => $foodSubtotal,
                'total_amount'    => $ticketSubtotal + $foodSubtotal,
                'expires_at'      => time() + 300,
            ];
        }

        if (empty($_SESSION['pending_booking'])) {
            $this->setFlash('warning', 'Vui lòng chọn phim và suất chiếu trước khi thanh toán.');
            $this->redirect('home/index');
        }

        $pending = $_SESSION['pending_booking'];
        $remainingSeconds = max(0, (int)$pending['expires_at'] - time());
        $cinemaModel = $this->model('Cinema');
        $availableVouchers = $db->query(
            "SELECT Code AS code, COALESCE(Title, Code) AS title, Discount_type AS discount_type,
                    Discount_value AS discount_value, DATE(End_date) AS end_date
             FROM vouchers
             WHERE Status = 1 AND Start_date <= NOW() AND End_date >= NOW()
               AND (Usage_limit IS NULL OR Used_count < Usage_limit)
             ORDER BY Discount_value DESC
             LIMIT 10"
        )->fetchAll();

        $this->view('booking/checkout', [
            'pageTitle'         => 'Thanh toán vé - CineX Cinema',
            'pending'           => $pending,
            'remainingSeconds'  => $remainingSeconds,
            'availableVouchers' => $availableVouchers,
            'cinemas'           => $cinemaModel->getAll(),
            'csrfToken'         => $this->csrfToken(),
            'flash'             => $this->getFlash(),
        ]);
    }

    public function applyPromo(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['valid' => false, 'message' => 'Vui lòng đăng nhập để áp dụng mã giảm giá.']);
            exit;
        }
        $code = strtoupper(trim($_GET['code'] ?? ''));
        $db = Database::getConnection();
        if (!$db || $code === '') {
            echo json_encode(['valid' => false, 'message' => 'Vui lòng nhập mã khuyến mãi.']);
            exit;
        }

        $stmt = $db->prepare(
            "SELECT Voucher_ID AS id, Code AS code, COALESCE(Title, Code) AS title,
                    Discount_type AS discount_type, Discount_value AS discount_percent
             FROM vouchers
             WHERE UPPER(Code) = ? AND Status = 1
               AND Start_date <= NOW() AND End_date >= NOW()
               AND (Usage_limit IS NULL OR Used_count < Usage_limit)
             LIMIT 1"
        );
        $stmt->execute([$code]);
        $promo = $stmt->fetch();
        if (!$promo) {
            echo json_encode(['valid' => false, 'message' => 'Mã giảm giá không hợp lệ hoặc đã hết hạn.']);
            exit;
        }

        echo json_encode([
            'valid'            => true,
            'id'               => (int)$promo['id'],
            'code'             => $promo['code'],
            'title'            => $promo['title'],
            'discount_percent' => (int)$promo['discount_percent'],
        ]);
        exit;
    }

    public function confirm(): void
    {
        $this->requireLogin('Vui lòng đăng nhập để thanh toán và đặt vé.');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
            $this->setFlash('warning', 'Yêu cầu thanh toán không hợp lệ.');
            $this->redirect('home/index');
        }

        if (empty($_SESSION['pending_booking'])) {
            $this->setFlash('warning', 'Phiên giữ vé đã hết hạn. Vui lòng chọn lại ghế.');
            $this->redirect('home/index');
        }

        $db = Database::getConnection();
        if (!$db) {
            $this->setFlash('warning', 'Chưa kết nối được cơ sở dữ liệu.');
            $this->redirect('home/index');
        }

        $pending = $_SESSION['pending_booking'];
        if (time() > (int)($pending['expires_at'] ?? 0)) {
            unset($_SESSION['pending_booking']);
            $this->setFlash('warning', 'Hết thời gian giữ vé 05:00. Vui lòng chọn lại ghế.');
            $this->redirect('movie/detail/' . (int)($pending['showtime']['movie_id'] ?? 0));
        }

        $customerName = trim($_POST['customer_name'] ?? ($_SESSION['user']['full_name'] ?? ''));
        $customerPhone = trim($_POST['customer_phone'] ?? ($_SESSION['user']['phone'] ?? ''));
        $customerEmail = trim($_POST['customer_email'] ?? ($_SESSION['user']['email'] ?? ''));
        if (mb_strlen($customerName) < 2 || mb_strlen($customerName) > 100) {
            $this->setFlash('warning', 'Vui lòng nhập họ tên khách hàng hợp lệ (2-100 ký tự).');
            $this->redirect('booking/checkout');
        }
        if ($customerPhone === '' || !preg_match('/^0[0-9]{8,10}$/', $customerPhone)) {
            $this->setFlash('warning', 'Số điện thoại nhận vé phải bắt đầu bằng số 0 và gồm 9-11 chữ số.');
            $this->redirect('booking/checkout');
        }
        if ($customerEmail === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            $this->setFlash('warning', 'Vui lòng nhập địa chỉ email nhận vé hợp lệ.');
            $this->redirect('booking/checkout');
        }

        $showtime = $pending['showtime'];
        $showtimeId = (int)$showtime['id'];
        $roomId = (int)$showtime['room_id'];
        $seats = $pending['seats'];

        $alreadyBooked = $this->getBookedSeatsForShowtime($db, $showtimeId);
        if (!empty(array_intersect($seats, $alreadyBooked))) {
            unset($_SESSION['pending_booking']);
            $this->setFlash('warning', 'Rất tiếc, một số ghế bạn chọn vừa được đặt trước. Vui lòng chọn ghế khác.');
            $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
        }

        $subtotal = (float)$pending['total_amount'];
        $discountAmount = 0.0;
        $voucherId = null;

        $promoCode = strtoupper(trim($_POST['promo_code'] ?? ''));
        if ($promoCode !== '') {
            $pStmt = $db->prepare(
                "SELECT Voucher_ID, Discount_type, Discount_value, Min_order, Max_discount FROM vouchers
                 WHERE UPPER(Code) = ? AND Status = 1 AND Start_date <= NOW() AND End_date >= NOW()
                   AND (Usage_limit IS NULL OR Used_count < Usage_limit)
                 LIMIT 1"
            );
            $pStmt->execute([$promoCode]);
            $promo = $pStmt->fetch();
            if ($promo && $subtotal >= (float)($promo['Min_order'] ?? 0)) {
                $voucherId = (int)$promo['Voucher_ID'];
                $discountAmount = ($promo['Discount_type'] === 'fixed')
                    ? (float)$promo['Discount_value']
                    : round($subtotal * ((float)$promo['Discount_value'] / 100));
                if (!empty($promo['Max_discount'])) {
                    $discountAmount = min($discountAmount, (float)$promo['Max_discount']);
                }
            }
        }

        $userId = (int)($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) {
            $this->requireLogin('Vui lòng đăng nhập để thanh toán và đặt vé.');
        }
        if ($discountAmount <= 0) {
            $tierPct = (int)($_SESSION['user']['discount_percent'] ?? 0);
            if ($tierPct > 0) {
                $discountAmount = round($subtotal * ($tierPct / 100));
            }
        }

        $finalAmount = max(0, $subtotal - $discountAmount);
        $bookingCode = 'CX' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $allowedMethods = ['MoMo', 'Thẻ nội địa', 'Thẻ quốc tế', 'VNPay', 'ZaloPay', 'ATM/Visa', 'Tiền mặt tại quầy'];
        $paymentMethod = trim($_POST['payment_method'] ?? 'MoMo');
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $paymentMethod = 'MoMo';
        }

        $db->beginTransaction();
        try {
            // 1. Insert bookings
            $bStmt = $db->prepare(
                "INSERT INTO bookings (User_ID, Showtime_ID, Booking_code, Total_amount, Status, Hold_until, Voucher_ID, Discount_amount, Subtotal)
                 VALUES (:user_id, :showtime_id, :booking_code, :total_amount, 'confirmed', DATE_ADD(NOW(), INTERVAL 5 MINUTE), :voucher_id, :discount_amount, :subtotal)"
            );
            $bStmt->execute([
                'user_id'         => $userId,
                'showtime_id'     => $showtimeId,
                'booking_code'    => $bookingCode,
                'total_amount'    => $finalAmount,
                'voucher_id'      => $voucherId,
                'discount_amount' => $discountAmount,
                'subtotal'        => $subtotal,
            ]);
            $bookingId = (int)$db->lastInsertId();

            // 2. Insert booking_details & tickets cho từng ghế
            $avgSeatPrice = count($seats) > 0 ? round($pending['ticket_subtotal'] / count($seats), 2) : 75000;
            $bdStmt = $db->prepare(
                "INSERT INTO booking_details (Booking_ID, Showtime_ID, Seat_ID, Price) VALUES (?, ?, ?, ?)"
            );
            $tkStmt = $db->prepare(
                "INSERT INTO tickets (Booking_Detail_ID, Ticket_code, QR_code, Status) VALUES (?, ?, ?, 'valid')"
            );
            foreach ($seats as $seatCode) {
                $seatId = $this->resolveOrCreateSeatId($db, $roomId, $seatCode, $avgSeatPrice);
                $bdStmt->execute([$bookingId, $showtimeId, $seatId, $avgSeatPrice]);
                $bdId = (int)$db->lastInsertId();
                $tCode = $bookingCode . '-' . $seatCode;
                $tkStmt->execute([$bdId, $tCode, 'QR-' . $tCode]);
            }

            // 3. Insert booking_items (bắp nước)
            if (!empty($pending['food_items'])) {
                $biStmt = $db->prepare(
                    "INSERT INTO booking_items (Booking_ID, Product_ID, Quantity, Unit_price, Subtotal) VALUES (?, ?, ?, ?, ?)"
                );
                foreach ($pending['food_items'] as $fi) {
                    $biStmt->execute([$bookingId, (int)$fi['id'], (int)$fi['qty'], (float)$fi['price'], (float)$fi['total']]);
                }
            }

            // 4. Insert payments
            $payStmt = $db->prepare(
                "INSERT INTO payments (Booking_ID, Payment_method, Amount, Status, Transaction_code, Paid_at)
                 VALUES (?, ?, ?, 'paid', ?, NOW())"
            );
            $payStmt->execute([$bookingId, $paymentMethod, $finalAmount, 'TX' . date('ymdHis') . rand(10, 99)]);

            if ($voucherId) {
                $db->prepare("UPDATE vouchers SET Used_count = Used_count + 1 WHERE Voucher_ID = ?")->execute([$voucherId]);
            }

            // 5. Cập nhật lại hạng thành viên trong session nếu đã đăng nhập
            if ($userId) {
                $this->model('User');
                $sumStmt = $db->prepare("SELECT COALESCE(SUM(Total_amount), 0) FROM bookings WHERE User_ID = ? AND Status != 'cancelled'");
                $sumStmt->execute([$userId]);
                $newSpending = (float)$sumStmt->fetchColumn();
                $newTier = User::resolveTier($newSpending);
                $_SESSION['user']['tier_name'] = $newTier['name'];
                $_SESSION['user']['discount_percent'] = $newTier['discount_percent'];
                $_SESSION['user']['total_spending'] = $newSpending;
            }

            $db->commit();

            $_SESSION['last_booking_success'] = [
                'booking_id'      => $bookingId,
                'booking_code'    => $bookingCode,
                'payment_method'  => $paymentMethod,
                'customer_name'   => trim($_POST['customer_name'] ?? ($_SESSION['user']['full_name'] ?? 'Khách hàng')),
                'customer_phone'  => trim($_POST['customer_phone'] ?? ($_SESSION['user']['phone'] ?? '')),
                'customer_email'  => trim($_POST['customer_email'] ?? ($_SESSION['user']['email'] ?? '')),
                'showtime'        => $showtime,
                'seats'           => $seats,
                'ticket_items'    => $pending['ticket_items'],
                'food_items'      => $pending['food_items'],
                'total_amount'    => $subtotal,
                'discount_amount' => $discountAmount,
                'final_amount'    => $finalAmount,
            ];
            unset($_SESSION['pending_booking']);

            $this->redirect('booking/success');
        } catch (Throwable $e) {
            $db->rollBack();
            $this->setFlash('warning', 'Có lỗi khi xử lý đặt vé: ' . $e->getMessage());
            $this->redirect('booking/checkout');
        }
    }

    public function success(): void
    {
        $this->requireLogin('Vui lòng đăng nhập để xem thông tin vé.');

        if (empty($_SESSION['last_booking_success'])) {
            $this->redirect('home/index');
        }

        $cinemaModel = $this->model('Cinema');
        $this->view('booking/success', [
            'pageTitle' => 'Đặt vé thành công - CineX Cinema',
            'ticket'    => $_SESSION['last_booking_success'],
            'cinemas'   => $cinemaModel->getAll(),
            'flash'     => $this->getFlash(),
        ]);
    }
}
