<?php
require_once ROOT_PATH . '/app/services/MovieFormats.php';
require_once ROOT_PATH . '/app/services/SeatType.php';
require_once ROOT_PATH . '/app/services/Pricing.php';

/** Admin = toàn hệ thống; Staff = chỉ đơn/vé của rạp được phân công. */
class OperationsController extends Controller
{
    private function access(bool $adminOnly=false): PDO
    {
        $this->requireLogin();
        $role=$_SESSION['user']['role']??'';
        if(!in_array($role,['admin','staff'],true) || ($adminOnly && $role!=='admin')) {
            http_response_code(403); echo 'Bạn không có quyền thực hiện thao tác này.'; exit;
        }
        $db=Database::getConnection();
        if(!$db) throw new RuntimeException('Không kết nối được CSDL.');
        return $db;
    }

    private function mutation(string $back): void
    {
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->verifyCsrf($_POST['csrf_token']??null)) {
            $this->setFlash('warning','Yêu cầu không hợp lệ (CSRF).'); $this->redirect($back);
        }
    }

    private function scope(string $cinemaAlias='r'): array
    {
        if($_SESSION['user']['role']==='admin') return ['1=1',[]];
        return ["EXISTS(SELECT 1 FROM user_cinemas uc WHERE uc.Cinema_ID={$cinemaAlias}.Cinema_ID AND uc.User_ID=? AND uc.Status=1)",[(int)$_SESSION['user']['id']]];
    }

    private function page(string $name,array $data=[]): void
    {
        $this->view('operations/'.$name,$data+['pageTitle'=>'CineX - Quản lý nghiệp vụ','csrfToken'=>$this->csrfToken(),'flash'=>$this->getFlash(),'isAdmin'=>$_SESSION['user']['role']==='admin']);
    }

    private function fail(Throwable $e,string $back): void
    {
        error_log('CineX operations: '.$e->getMessage());
        $this->setFlash('warning',$e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'Không thực hiện được. Kiểm tra dữ liệu, bản ghi trùng hoặc ràng buộc CSDL.');
        $this->redirect($back);
    }

    public function index(): void { $this->access(); $this->redirect('operations/orders'); }

    public function orders(): void
    {
        $db=$this->access(); [$where,$params]=$this->scope();
        $search=trim((string)($_GET['q']??''));
        $status=(string)($_GET['status']??'');
        if($search!=='') {$where.=' AND (b.Booking_code LIKE ? OR b.Customer_name LIKE ? OR u.Full_name LIKE ? OR b.Customer_email LIKE ? OR u.Email LIKE ?)';array_push($params,'%'.$search.'%','%'.$search.'%','%'.$search.'%','%'.$search.'%','%'.$search.'%');}
        if(in_array($status,['confirmed','pending','cancelled'],true)) {$where.=' AND b.Status=?';$params[]=$status;}
        $q=$db->prepare("SELECT b.Booking_ID,b.Booking_code,b.Status,b.Total_amount,b.Created_at,COALESCE(b.Customer_name,u.Full_name) AS customer,m.Title,c.Name AS cinema,r.Name AS room,s.Start_time,
         (SELECT GROUP_CONCAT(DISTINCT p.Status) FROM payments p WHERE p.Booking_ID=b.Booking_ID) AS payment_status,
         (SELECT COUNT(*) FROM tickets t JOIN booking_details d ON d.BookingDetail_ID=t.Booking_Detail_ID WHERE d.Booking_ID=b.Booking_ID AND t.Status='used') AS used_count
         FROM bookings b LEFT JOIN users u ON u.User_ID=b.User_ID JOIN showtimes s ON s.Showtime_ID=b.Showtime_ID JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID JOIN movies m ON m.Movie_ID=s.Movie_ID WHERE $where ORDER BY b.Booking_ID DESC LIMIT 200");
        $q->execute($params);
        $this->page('orders',['rows'=>$q->fetchAll(),'search'=>$search,'status'=>$status,'adminHeading'=>'QUẢN LÝ ĐƠN ĐẶT VÉ']);
    }

    private function order(PDO $db,int $id,bool $lock=false): array
    {
        [$scope,$params]=$this->scope();
        $q=$db->prepare("SELECT b.*,m.Title,c.Name AS cinema,r.Name AS room,s.Start_time,s.End_time,r.Cinema_ID FROM bookings b JOIN showtimes s ON s.Showtime_ID=b.Showtime_ID JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID JOIN movies m ON m.Movie_ID=s.Movie_ID WHERE b.Booking_ID=? AND $scope".($lock?' FOR UPDATE':''));
        $q->execute(array_merge([$id],$params));
        $row=$q->fetch();
        if(!$row) throw new RuntimeException('Không tìm thấy đơn hoặc bạn không có quyền với rạp này.');
        return $row;
    }

    public function orderDetail(string $id='0'): void
    {
        $db=$this->access();
        try {$row=$this->order($db,(int)$id);} catch(Throwable $e){$this->fail($e,'operations/orders');}
        $q=$db->prepare('SELECT d.Price,d.Active,s.Seat_number,s.Seat_type,t.Ticket_code,t.Status,t.Checked_at,t.Checked_by FROM booking_details d JOIN seats s ON s.Seat_ID=d.Seat_ID LEFT JOIN tickets t ON t.Booking_Detail_ID=d.BookingDetail_ID WHERE d.Booking_ID=? ORDER BY s.Seat_number');
        $q->execute([(int)$id]);$seats=$q->fetchAll();
        $q=$db->prepare('SELECT i.Quantity,i.Unit_price,i.Subtotal,p.Name FROM booking_items i JOIN products p ON p.Product_ID=i.Product_ID WHERE i.Booking_ID=?');$q->execute([(int)$id]);$items=$q->fetchAll();
        $q=$db->prepare('SELECT Payment_method,Amount,Status,Transaction_code,Paid_at FROM payments WHERE Booking_ID=?');$q->execute([(int)$id]);$payments=$q->fetchAll();
        $this->page('order_detail',compact('row','seats','items','payments')+['adminHeading'=>'CHI TIẾT ĐƠN']);
    }

    public function cancelOrder(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/orderDetail/'.(int)$id;$this->mutation($back);
        $reason=trim((string)($_POST['reason']??''));
        if(mb_strlen($reason)<3 || mb_strlen($reason)>255) {$this->setFlash('warning','Nhập lý do hủy từ 3 đến 255 ký tự.');$this->redirect($back);}
        try {
            $db->beginTransaction();
            // Lock schedule before order, consistent with confirm.
            $q=$db->prepare('SELECT s.Showtime_ID FROM showtimes s JOIN bookings b ON b.Showtime_ID=s.Showtime_ID WHERE b.Booking_ID=? FOR UPDATE');$q->execute([(int)$id]);
            $row=$this->order($db,(int)$id,true);
            if($row['Status']!=='confirmed' || strtotime($row['Start_time'])<=time()) throw new RuntimeException('Chỉ hủy đơn đã xác nhận trước giờ chiếu.');
            $q=$db->prepare('SELECT t.Ticket_ID,t.Status FROM tickets t JOIN booking_details d ON d.BookingDetail_ID=t.Booking_Detail_ID WHERE d.Booking_ID=? FOR UPDATE');$q->execute([(int)$id]);$tickets=$q->fetchAll();
            foreach($tickets as $t) if($t['Status']!=='valid') throw new RuntimeException('Vé đã sử dụng hoặc không còn hợp lệ.');
            $q=$db->prepare("SELECT Payment_ID FROM payments WHERE Booking_ID=? AND Status='paid' FOR UPDATE");$q->execute([(int)$id]);if(!$q->fetch()) throw new RuntimeException('Không tìm thấy thanh toán hợp lệ.');
            if((int)$row['Stock_deducted']===1) {
                $q=$db->prepare('SELECT Product_ID,SUM(Quantity) AS qty FROM booking_items WHERE Booking_ID=? GROUP BY Product_ID ORDER BY Product_ID');$q->execute([(int)$id]);
                foreach($q->fetchAll() as $i) $db->prepare('UPDATE products SET Stock=Stock+? WHERE Product_ID=?')->execute([(int)$i['qty'],(int)$i['Product_ID']]);
            }
            if(!empty($row['Voucher_ID'])) $db->prepare('UPDATE vouchers SET Used_count=GREATEST(0,Used_count-1) WHERE Voucher_ID=?')->execute([(int)$row['Voucher_ID']]);
            $db->prepare("UPDATE tickets t JOIN booking_details d ON d.BookingDetail_ID=t.Booking_Detail_ID SET t.Status='void' WHERE d.Booking_ID=?")->execute([(int)$id]);
            $db->prepare('UPDATE booking_details SET Active=0 WHERE Booking_ID=?')->execute([(int)$id]);
            $db->prepare("UPDATE payments SET Status='refunded' WHERE Booking_ID=? AND Status='paid'")->execute([(int)$id]);
            $db->prepare("UPDATE bookings SET Status='cancelled',Stock_deducted=0,Cancelled_at=NOW(),Cancelled_by=?,Cancel_reason=? WHERE Booking_ID=?")->execute([(int)$_SESSION['user']['id'],$reason,(int)$id]);
            $db->commit();
            $this->setFlash('success','Đã hủy đơn, mở lại ghế và hoàn tiền giả lập.'.((int)$row['Stock_deducted']===0?' Đơn cũ: kiểm tra tồn kho thủ công.':''));
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$this->fail($e,$back);}
        $this->redirect($back);
    }

    private function findQr(PDO $db,string $code): array
    {
        // QR namespace is explicit; raw historic booking/ticket/QR codes still work.
        $mode='legacy';
        if (str_starts_with($code,'CINEX|SEAT|')) {
            $mode='single'; $code=substr($code,strlen('CINEX|SEAT|'));
        } elseif (str_starts_with($code,'CINEX|TICKET|')) {
            $mode='group'; $code=substr($code,strlen('CINEX|TICKET|'));
        }
        if(!preg_match('/^[A-Za-z0-9_-]{3,100}$/',$code)) throw new RuntimeException('Mã QR/mã vé không đúng định dạng.');
        [$scope,$params]=$this->scope();
        $match = match($mode) {
            'single' => 't.Ticket_code=?',
            'group' => 'b.Booking_code=?',
            default => '(b.Booking_code=? OR t.Ticket_code=? OR t.QR_code=?)',
        };
        $q=$db->prepare("SELECT b.Booking_ID,b.Booking_code,t.Ticket_ID,t.Ticket_code,t.QR_code,t.Status,s.Start_time,s.End_time,s.Status AS showtime_status,m.Title,c.Name AS cinema,se.Seat_number,se.Seat_type,d.Active,b.Status AS booking_status,
            EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid') AS paid
            FROM tickets t JOIN booking_details d ON d.BookingDetail_ID=t.Booking_Detail_ID JOIN bookings b ON b.Booking_ID=d.Booking_ID JOIN showtimes s ON s.Showtime_ID=b.Showtime_ID JOIN movies m ON m.Movie_ID=s.Movie_ID JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID JOIN seats se ON se.Seat_ID=d.Seat_ID
            WHERE $match AND $scope ORDER BY se.Seat_number,t.Ticket_ID");
        $q->execute(array_merge($mode==='legacy'?[$code,$code,$code]:[$code],$params));$rows=$q->fetchAll();
        if(!$rows)throw new RuntimeException('Không tìm thấy vé tại rạp bạn được phép kiểm tra.');
        if(count(array_unique(array_column($rows,'Booking_ID')))!==1) throw new RuntimeException('Mã trùng nhiều đơn. Vui lòng dùng QR trên vé.');
        return $rows;
    }

    public function checkin(): void
    {
        $db=$this->access();$code='';$rows=[];$message='';
        if($_SERVER['REQUEST_METHOD']==='POST') {
            $this->mutation('operations/checkin');$code=trim(is_string($_POST['code']??null)?$_POST['code']:'');
            try {
                $rows=$this->findQr($db,$code);
                if(($_POST['action']??'')==='use') {
                    // A group code may still be scanned after some separate tickets have been used.
                    // Require explicit selection; never consume unchecked seats or trust foreign IDs.
                    $selection=$_POST['ticket_ids']??[];
                    if(!is_array($selection) || !$selection || count($selection)>count($rows)) throw new RuntimeException('Chọn ít nhất một vé còn hiệu lực để xác nhận.');
                    foreach($selection as $tid) if(!is_scalar($tid) || !ctype_digit((string)$tid) || (int)$tid<=0) throw new RuntimeException('Danh sách vé không hợp lệ.');
                    $selected=array_values(array_unique(array_map('intval',$selection)));
                    $db->beginTransaction();
                    // Lock showtime, booking, then update each selected ticket atomically.
                    $q=$db->prepare('SELECT s.Showtime_ID FROM showtimes s JOIN bookings b ON b.Showtime_ID=s.Showtime_ID WHERE b.Booking_ID=? FOR UPDATE');$q->execute([(int)$rows[0]['Booking_ID']]);$q->fetchColumn();
                    $order=$this->order($db,(int)$rows[0]['Booking_ID'],true);
                    $rows=$this->findQr($db,$code);
                    if($order['Status']!=='confirmed' || strtotime($order['Start_time'])-3600>time() || strtotime($order['End_time'])<time()) throw new RuntimeException('Chỉ xác nhận vào rạp từ 60 phút trước giờ chiếu đến hết suất.');
                    $allowed=[];
                    foreach($rows as $r) $allowed[(int)$r['Ticket_ID']]=$r;
                    $people=0;
                    foreach($selected as $tid) {
                        $r=$allowed[$tid]??null;
                        if(!$r || $r['Status']!=='valid' || !$r['paid'] || (int)$r['Active']!==1 || $r['booking_status']!=='confirmed' || $r['showtime_status']!=='scheduled') throw new RuntimeException('Vé không thuộc mã vừa quét, đã sử dụng, bị hủy hoặc chưa thanh toán. Kiểm tra lại.');
                        $people+=SeatType::capacity($r['Seat_type']);
                    }
                    sort($selected);
                    $u=$db->prepare("UPDATE tickets SET Status='used',Checked_at=NOW(),Checked_by=? WHERE Ticket_ID=? AND Status='valid'");
                    foreach($selected as $tid){$u->execute([(int)$_SESSION['user']['id'],$tid]);if($u->rowCount()!==1)throw new RuntimeException('Vé vừa được sử dụng.');}
                    $db->commit();
                    $rows=$this->findQr($db,$code);$message='Đã xác nhận sử dụng '.count($selected).' vé ('.$people.' người).';
                }
            }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$message=$e instanceof RuntimeException && !($e instanceof PDOException)?$e->getMessage():'Không thể kiểm tra vé.';error_log($e->getMessage());}
        }
        $this->page('checkin',compact('code','rows','message')+['adminHeading'=>'KIỂM TRA MÃ QR']);
    }

    public function genres(): void
    {
        $db=$this->access(true);
        $rows=$db->query('SELECT g.Genre_ID,g.Name,(SELECT COUNT(*) FROM movie_genres mg WHERE mg.Genre_ID=g.Genre_ID) AS movies_count FROM genres g ORDER BY g.Name')->fetchAll();
        $this->page('genres',compact('rows')+['adminHeading'=>'QUẢN LÝ THỂ LOẠI PHIM']);
    }
    public function saveGenre(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/genres';$this->mutation($back);
        $name=trim((string)($_POST['name']??''));
        try {
            if(mb_strlen($name)<2 || mb_strlen($name)>100) throw new RuntimeException('Tên thể loại từ 2 đến 100 ký tự.');
            if((int)$id>0) $db->prepare('UPDATE genres SET Name=? WHERE Genre_ID=?')->execute([$name,(int)$id]);
            else $db->prepare('INSERT INTO genres(Name) VALUES(?)')->execute([$name]);
            $this->setFlash('success','Đã lưu thể loại.');
        }catch(Throwable $e){$this->fail($e,$back);} $this->redirect($back);
    }
    public function deleteGenre(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/genres';$this->mutation($back);
        $q=$db->prepare('DELETE FROM genres WHERE Genre_ID=? AND NOT EXISTS(SELECT 1 FROM movie_genres mg WHERE mg.Genre_ID=genres.Genre_ID)');$q->execute([(int)$id]);
        $this->setFlash($q->rowCount()?'success':'warning',$q->rowCount()?'Đã xóa thể loại.':'Không thể xóa thể loại đang gắn với phim.');$this->redirect($back);
    }

    public function rooms(): void
    {
        $db=$this->access(true);
        $rows=$db->query("SELECT r.*,c.Name AS cinema,(SELECT COUNT(*) FROM seats s WHERE s.Room_ID=r.Room_ID) AS actual_seats,(SELECT COUNT(*) FROM seats s WHERE s.Room_ID=r.Room_ID AND LOWER(s.Seat_type) IN('couple','double','loveseat','pair','ghế đôi')) AS couple_seats FROM rooms r JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID ORDER BY c.Name,r.Room_ID")->fetchAll();
        $cinemas=$db->query('SELECT Cinema_ID,Name FROM cinemas ORDER BY Name')->fetchAll();
        $this->page('rooms',compact('rows','cinemas')+['adminHeading'=>'QUẢN LÝ PHÒNG CHIẾU']);
    }
    public function saveRoom(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/rooms';$this->mutation($back);
        $name=trim((string)($_POST['name']??''));$type=trim((string)($_POST['room_type']??''));$cid=(int)($_POST['cinema_id']??0);$active=($_POST['status']??'1')==='1'?1:0;
        try {
            if(mb_strlen($name)<2 || mb_strlen($name)>100 || !in_array($type,['Standard','Deluxe','VIP','IMAX'],true))throw new RuntimeException('Tên phòng hoặc loại phòng không hợp lệ.');
            $db->beginTransaction();
            if((int)$id>0) {
                $q=$db->prepare('SELECT Room_ID,Cinema_ID FROM rooms WHERE Room_ID=? FOR UPDATE');$q->execute([(int)$id]);$room=$q->fetch();
                if(!$room)throw new RuntimeException('Phòng không tồn tại.');
                // Existing room cinema cannot be changed (historical bookings rely on it).
                if(!$active){$q=$db->prepare("SELECT COUNT(*) FROM showtimes WHERE Room_ID=? AND Status='scheduled' AND End_time>NOW()");$q->execute([(int)$id]);if($q->fetchColumn())throw new RuntimeException('Phòng còn suất chiếu đang mở. Hãy xử lý lịch trước.');}
                $db->prepare('UPDATE rooms SET Name=?,Room_type=?,Status=?,Total_seats=(SELECT COUNT(*) FROM seats WHERE Room_ID=?) WHERE Room_ID=?')->execute([$name,$type,$active,(int)$id,(int)$id]);
            }else {
                $q=$db->prepare('SELECT Cinema_ID FROM cinemas WHERE Cinema_ID=? AND Status=1');$q->execute([$cid]);if(!$q->fetch())throw new RuntimeException('Rạp không hợp lệ.');
                $db->prepare('INSERT INTO rooms(Cinema_ID,Name,Room_type,Total_seats,Status) VALUES(?,?,?,0,?)')->execute([$cid,$name,$type,$active]);
            }
            $db->commit();$this->setFlash('success','Đã lưu phòng. Thêm hàng ghế nếu là phòng mới.');
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$this->fail($e,$back);} $this->redirect($back);
    }

    public function addSeatRow(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/rooms';$this->mutation($back);
        $row=strtoupper(trim((string)($_POST['row']??'')));$qty=(int)($_POST['qty']??0);
        $kind=(string)($_POST['seat_type']??'Standard');
        try {
            if(!preg_match('/^[A-Z]{1,2}$/',$row) || $qty<1 || $qty>30 || !in_array($kind,['Standard','VIP','Couple'],true))throw new RuntimeException('Hàng A-Z/AA-ZZ, số vị trí 1–30, loại ghế hợp lệ.');
            $db->beginTransaction();$q=$db->prepare('SELECT Room_ID FROM rooms WHERE Room_ID=? FOR UPDATE');$q->execute([(int)$id]);if(!$q->fetch())throw new RuntimeException('Phòng không tồn tại.');
            $q=$db->prepare('SELECT Seat_number FROM seats WHERE Room_ID=?');$q->execute([(int)$id]);
            foreach($q->fetchAll(PDO::FETCH_COLUMN) as $code) if(preg_match('/^'.preg_quote($row,'/').'[ -]?\d/i',$code))throw new RuntimeException('Hàng này đã tồn tại, không ghi đè ghế cũ.');
            $ins=$db->prepare('INSERT INTO seats(Room_ID,Seat_number,Seat_type,Price) VALUES(?,?,?,0)');
            for($i=1;$i<=$qty;$i++) $ins->execute([(int)$id,$row.str_pad((string)$i,2,'0',STR_PAD_LEFT),$kind]);
            $db->prepare('UPDATE rooms SET Total_seats=(SELECT COUNT(*) FROM seats WHERE Room_ID=?) WHERE Room_ID=?')->execute([(int)$id,(int)$id]);
            $db->commit();$this->setFlash('success','Đã thêm hàng ghế, giữ nguyên dữ liệu cũ.');
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$this->fail($e,$back);} $this->redirect($back);
    }

    public function showtimes(): void
    {
        $db=$this->access(true);$date=(string)($_GET['date']??date('Y-m-d'));if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date))$date=date('Y-m-d');
        $q=$db->prepare("SELECT s.*,m.Title,r.Name AS room,c.Name AS cinema,(SELECT COUNT(*) FROM bookings b WHERE b.Showtime_ID=s.Showtime_ID) AS bookings_count,(SELECT COUNT(*) FROM seat_holds h WHERE h.Showtime_ID=s.Showtime_ID AND h.Expires_at>NOW()) AS holds_count FROM showtimes s JOIN movies m ON m.Movie_ID=s.Movie_ID JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID WHERE DATE(s.Start_time)=? ORDER BY s.Start_time,r.Room_ID");$q->execute([$date]);$rows=$q->fetchAll();
        $rooms=$db->query("SELECT r.Room_ID,r.Name,c.Name AS cinema FROM rooms r JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID WHERE r.Status=1 AND c.Status=1 AND EXISTS(SELECT 1 FROM seats se WHERE se.Room_ID=r.Room_ID) ORDER BY c.Name,r.Name")->fetchAll();
        $movies=$db->query("SELECT Movie_ID,Title,Duration FROM movies WHERE Status='now_showing' ORDER BY Title")->fetchAll();
        $edit=null;if(!empty($_GET['edit'])){$q=$db->prepare('SELECT * FROM showtimes WHERE Showtime_ID=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch()?:null;}
        $this->page('showtimes',compact('date','rows','rooms','movies','edit')+['adminHeading'=>'QUẢN LÝ SUẤT CHIẾU']);
    }

    private function ensureUnbooked(PDO $db,int $sid): void
    {
        $q=$db->prepare('SELECT EXISTS(SELECT 1 FROM bookings WHERE Showtime_ID=?) OR EXISTS(SELECT 1 FROM seat_holds WHERE Showtime_ID=? AND Expires_at>NOW())');$q->execute([$sid,$sid]);
        if($q->fetchColumn())throw new RuntimeException('Suất đã có đơn đặt hoặc ghế đang giữ; không được thay đổi lịch.');
    }
    public function saveShowtime(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/showtimes';$this->mutation($back);
        $rid=(int)($_POST['room_id']??0);$mid=(int)($_POST['movie_id']??0);$raw=(string)($_POST['start_time']??'');$price=(int)($_POST['price']??0);$format=(string)($_POST['format']??'2D');
        try {
            $dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw);
            if(!$dt || $dt->format('Y-m-d\TH:i')!==$raw || $dt->getTimestamp()<=time() || $price<1000 || $price>1000000 || !in_array($format,MovieFormats::SCHEDULE,true))throw new RuntimeException('Ngày giờ, định dạng hoặc giá vé không hợp lệ.');
            $start=$dt->format('Y-m-d H:i:s');$db->beginTransaction();
            $old=null;if((int)$id>0){$q=$db->prepare('SELECT * FROM showtimes WHERE Showtime_ID=?');$q->execute([(int)$id]);$old=$q->fetch();if(!$old)throw new RuntimeException('Suất chiếu không tồn tại.');}
            // Serialize schedules per room (including when moving a slot).
            $lockIds=array_unique([$rid,(int)($old['Room_ID']??$rid)]);sort($lockIds);
            foreach($lockIds as $lockId){$q=$db->prepare('SELECT Room_ID FROM rooms WHERE Room_ID=? FOR UPDATE');$q->execute([$lockId]);if(!$q->fetch())throw new RuntimeException('Phòng không tồn tại.');}
            if($old){$q=$db->prepare('SELECT * FROM showtimes WHERE Showtime_ID=? FOR UPDATE');$q->execute([(int)$id]);$cur=$q->fetch();if(!$cur || $cur['Room_ID']!=$old['Room_ID'] || strtotime($cur['Start_time'])<=time())throw new RuntimeException('Suất đã thay đổi hoặc đã chiếu.');$this->ensureUnbooked($db,(int)$id);}
            $q=$db->prepare('SELECT r.Room_ID FROM rooms r JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID WHERE r.Room_ID=? AND r.Status=1 AND c.Status=1 AND EXISTS(SELECT 1 FROM seats se WHERE se.Room_ID=r.Room_ID)');$q->execute([$rid]);if(!$q->fetch())throw new RuntimeException('Phòng chưa mở hoặc chưa có ghế.');
            $q=$db->prepare("SELECT Duration,Release_date,End_date FROM movies WHERE Movie_ID=? AND Status='now_showing'");$q->execute([$mid]);$movie=$q->fetch();
            $day=$dt->format('Y-m-d');
            if(!$movie || (int)$movie['Duration']<=0 || (!empty($movie['Release_date']) && $day<$movie['Release_date']) || (!empty($movie['End_date']) && $day>$movie['End_date']))throw new RuntimeException('Phim không mở bán trong ngày này.');
            $end=$dt->modify('+'.(int)$movie['Duration'].' minutes')->format('Y-m-d H:i:s');
            $q=$db->prepare("SELECT Showtime_ID FROM showtimes WHERE Room_ID=? AND Status='scheduled' AND Showtime_ID<>? AND Start_time<? AND End_time>? LIMIT 1 FOR UPDATE");$q->execute([$rid,(int)$id,$end,$start]);
            if($q->fetch())throw new RuntimeException('Suất chiếu trùng thời gian trong phòng.');
            if($old)$db->prepare("UPDATE showtimes SET Movie_ID=?,Room_ID=?,Start_time=?,End_time=?,Ticket_price=?,Format=?,Status='scheduled' WHERE Showtime_ID=?")->execute([$mid,$rid,$start,$end,$price,$format,(int)$id]);
            else $db->prepare("INSERT INTO showtimes(Movie_ID,Room_ID,Start_time,End_time,Ticket_price,Format,Status) VALUES(?,?,?,?,?,?,'scheduled')")->execute([$mid,$rid,$start,$end,$price,$format]);
            $db->commit();$this->setFlash('success','Đã lưu suất chiếu.');
            $back.='?date='.$day;
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$this->fail($e,$back);} $this->redirect($back);
    }
    public function cancelShowtime(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/showtimes';$this->mutation($back);
        try {
            $db->beginTransaction();$q=$db->prepare('SELECT * FROM showtimes WHERE Showtime_ID=? FOR UPDATE');$q->execute([(int)$id]);$r=$q->fetch();
            if(!$r || $r['Status']!=='scheduled' || strtotime($r['Start_time'])<=time())throw new RuntimeException('Chỉ hủy suất chưa chiếu.');
            $this->ensureUnbooked($db,(int)$id);$db->prepare("UPDATE showtimes SET Status='cancelled' WHERE Showtime_ID=?")->execute([(int)$id]);$db->commit();$this->setFlash('success','Đã đóng suất chiếu.');$back.='?date='.substr($r['Start_time'],0,10);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$this->fail($e,$back);} $this->redirect($back);
    }

    public function staff(): void
    {
        $db=$this->access(true);
        $rows=$db->query("SELECT u.User_ID,u.Full_name,u.Email,u.Status,r.Name AS role FROM users u JOIN roles r ON r.Role_ID=u.Role_ID WHERE r.Name<>'admin' ORDER BY u.Full_name")->fetchAll();
        $cinemas=$db->query('SELECT Cinema_ID,Name FROM cinemas WHERE Status=1 ORDER BY Name')->fetchAll();
        $assignments=[];foreach($db->query('SELECT User_ID,Cinema_ID FROM user_cinemas WHERE Status=1')->fetchAll() as $a)$assignments[(int)$a['User_ID']][]=(int)$a['Cinema_ID'];
        $this->page('staff',compact('rows','cinemas','assignments')+['adminHeading'=>'PHÂN QUYỀN NHÂN VIÊN']);
    }
    public function saveStaff(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/staff';$this->mutation($back);
        $role=(string)($_POST['role']??'');$ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['cinemas']??[])))));
        try {
            if(!in_array($role,['customer','staff'],true) || ($role==='staff'&&!$ids))throw new RuntimeException('Nhân viên cần ít nhất 1 rạp được phân công.');
            $db->beginTransaction();$q=$db->prepare('SELECT u.User_ID,r.Name FROM users u JOIN roles r ON r.Role_ID=u.Role_ID WHERE u.User_ID=? FOR UPDATE');$q->execute([(int)$id]);$u=$q->fetch();
            if(!$u || $u['Name']==='admin')throw new RuntimeException('Không được thay đổi quản trị viên.');
            $q=$db->prepare('SELECT Role_ID FROM roles WHERE Name=?');$q->execute([$role]);$roleId=(int)$q->fetchColumn();if(!$roleId)throw new RuntimeException('Vai trò không tồn tại.');
            $db->prepare('UPDATE users SET Role_ID=?,Session_version=Session_version+1 WHERE User_ID=?')->execute([$roleId,(int)$id]);
            $db->prepare('DELETE FROM seat_holds WHERE User_ID=?')->execute([(int)$id]);
            $db->prepare('UPDATE user_cinemas SET Status=0 WHERE User_ID=?')->execute([(int)$id]);
            if($role==='staff')foreach($ids as $cid) {
                $q=$db->prepare('SELECT Cinema_ID FROM cinemas WHERE Cinema_ID=? AND Status=1');$q->execute([$cid]);if(!$q->fetch())throw new RuntimeException('Rạp không tồn tại.');
                $db->prepare('INSERT INTO user_cinemas(User_ID,Cinema_ID,Status) VALUES(?,?,1) ON DUPLICATE KEY UPDATE Status=1')->execute([(int)$id,$cid]);
            }
            $db->commit();$this->setFlash('success','Đã cập nhật vai trò/phân công. Người dùng phải đăng nhập lại.');
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$this->fail($e,$back);} $this->redirect($back);
    }

    public function reviews(): void
    {
        $db=$this->access(true);
        $rows=$db->query('SELECT rv.*,m.Title,u.Full_name FROM reviews rv JOIN movies m ON m.Movie_ID=rv.Movie_ID JOIN users u ON u.User_ID=rv.User_ID ORDER BY rv.Review_ID DESC LIMIT 200')->fetchAll();
        $this->page('reviews',compact('rows')+['adminHeading'=>'QUẢN LÝ ĐÁNH GIÁ']);
    }
    public function toggleReview(string $id='0'): void
    {
        $db=$this->access(true);$back='operations/reviews';$this->mutation($back);
        $db->prepare('UPDATE reviews SET Status=IF(Status=1,0,1) WHERE Review_ID=?')->execute([(int)$id]);
        $this->setFlash('success','Đã cập nhật hiển thị đánh giá.');$this->redirect($back);
    }
}
