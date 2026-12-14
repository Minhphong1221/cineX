<?php
/**
 * HomeController - Trang chủ Cinestar-style & Tìm kiếm/Lọc phim
 */
class HomeController extends Controller
{
    public function index(): void
    {
        $movieModel = $this->model('Movie');
        $cinemaModel = $this->model('Cinema');

        $keyword = trim($_GET['q'] ?? '');
        $genreId = !empty($_GET['genre']) ? (int)$_GET['genre'] : null;
        $format  = trim($_GET['format'] ?? '');

        $isFiltering = ($keyword !== '' || $genreId !== null || $format !== '');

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

        $data = [
            'pageTitle'      => 'CineX - Hệ Thống Rạp Chiếu Phim Chuẩn Cinestar',
            'banners'        => $banners,
            'nowShowing'     => $movieModel->getByStatus('now_showing', 8),
            'comingSoon'     => $movieModel->getByStatus('coming_soon', 8),
            'searchResults'  => $isFiltering ? $movieModel->search($keyword, $genreId, $format) : [],
            'isFiltering'    => $isFiltering,
            'keyword'        => $keyword,
            'selectedGenre'  => $genreId,
            'selectedFormat' => $format,
            'genres'         => $movieModel->getGenres(),
            'cinemas'        => $cinemaModel->getAll(),
            'promotions'     => $cinemaModel->getPromotions(12),
            'dbConnected'    => $movieModel->isConnected(),
            'flash'          => $this->getFlash(),
        ];

        $this->view('home/index', $data);
    }
}
