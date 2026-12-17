<?php
require_once ROOT_PATH . '/app/services/Pricing.php';
require_once ROOT_PATH . '/app/services/SeatType.php';
/**
 * BookingController - Quy trình đặt vé theo Schema mới (bookings, booking_details, booking_items, seats, seat_holds, tickets, payments, vouchers, products)
 */
class BookingController extends Controller
{
    private function getBookedSeatsForShowtime(PDO $db, int $showtimeId, string $ownToken = ''): array
    {
        $stmt = $db->prepare("SELECT DISTINCT s.Seat_number FROM booking_details bd
            JOIN bookings b ON b.Booking_ID=bd.Booking_ID JOIN seats s ON s.Seat_ID=bd.Seat_ID
            WHERE bd.Showtime_ID=? AND bd.Active=1 AND b.Status != 'cancelled'
            UNION SELECT s.Seat_number FROM seat_holds h JOIN seats s ON s.Seat_ID=h.Seat_ID
            WHERE h.Showtime_ID=? AND h.Expires_at>NOW() AND (h.Hold_token IS NULL OR h.Hold_token<>?)");
        $stmt->execute([$showtimeId,$showtimeId,$ownToken]);
        return array_map(fn($code)=>strtoupper(trim((string)$code)), $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // The room's database records are the only source of truth for the seat map.
    private function roomSeats(PDO $db, int $roomId): array
    {
        $q=$db->prepare('SELECT Seat_ID, Seat_number, Seat_type FROM seats WHERE Room_ID=? ORDER BY Seat_ID');
        $q->execute([$roomId]);
        $map=[];
        foreach ($q->fetchAll() as $seat) {
            $code=strtoupper(trim((string)$seat['Seat_number']));
            if ($code==='' || str_contains($code,',')) continue;
            $kind=SeatType::isCouple($seat['Seat_type']) ? 'couple' : 'single';
            $row='Khác'; $position=null;
            if (preg_match('/^([A-Z]+)[ -]?(\d+)/',$code,$m)) {
                $row=$m[1]; $position=(int)$m[2];
            }
            $map[$code]=['id'=>(int)$seat['Seat_ID'],'code'=>$code,'kind'=>$kind,'row'=>$row,'position'=>$position];
        }
        return $map;
    }

    // Verify existence, ticket categories and the existing adjacent-single-seat rule.
    private function validateRoomSeats(array $roomSeats, array $seatList, int $singleQty, int $coupleQty): array
    {
        $selected=[]; $coupleCount=0; $singleByRow=[];
        foreach ($seatList as $code) {
            if (!isset($roomSeats[$code])) {
                throw new RuntimeException('Ghế '.$code.' không có trong phòng chiếu này. Vui lòng chọn lại.');
            }
            $seat=$roomSeats[$code];
            $selected[$code]=$seat;
            if ($seat['kind']==='couple') $coupleCount++;
            elseif ($seat['position']!==null) $singleByRow[$seat['row']][]=$seat['position'];
        }
        if ($coupleCount!==$coupleQty || count($selected)-$coupleCount!==$singleQty) {
            throw new RuntimeException('Loại ghế đã chọn không khớp số lượng vé đơn/đôi.');
        }
        foreach ($singleByRow as $row=>$nums) {
            sort($nums,SORT_NUMERIC);
            for ($i=1;$i<count($nums);$i++) {
                if ($nums[$i]!==$nums[$i-1]+1) {
                    throw new RuntimeException('Chỉ được chọn các ghế đơn liền nhau trên cùng hàng (hàng '.$row.').');
                }
            }
        }
        return $selected;
    }

    private function lockShowtime(PDO $db, int $id): array
    {
        $q=$db->prepare("SELECT s.*, m.Status AS movie_status, m.End_date, m.Release_date
            FROM showtimes s JOIN movies m ON m.Movie_ID=s.Movie_ID JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID
            WHERE s.Showtime_ID=? AND r.Status=1 AND c.Status=1 FOR UPDATE");
        $q->execute([$id]);
        $row=$q->fetch();
        if (!$row || $row['Status']!=='scheduled' || strtotime($row['Start_time'])<=time()
            || $row['movie_status']!=='now_showing'
            || (!empty($row['End_date']) && $row['End_date'] < substr($row['Start_time'],0,10))
            || (!empty($row['Release_date']) && $row['Release_date'] > substr($row['Start_time'],0,10))) {
            throw new RuntimeException('Suất chiếu đã thay đổi hoặc không còn mở bán.');
        }
        return $row;
    }

    private function releaseHold(PDO $db, string $token): void
    {
        if ($token !== '') $db->prepare('DELETE FROM seat_holds WHERE Hold_token=?')->execute([$token]);
    }

    private function quote(PDO $db, array $pending, string $code, bool $lock=false): array
    {
        return Pricing::quote($db,$pending,$code,(int)($_SESSION['user']['id']??0),$lock);
    }

    public function showtimeData(string $id = '0'): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            $showtimeId=(int)$id;
            $db=Database::getConnection();
            if (!$db || $showtimeId<=0) throw new RuntimeException('Không tìm thấy suất chiếu.');
            $q=$db->prepare("SELECT s.Room_ID,s.Ticket_price FROM showtimes s JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID JOIN movies m ON m.Movie_ID=s.Movie_ID WHERE s.Showtime_ID=? AND s.Status='scheduled' AND s.Start_time>NOW() AND r.Status=1 AND c.Status=1 AND m.Status='now_showing' AND (m.Release_date IS NULL OR m.Release_date<=DATE(s.Start_time)) AND (m.End_date IS NULL OR m.End_date>=DATE(s.Start_time))");
            $q->execute([$showtimeId]);
            $show=$q->fetch();
            $roomId=(int)($show['Room_ID']??0);
            if (!$roomId) throw new RuntimeException('Suất chiếu không còn mở bán.');
            $seats=$this->roomSeats($db,$roomId);
            if (!$seats) throw new RuntimeException('Phòng chiếu chưa được cấu hình ghế.');
            $booked=$this->getBookedSeatsForShowtime($db,$showtimeId,(string)($_SESSION['pending_booking']['hold_token']??''));
            $bookedSet=array_fill_keys($booked,true);
            $result=[];
            foreach ($seats as $seat) {
                $result[]=['code'=>$seat['code'],'kind'=>$seat['kind'],'row'=>$seat['row'],
                    'position'=>$seat['position'],'booked'=>isset($bookedSet[$seat['code']])];
            }
            echo json_encode(['roomId'=>$roomId,'seats'=>$result,'bookedSeats'=>$booked,'prices'=>array_map(fn($t)=>$t['price'],Pricing::catalog($db,(float)$show['Ticket_price'],$this->isLoggedIn()?(int)$_SESSION['user']['id']:0))],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            error_log('CineX seat map: '.$e->getMessage());
            http_response_code($e instanceof PDOException?500:422);
            echo json_encode(['seats'=>[],'bookedSeats'=>[],'error'=>$e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'Không tải được sơ đồ ghế. Vui lòng chọn lại suất chiếu.'],JSON_UNESCAPED_UNICODE);
        }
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
                        s.Start_time AS full_start_time, s.Status AS showtime_status, s.Ticket_price AS adult_price,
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
            if (($showtime['movie_status'] ?? '') !== 'now_showing' || (!empty($showtime['movie_end_date']) && $showtime['movie_end_date'] < date('Y-m-d'))) {
                $this->setFlash('warning', 'Phim hiện chưa mở bán vé hoặc đã hết hạn chiếu.');
                $this->redirect('home/index');
            }

            $isHanoi = ((int)$showtime['cinema_id'] === 6) || str_contains(mb_strtolower($showtime['cinema_name'] ?? ''), 'hà nội');
            $ticketsInput = $_POST['tickets'] ?? [];
            $catalog = Pricing::catalog($db,(float)$showtime['adult_price'],(int)$_SESSION['user']['id']);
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

            // Never accept a seat merely because its code resembles the old fixed layout.
            try {
                $this->validateRoomSeats($this->roomSeats($db,(int)$showtime['room_id']),$seatList,$singleTicketQty,$coupleTicketQty);
            } catch (Throwable $e) {
                error_log('CineX validate seats: '.$e->getMessage());
                $this->setFlash('warning',$e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'Không đọc được dữ liệu phòng chiếu.');
                $this->redirect('movie/detail/'.(int)$showtime['movie_id']);
            }

            $alreadyBooked = $this->getBookedSeatsForShowtime($db, $showtimeId, (string)($_SESSION['pending_booking']['hold_token'] ?? ''));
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

            $token=bin2hex(random_bytes(24));
            $until=min(time()+300,strtotime($showtime['full_start_time']));
            $userId=(int)$_SESSION['user']['id'];
            $db->beginTransaction();
            try {
                $locked=$this->lockShowtime($db,$showtimeId);
                if ((int)$locked['Room_ID']!==(int)$showtime['room_id'] || (int)$locked['Movie_ID']!==(int)$showtime['movie_id'] || $locked['Start_time']!==$showtime['full_start_time'] || (float)$locked['Ticket_price']!==(float)$showtime['adult_price']) throw new RuntimeException('Phòng chiếu đã thay đổi.');
                $db->prepare('DELETE FROM seat_holds WHERE Showtime_ID=? AND Expires_at<=NOW()')->execute([$showtimeId]);
                $this->releaseHold($db,(string)($_SESSION['pending_booking']['hold_token']??''));
                if(array_intersect($seatList,$this->getBookedSeatsForShowtime($db,$showtimeId))) throw new RuntimeException('Một số ghế vừa được giữ hoặc đặt.');
                $ins=$db->prepare("INSERT INTO seat_holds (Showtime_ID,Seat_ID,Booking_ID,Hold_token,User_ID,Expires_at) VALUES (?,?,NULL,?,?,?)");
                $selectedRoomSeats=$this->validateRoomSeats($this->roomSeats($db,(int)$showtime['room_id']),$seatList,$singleTicketQty,$coupleTicketQty);
                foreach($seatList as $code) $ins->execute([$showtimeId,$selectedRoomSeats[$code]['id'],$token,$userId,date('Y-m-d H:i:s',$until)]);
                $db->commit();
            } catch(Throwable $e) {
                if($db->inTransaction()) $db->rollBack();
                error_log('CineX hold: '.$e->getMessage());
                $this->setFlash('warning',$e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'Không thể giữ ghế do lỗi dữ liệu. Vui lòng chọn lại.');
                $this->redirect('movie/detail/' . (int)$showtime['movie_id']);
            }
            $_SESSION['pending_booking'] = [
                'showtime'        => $showtime,
                'seats'           => $seatList,
                'ticket_items'    => $ticketItems,
                'ticket_subtotal' => $ticketSubtotal,
                'food_items'      => $foodItems,
                'food_subtotal'   => $foodSubtotal,
                'total_amount'    => $ticketSubtotal + $foodSubtotal,
                'expires_at'      => $until,
                'hold_token'      => $token,
                'booking_code'    => 'CX'.date('ymd').strtoupper(bin2hex(random_bytes(6))),
            ];
        }

        if (empty($_SESSION['pending_booking'])) {
            $this->setFlash('warning', 'Vui lòng chọn phim và suất chiếu trước khi thanh toán.');
            $this->redirect('home/index');
        }

        $pending = $_SESSION['pending_booking'];
        $remainingSeconds = max(0, (int)$pending['expires_at'] - time());
        if ($remainingSeconds<=0 || empty($pending['hold_token'])) {
            $this->releaseHold($db,(string)($pending['hold_token']??''));
            unset($_SESSION['pending_booking']);
            $this->setFlash('warning','Hết thời gian giữ vé, vui lòng chọn lại.');
            $this->redirect('movie/detail/'.(int)$pending['showtime']['movie_id']);
        }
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

        $initialQuote=$this->quote($db,$pending,'');
        $this->view('booking/checkout', [
            'initialQuote' => $initialQuote,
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
        header('Cache-Control: no-store');
        $pending=$_SESSION['pending_booking']??null;
        if (!$this->isLoggedIn() || !$pending || time()>=(int)$pending['expires_at']) {
            http_response_code(409); echo json_encode(['valid'=>false,'message'=>'Phiên giữ vé đã hết hạn.']); exit;
        }
        try {
            $db=Database::getConnection();
            if (!$db) throw new RuntimeException('Chưa kết nối CSDL.');
            $code=strtoupper(trim((string)($_GET['code']??'')));
            $q=$this->quote($db,$pending,$code);
            echo json_encode(['valid'=>true,'code'=>$code,'total'=>$q['total'],'discount'=>$q['discount'],'message'=>'Đã cập nhật số tiền thanh toán.']);
        } catch(Throwable $e) {
            echo json_encode(['valid'=>false,'message'=>'Mã không hợp lệ hoặc không đủ điều kiện.']);
        }
        exit;
    }

    public function confirm(): void
    {
        $this->requireLogin('Vui lòng đăng nhập để thanh toán.');
        if ($_SERVER['REQUEST_METHOD']!=='POST' || !$this->verifyCsrf($_POST['csrf_token']??null)) {
            $this->setFlash('warning','Yêu cầu không hợp lệ.'); $this->redirect('home/index');
        }
        $pending=$_SESSION['pending_booking']??null;
        if (!$pending || time()>=(int)$pending['expires_at'] || empty($pending['hold_token'])) {
            $this->setFlash('warning','Phiên giữ vé đã hết hạn.'); $this->redirect('home/index');
        }
        $name=trim((string)($_POST['customer_name']??''));
        $phone=trim((string)($_POST['customer_phone']??''));
        $email=trim((string)($_POST['customer_email']??''));
        if (mb_strlen($name)<2 || mb_strlen($name)>100 || !preg_match('/^0[0-9]{8,10}$/',$phone) ||
            !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150 || ($_POST['payment_method']??'')!=='MoMo' ||
            empty($_POST['age_confirm']) || empty($_POST['terms_confirm']) || ($_POST['payment_confirmed']??'')!=='1') {
            $this->setFlash('warning','Vui lòng kiểm tra thông tin và xác nhận thanh toán MoMo giả lập.'); $this->redirect('booking/checkout');
        }
        $db=Database::getConnection();
        if (!$db) { $this->setFlash('warning','Chưa kết nối CSDL.'); $this->redirect('booking/checkout'); }
        $userId=(int)$_SESSION['user']['id'];
        $st=$pending['showtime']; $showtimeId=(int)$st['id']; $roomId=(int)$st['room_id'];
        $seats=$pending['seats']; $token=$pending['hold_token']; $code=$pending['booking_code'];
        $db->beginTransaction();
        try {
            $locked=$this->lockShowtime($db,$showtimeId);
            if((int)$locked['Room_ID']!==$roomId || (int)$locked['Movie_ID']!==(int)$st['movie_id'] || $locked['Start_time']!==$st['full_start_time'] || (float)$locked['Ticket_price']!==(float)$st['adult_price']) throw new RuntimeException('Phòng chiếu hoặc giá vé thay đổi. Vui lòng đặt lại.');
            // Recheck account and tier under a lock; changing price/role invalidates an old quote.
            $u=$db->prepare("SELECT Status,Session_version FROM users WHERE User_ID=? FOR UPDATE");
            $u->execute([$userId]); $account=$u->fetch();
            if(!$account || $account['Status']!=='active' || (int)$account['Session_version']!==(int)($_SESSION['user']['session_version']??-1)) throw new RuntimeException('Tài khoản đã thay đổi. Vui lòng đăng nhập lại.');
            $catalog=Pricing::catalog($db,(float)$locked['Ticket_price'],$userId);
            foreach($pending['ticket_items'] as $ti) if(!isset($catalog[$ti['key']]) || (float)$catalog[$ti['key']]['price']!==(float)$ti['price']) throw new RuntimeException('Giá vé hoặc ưu đãi thành viên đã thay đổi. Vui lòng chọn vé lại.');
            $hold=$db->prepare("SELECT Seat_ID FROM seat_holds WHERE Showtime_ID=? AND Hold_token=? AND User_ID=? AND Expires_at>NOW() FOR UPDATE");
            $hold->execute([$showtimeId,$token,$userId]);
            $held=array_map('intval',$hold->fetchAll(PDO::FETCH_COLUMN));
            $singleQty=0; $coupleQty=0;
            foreach($pending['ticket_items'] as $ti) {
                if($ti['key']==='couple') $coupleQty+=(int)$ti['qty']; else $singleQty+=(int)$ti['qty'];
            }
            $selectedRoomSeats=$this->validateRoomSeats($this->roomSeats($db,$roomId),$seats,$singleQty,$coupleQty);
            $seatIds=array_map(fn($c)=>$selectedRoomSeats[$c]['id'],$seats);
            sort($held); $check=$seatIds; sort($check);
            if ($held!==$check || array_intersect($seats,$this->getBookedSeatsForShowtime($db,$showtimeId,$token))) throw new RuntimeException('Ghế không còn được giữ.');
            // Lock inventory before payment, stock never becomes negative.
            foreach($pending['food_items'] as $fi) {
                $update=$db->prepare('UPDATE products SET Stock=Stock-? WHERE Product_ID=? AND Status=1 AND Stock>=? AND Price=?');
                $update->execute([(int)$fi['qty'],(int)$fi['id'],(int)$fi['qty'],(float)$fi['price']]);
                if($update->rowCount()!==1) throw new RuntimeException('Sản phẩm hết hàng hoặc giá đã thay đổi. Vui lòng đặt lại.');
            }
            $quote=$this->quote($db,$pending,strtoupper(trim((string)($_POST['promo_code']??''))),true);
            if (!isset($_POST['quoted_amount']) || !ctype_digit((string)$_POST['quoted_amount']) || (int)$_POST['quoted_amount']!==$quote['total'])
                throw new RuntimeException('Số tiền đã thay đổi. Vui lòng kiểm tra lại mã giảm giá rồi xác nhận.');
            $b=$db->prepare("INSERT INTO bookings (User_ID,Showtime_ID,Booking_code,Total_amount,Status,Hold_until,Voucher_ID,Discount_amount,Subtotal,Customer_name,Customer_phone,Customer_email,Stock_deducted)
                VALUES (?,?,?,?,'confirmed',NULL,?,?,?,?,?,?,1)");
            $b->execute([$userId,$showtimeId,$code,$quote['total'],$quote['voucher_id'],$quote['discount'],$quote['subtotal'],$name,$phone,$email]);
            $bookingId=(int)$db->lastInsertId();
            // Assign exact price per seat; couple tickets are matched first by seat type.
            $single=[]; $couple=[];
            foreach($pending['ticket_items'] as $ti) for($i=0;$i<(int)$ti['qty'];$i++) {
                if($ti['key']==='couple') $couple[]=(float)$ti['price']; else $single[]=(float)$ti['price'];
            }
            $bd=$db->prepare('INSERT INTO booking_details (Booking_ID,Showtime_ID,Seat_ID,Price) VALUES (?,?,?,?)');
            $tk=$db->prepare("INSERT INTO tickets (Booking_Detail_ID,Ticket_code,QR_code,Status) VALUES (?,?,?,'valid')");
            foreach($seats as $i=>$sc) {
                $price=$selectedRoomSeats[$sc]['kind']==='couple' ? array_shift($couple) : array_shift($single);
                if ($price===null) throw new RuntimeException('Loại vé không khớp ghế.');
                $bd->execute([$bookingId,$showtimeId,$seatIds[$i],$price]);
                $detailId=(int)$db->lastInsertId(); $ticketCode=$code.'-'.$sc;
                $tk->execute([$detailId,$ticketCode,'QR-'.$ticketCode]);
            }
            $bi=$db->prepare('INSERT INTO booking_items (Booking_ID,Product_ID,Quantity,Unit_price,Subtotal) VALUES (?,?,?,?,?)');
            foreach($pending['food_items'] as $fi) $bi->execute([$bookingId,$fi['id'],$fi['qty'],$fi['price'],$fi['total']]);
            $db->prepare("INSERT INTO payments (Booking_ID,Payment_method,Amount,Status,Transaction_code,Paid_at) VALUES (?,'MoMo',?,'paid',?,NOW())")
                ->execute([$bookingId,$quote['total'],'SIM-'.bin2hex(random_bytes(12))]);
            if($quote['voucher_id']) $db->prepare('UPDATE vouchers SET Used_count=Used_count+1 WHERE Voucher_ID=?')->execute([$quote['voucher_id']]);
            $this->releaseHold($db,$token);
            $db->commit();
        } catch(Throwable $e) {
            if($db->inTransaction()) $db->rollBack();
            error_log('CineX confirm: '.$e->getMessage());
            $this->setFlash('warning',$e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'Không thể xác nhận vé, vui lòng thử lại.');
            $this->redirect('booking/checkout');
        }
        unset($_SESSION['pending_booking']);
        $_SESSION['last_booking_success']=['booking_id'=>$bookingId,'booking_code'=>$code,'payment_method'=>'MoMo','customer_name'=>$name,'customer_phone'=>$phone,'customer_email'=>$email,'showtime'=>$st,'seats'=>$seats,'ticket_items'=>$pending['ticket_items'],'food_items'=>$pending['food_items'],'total_amount'=>$quote['subtotal'],'discount_amount'=>$quote['discount'],'final_amount'=>$quote['total']];
        // V6.1: no confirmation email; ticket is available in the customer account.
        try {
            $userModel=$this->model('User'); $fresh=$userModel->findById($userId);
            foreach(['tier_name','discount_percent','total_spending'] as $key) if(isset($fresh[$key])) $_SESSION['user'][$key]=$fresh[$key];
        } catch(Throwable $e) { error_log('CineX post-confirm: '.$e->getMessage()); }
        $this->redirect('booking/success');
    }

    public function ticket(string $id='0'): void
    {
        $this->requireLogin();
        $db=Database::getConnection();
        if(!$db) $this->redirect('auth/profile');
        $q=$db->prepare("SELECT b.Booking_ID AS booking_id,b.Booking_code AS booking_code,b.Total_amount AS final_amount,b.Subtotal AS total_amount,b.Discount_amount AS discount_amount,b.Customer_name AS customer_name,b.Customer_email AS customer_email, (SELECT COUNT(*) FROM tickets tk JOIN booking_details bd ON tk.Booking_Detail_ID=bd.BookingDetail_ID WHERE bd.Booking_ID=b.Booking_ID AND tk.Status='used') AS used_count, m.Title AS movie_title,m.Age_rating AS age_rating,r.Name AS room_name,c.Name AS cinema_name,DATE(s.Start_time) AS show_date,TIME(s.Start_time) AS start_time
            FROM bookings b JOIN showtimes s ON s.Showtime_ID=b.Showtime_ID JOIN movies m ON m.Movie_ID=s.Movie_ID JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID
            WHERE b.Booking_ID=? AND b.User_ID=? AND b.Status='confirmed' AND EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid')");
        $q->execute([(int)$id,(int)$_SESSION['user']['id']]); $row=$q->fetch();
        if(!$row){$this->setFlash('warning','Không tìm thấy vé đã thanh toán.');$this->redirect('auth/profile');}
        $q=$db->prepare('SELECT s.Seat_number AS seat, s.Seat_type AS seat_type, t.Ticket_code AS code, t.Status AS status, t.Checked_at AS checked_at FROM booking_details d JOIN seats s ON s.Seat_ID=d.Seat_ID LEFT JOIN tickets t ON t.Booking_Detail_ID=d.BookingDetail_ID WHERE d.Booking_ID=? AND d.Active=1 ORDER BY s.Seat_number');
        $q->execute([(int)$id]); $row['individual_tickets']=$q->fetchAll();
        foreach ($row['individual_tickets'] as &$item) $item['capacity']=SeatType::capacity($item['seat_type']);
        unset($item);
        $row['seats']=array_column($row['individual_tickets'],'seat');
        $q=$db->prepare('SELECT p.Name AS name,i.Quantity AS qty FROM booking_items i JOIN products p ON p.Product_ID=i.Product_ID WHERE i.Booking_ID=?');
        $q->execute([(int)$id]); $row['food_items']=$q->fetchAll();
        $row['showtime']=$row; $row['payment_method']='MoMo';
        $cinema=$this->model('Cinema');
        $this->view('booking/success',['pageTitle'=>'Vé điện tử CineX','ticket'=>$row,'cinemas'=>$cinema->getAll(),'flash'=>$this->getFlash()]);
    }

    public function success(): void
    {
        $this->requireLogin('Vui lòng đăng nhập để xem thông tin vé.');

        if (empty($_SESSION['last_booking_success'])) {
            $this->redirect('home/index');
        }

        $this->ticket((string)$_SESSION['last_booking_success']['booking_id']);
    }
}
