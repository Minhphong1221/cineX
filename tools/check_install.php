<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('ROOT_PATH',dirname(__DIR__));require ROOT_PATH.'/config/config.php';require ROOT_PATH.'/config/Database.php';
$ok=true;
foreach(['pdo_mysql','mbstring','fileinfo','openssl'] as $ext){$has=extension_loaded($ext);echo ($has?'PASS':'FAIL')." extension $ext\n";$ok=$ok&&$has;}
$db=Database::getConnection();if(!$db){fwrite(STDERR,"FAIL DB: kiểm tra host, port, tên DB, tài khoản và mật khẩu trong config/local.php.\n");exit(1);}
echo "PASS DB connection; server ".$db->getAttribute(PDO::ATTR_SERVER_VERSION)."\n";
$required=[
 'roles'=>['Role_ID','Name'], 'users'=>['User_ID','Role_ID','Session_version','Status','Email','Password'],
 'cinemas'=>['Cinema_ID','Status'], 'user_cinemas'=>['User_ID','Cinema_ID','Status'],
 'genres'=>['Genre_ID','Name'], 'movies'=>['Movie_ID','Title','Source_url','End_date','Release_date','Subtitle_or_dub','Status'],
 'movie_genres'=>['Movie_ID','Genre_ID'], 'rooms'=>['Room_ID','Cinema_ID','Total_seats','Status'],
 'seats'=>['Seat_ID','Room_ID','Seat_number','Seat_type'], 'showtimes'=>['Showtime_ID','Room_ID','Movie_ID','Start_time','End_time','Ticket_price','Format','Status'],
 'products'=>['Product_ID','Stock','Price','Status'], 'vouchers'=>['Voucher_ID','Code','Discount_value','Used_count','Status'],
 'bookings'=>['Booking_ID','Showtime_ID','Stock_deducted','Cancelled_at','Cancelled_by','Cancel_reason','Customer_email','Subtotal','Discount_amount','Status'],
 'booking_details'=>['BookingDetail_ID','Booking_ID','Showtime_ID','Seat_ID','Active','Active_seat_id'],
 'booking_items'=>['Booking_ID','Product_ID','Quantity'], 'payments'=>['Booking_ID','Amount','Status'],
 'seat_holds'=>['Showtime_ID','Seat_ID','Booking_ID','Hold_token','User_ID','Expires_at'],
 'tickets'=>['Booking_Detail_ID','Ticket_code','QR_code','Checked_by','Checked_at','Status'],
 'reviews'=>['User_ID','Movie_ID','Rating','Status'], 'banners'=>['id','image','status'],
 'membership_cards'=>['Card_ID','Tier_code','Min_spending','Ticket_discount','Food_discount']
];
$q=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
foreach($required as $table=>$cols)foreach($cols as $col){$q->execute([$table,$col]);$has=(bool)$q->fetchColumn();echo ($has?'PASS':'FAIL')." $table.$col\n";$ok=$ok&&$has;}
if(!$ok){echo "Schema chưa đầy đủ. Kiểm tra DB cũ hoặc cài cinex.sql vào database trống khác; không ghi đè DB hiện tại.\n";exit(1);}
$indexes=[
 ['booking_details','uq_active_showtime_seat','Showtime_ID,Active_seat_id'],
 ['seat_holds','uq_seat_holds_showtime_seat','Showtime_ID,Seat_ID'],
 ['tickets','uq_tickets_ticket_code','Ticket_code']
];
$q=$db->prepare("SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ',') FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=? AND NON_UNIQUE=0");
foreach($indexes as [$table,$index,$columns]){
 $q->execute([$table,$index]);$has=strcasecmp((string)$q->fetchColumn(),$columns)===0;
 echo ($has?'PASS':'FAIL')." $table.$index\n";$ok=$ok&&$has;
}
if(!$ok){echo "Thiếu khóa unique bắt buộc; dừng nghiệm thu và kiểm tra schema.\n";exit(1);}
foreach ([
 'duplicate_active'=>"SELECT COUNT(*) FROM (SELECT Showtime_ID,Seat_ID FROM booking_details WHERE Active=1 GROUP BY Showtime_ID,Seat_ID HAVING COUNT(*)>1) q",
 'overlap'=>"SELECT COUNT(*) FROM showtimes a JOIN showtimes b ON a.Room_ID=b.Room_ID AND a.Showtime_ID<b.Showtime_ID AND a.Start_time<b.End_time AND a.End_time>b.Start_time WHERE a.Status='scheduled' AND b.Status='scheduled' AND a.End_time>NOW() AND b.End_time>NOW()",
 'wrong_room'=>"SELECT COUNT(*) FROM booking_details d JOIN seats se ON se.Seat_ID=d.Seat_ID JOIN showtimes s ON s.Showtime_ID=d.Showtime_ID WHERE d.Active=1 AND se.Room_ID<>s.Room_ID",
 'negative_stock'=>"SELECT COUNT(*) FROM products WHERE Stock<0",
 'room_count'=>"SELECT COUNT(*) FROM rooms r WHERE r.Total_seats<>(SELECT COUNT(*) FROM seats s WHERE s.Room_ID=r.Room_ID)",
 'payment_amount'=>"SELECT COUNT(*) FROM bookings b WHERE b.Status='confirmed' AND NOT EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid' AND p.Amount=b.Total_amount)"
] as $name=>$sql){$n=(int)$db->query($sql)->fetchColumn();echo ($n?'WARN':'PASS')." $name (".$n.")\n";if($n)$ok=false;}
exit($ok?0:2);
