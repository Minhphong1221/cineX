<?php
require_once ROOT_PATH . '/app/services/MovieFormats.php';
/**
 * HomeController - Trang chủ Cinestar-style & Tìm kiếm/Lọc phim
 */
class HomeController extends Controller
{
    public function index(): void
    {
        $movieModel = $this->model('Movie');
        $cinemaModel = $this->model('Cinema');

        $keyword = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $genreId = is_scalar($_GET['genre'] ?? null) && (int)$_GET['genre'] > 0 ? (int)$_GET['genre'] : null;
        $format = MovieFormats::normaliseFilter(is_string($_GET['format'] ?? null) ? $_GET['format'] : '');
        $sort = is_string($_GET['sort'] ?? null) && in_array($_GET['sort'], ['az','za','price_asc','price_desc','rating'], true) ? $_GET['sort'] : '';

        $isFiltering = ($keyword !== '' || $genreId !== null || $format !== '' || $sort !== '');

        $banners = [];
        $db = Database::getConnection();
        if ($db) {
            try {
                $banners = $db->query("SELECT * FROM banners WHERE status = 'active' ORDER BY sort_order ASC, id DESC")->fetchAll();
            } catch (Throwable $e) {
                $banners = [];
            }
        }
        if (empty($banners)) {
            $banners = [
                ['title' => 'Hành trình 12 năm CineX Quốc Thanh', 'image' => '/public/images/slides/slide-5.jpg', 'link_url' => '#promotions'],
                ['title' => 'Chị Chị Em Em 3 - Suất chiếu đặc biệt', 'image' => '/public/images/slides/slide-3.jpg', 'link_url' => '#now-showing'],
                ['title' => 'Tuần lễ văn hóa Việt Nam - Vui Hội Rinh Quà', 'image' => '/public/images/slides/slide-2.jpg', 'link_url' => '#promotions'],
                ['title' => 'Giảm ngay 10% bắp nước - Mã CNS10ONL', 'image' => '/public/images/slides/slide-1.jpg', 'link_url' => '#promotions'],
                ['title' => "C'Morning - Tặng ngay 1 bắp ngọt suất trước 12:00", 'image' => '/public/images/slides/slide-4.jpg', 'link_url' => '#promotions'],
            ];
        }

        $quickShowtimes = $db ? $db->query("SELECT s.Showtime_ID AS id,s.Movie_ID AS movie,DATE(s.Start_time) AS day,TIME_FORMAT(s.Start_time,'%H:%i') AS time,s.Format AS format,r.Name AS room FROM showtimes s JOIN movies m ON m.Movie_ID=s.Movie_ID JOIN rooms r ON r.Room_ID=s.Room_ID JOIN cinemas c ON c.Cinema_ID=r.Cinema_ID WHERE s.Status='scheduled' AND s.Start_time>NOW() AND m.Status='now_showing' AND c.Status=1 AND r.Status=1 AND EXISTS(SELECT 1 FROM seats se WHERE se.Room_ID=r.Room_ID) AND (m.End_date IS NULL OR m.End_date>=DATE(s.Start_time)) AND (m.Release_date IS NULL OR m.Release_date<=DATE(s.Start_time)) ORDER BY s.Start_time")->fetchAll() : [];
        $data = [
            'quickShowtimes' => $quickShowtimes,
            'pageTitle'      => 'CineX - Hệ Thống Rạp Chiếu Phim Chuẩn Cinestar',
            'banners'        => $banners,
            'nowShowing'     => $movieModel->getByStatus('now_showing', 100),
            'comingSoon'     => $movieModel->getByStatus('coming_soon', 100),
            'topMovies'      => $movieModel->getTopMovies(),
            'searchResults'  => $isFiltering ? $movieModel->search($keyword, $genreId, $format, $sort) : [],
            'isFiltering'    => $isFiltering,
            'keyword'        => $keyword,
            'selectedGenre'  => $genreId,
            'selectedFormat' => $format,
            'selectedSort'   => $sort,
            'formats'        => MovieFormats::SUPPORTED,
            'genres'         => $movieModel->getGenres(),
            'cinemas'        => $cinemaModel->getAll(),
            'promotions'     => $cinemaModel->getPromotions(12),
            'dbConnected'    => $movieModel->isConnected(),
            'flash'          => $this->getFlash(),
        ];

        $this->view('home/index', $data);
    }
}
