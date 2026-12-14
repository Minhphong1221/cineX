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
            if (($movie['status'] ?? '') !== 'coming_soon') {
                $stStmt = $db->prepare(
                    "SELECT s.Showtime_ID AS id, s.Movie_ID AS movie_id, s.Room_ID AS room_id,
                            DATE(s.Start_time) AS show_date, TIME(s.Start_time) AS start_time,
                            s.Ticket_price AS adult_price, s.Format AS format,
                            r.Name AS room_name, r.Room_type AS room_type, r.Cinema_ID AS cinema_id,
                            c.Name AS cinema_name, c.Address AS cinema_address
                     FROM showtimes s
                     INNER JOIN rooms r ON s.Room_ID = r.Room_ID
                     INNER JOIN cinemas c ON r.Cinema_ID = c.Cinema_ID
                     WHERE s.Movie_ID = ? AND s.Start_time >= NOW() AND s.Status = 'scheduled'
                     ORDER BY s.Start_time ASC, c.Cinema_ID ASC, r.Room_ID ASC"
                );
                $stStmt->execute([(int)$movie['id']]);
                $showtimes = $stStmt->fetchAll();
            }

            $foodDrinks = $db->query(
                "SELECT Product_ID AS id, Name AS name, Description AS description, Image AS image, Price AS price, Category AS category
                 FROM products WHERE Status = 1 ORDER BY Category ASC, Product_ID ASC"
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

        $this->view('movies/detail', [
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
}
