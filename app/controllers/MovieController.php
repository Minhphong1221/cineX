<?php
/**
 * MovieController - Chi tiết phim & Lịch chiếu
 */
class MovieController extends Controller
{
    public function detail(int $id = 0): void
    {
        $movieModel = $this->model('Movie');
        $cinemaModel = $this->model('Cinema');

        $movie = $movieModel->getById($id);
        if (!$movie) {
            $this->setFlash('warning', 'Không tìm thấy phim yêu cầu.');
            $this->redirect('home/index');
        }

        $showtimes = [];
        $foodDrinks = [];
        $db = Database::getConnection();
        if ($db) {
            if (($movie['status'] ?? '') === 'now_showing') {
                $stStmt = $db->prepare(
                    "SELECT s.Showtime_ID AS id, s.Movie_ID AS movie_id, s.Room_ID AS room_id,
                            DATE(s.Start_time) AS show_date, TIME(s.Start_time) AS start_time,
                            s.Ticket_price AS adult_price, s.Format AS format,
                            r.Name AS room_name, r.Room_type AS room_type, r.Cinema_ID AS cinema_id,
                            c.Name AS cinema_name, c.Address AS cinema_address
                     FROM showtimes s
                     INNER JOIN rooms r ON s.Room_ID = r.Room_ID
                     INNER JOIN cinemas c ON r.Cinema_ID = c.Cinema_ID
                     WHERE s.Movie_ID = ? AND s.Start_time >= NOW() AND s.Status = 'scheduled' AND c.Status=1 AND r.Status=1 AND EXISTS(SELECT 1 FROM seats se WHERE se.Room_ID=r.Room_ID) AND EXISTS(SELECT 1 FROM movies mm WHERE mm.Movie_ID=s.Movie_ID AND (mm.End_date IS NULL OR mm.End_date>=DATE(s.Start_time)) AND (mm.Release_date IS NULL OR mm.Release_date<=DATE(s.Start_time)))
                     ORDER BY s.Start_time ASC, c.Cinema_ID ASC, r.Room_ID ASC"
                );
                $stStmt->execute([(int)$movie['id']]);
                $showtimes = $stStmt->fetchAll();
            }

            $foodDrinks = $db->query(
                "SELECT Product_ID AS id, Name AS name, Description AS description, Image AS image, Price AS price, Category AS category
                 FROM products WHERE Status = 1 AND Stock>0 ORDER BY Category ASC, Product_ID ASC"
            )->fetchAll();
        }

        // Nhóm suất chiếu theo Ngày -> Cụm rạp
        $scheduleByDate = [];
        foreach ($showtimes as $st) {
            $dt = $st['show_date'];
            $cid = (int)$st['cinema_id'];
            if (!isset($scheduleByDate[$dt])) {
                $scheduleByDate[$dt] = [];
            }
            if (!isset($scheduleByDate[$dt][$cid])) {
                $scheduleByDate[$dt][$cid] = [
                    'cinema_id'      => $cid,
                    'cinema_name'    => $st['cinema_name'],
                    'cinema_address' => $st['cinema_address'] ?? '',
                    'showtimes'      => [],
                ];
            }
            $scheduleByDate[$dt][$cid]['showtimes'][] = $st;
        }

        $reviews=[]; $canReview=false;
        if($db) {
            $q=$db->prepare("SELECT rv.Rating,rv.Comment,rv.Created_at,u.Full_name FROM reviews rv JOIN users u ON u.User_ID=rv.User_ID WHERE rv.Movie_ID=? AND rv.Status=1 ORDER BY rv.Created_at DESC LIMIT 50");
            $q->execute([$id]);$reviews=$q->fetchAll();
            if($this->isLoggedIn()) $canReview=$this->canReview($db,$id,(int)$_SESSION['user']['id']);
        }
        $this->view('movies/detail', [
            'reviews'=>$reviews,'canReview'=>$canReview,
            'pageTitle'      => $movie['title'] . ' - CineX Cinema',
            'movie'          => $movie,
            'cinemas'        => $cinemaModel->getAll(),
            'showtimes'      => $showtimes,
            'scheduleByDate' => $scheduleByDate,
            'foodDrinks'     => $foodDrinks,
            'csrfToken'      => $this->csrfToken(),
            'flash'          => $this->getFlash(),
        ]);
    }
    private function canReview(PDO $db,int $movieId,int $userId): bool
    {
        $q=$db->prepare("SELECT EXISTS(SELECT 1 FROM bookings b JOIN showtimes s ON s.Showtime_ID=b.Showtime_ID WHERE b.User_ID=? AND s.Movie_ID=? AND b.Status='confirmed' AND s.End_time<=NOW() AND EXISTS(SELECT 1 FROM payments p WHERE p.Booking_ID=b.Booking_ID AND p.Status='paid'))");
        $q->execute([$userId,$movieId]);return (bool)$q->fetchColumn();
    }

    public function review(int $id=0): void
    {
        $this->requireLogin();
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->verifyCsrf($_POST['csrf_token']??null)){http_response_code(403);echo 'Yêu cầu không hợp lệ.';return;}
        $db=Database::getConnection();
        $uid=(int)$_SESSION['user']['id'];$rating=(int)($_POST['rating']??0);$comment=trim((string)($_POST['comment']??''));
        if(!$db || $rating<1 || $rating>5 || mb_strlen($comment)>1000 || !$this->canReview($db,$id,$uid)) {
            $this->setFlash('warning','Cần có vé đã thanh toán và suất chiếu đã kết thúc; điểm 1–5, nội dung tối đa 1000 ký tự.');
        }else {
            // Editing a hidden review never bypasses moderation.
            $db->prepare("INSERT INTO reviews(User_ID,Movie_ID,Rating,Comment,Status) VALUES(?,?,?,?,1) ON DUPLICATE KEY UPDATE Rating=VALUES(Rating),Comment=VALUES(Comment),Created_at=NOW()")->execute([$uid,$id,$rating,$comment]);
            $this->setFlash('success','Đã lưu đánh giá phim.');
        }
        $this->redirect('movie/detail/'.$id.'#reviews');
    }
}
