<?php
/**
 * AiController - Trợ lý AI Tư Vấn CineX
 * - Có bộ nhớ ngữ cảnh hội thoại (nhớ phim đang hỏi, câu hỏi nối tiếp)
 * - Tự động đọc dữ liệu thật từ MySQL (movies, showtimes, rooms, products, vouchers, cinemas)
 * - Nếu cấu hình GEMINI_API_KEY trong config/config.php sẽ tự gọi Gemini 2.5 Flash kèm dữ liệu thật của rạp
 */
class AiController extends Controller
{
    private function normalize(string $str): string
    {
        $str = mb_strtolower(trim($str), 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d',
        ];
        return strtr($str, $map);
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $n) {
            if ($n !== '' && str_contains($haystack, $n)) {
                return true;
            }
        }
        return false;
    }

    private function toMovieCard(array $m): array
    {
        $meta = $m['genre_name'] . ' • ' . (int)$m['duration'] . "' • " . ($m['age_rating'] ?: 'P');
        if (($m['status'] ?? '') === 'coming_soon') {
            $meta = (!empty($m['release_date']) ? 'Khởi chiếu: ' . date('d/m/Y', strtotime($m['release_date'])) : 'Sắp ra mắt')
                . ' • ' . ($m['age_rating'] ?: 'P');
        }
        return [
            'id'     => (int)$m['id'],
            'title'  => $m['title'],
            // Poster trong DB lưu dạng "/public/images/..." (tương đối so với thư mục dự án),
            // phải qua assetUrl() để thành URL đầy đủ có BASE_URL, giống các trang khác của site.
            'image'  => assetUrl($m['image'] ?? ''),
            'meta'   => $meta,
            'status' => $m['status'],
            'url'    => BASE_URL . '/movie/detail/' . (int)$m['id'],
        ];
    }

    /** Danh sách phim sắp chiếu, xếp theo ngày khởi chiếu gần nhất trước. */
    private function comingSoonList(array $allMovies): array
    {
        $coming = array_values(array_filter($allMovies, fn($m) => $m['status'] === 'coming_soon'));
        usort($coming, function ($a, $b) {
            $ra = !empty($a['release_date']) ? $a['release_date'] : '9999-12-31';
            $rb = !empty($b['release_date']) ? $b['release_date'] : '9999-12-31';
            return strcmp($ra, $rb) ?: ((int)$a['id'] <=> (int)$b['id']);
        });
        return $coming;
    }

    private function respond(string $reply, array $cards = [], array $quickReplies = []): void
    {
        if (!isset($_SESSION['ai_chat_history']) || !is_array($_SESSION['ai_chat_history'])) {
            $_SESSION['ai_chat_history'] = [];
        }
        $_SESSION['ai_chat_history'][] = ['role' => 'model', 'text' => $reply];
        if (count($_SESSION['ai_chat_history']) > 12) {
            $_SESSION['ai_chat_history'] = array_slice($_SESSION['ai_chat_history'], -12);
        }

        echo json_encode([
            'reply'        => $reply,
            'cards'        => $cards,
            'quickReplies' => $quickReplies,
        ]);
        exit;
    }

    /**
     * Gọi Gemini 2.5 Flash nếu người dùng đã điền GEMINI_API_KEY trong config/config.php
     */
    private function tryGeminiReply(string $userMessage, array $allMovies, array $upcomingShowtimes, array $products, array $vouchers): ?string
    {
        if (!defined('GEMINI_API_KEY') || trim((string)GEMINI_API_KEY) === '' || !function_exists('curl_init')) {
            return null;
        }

        $movieLines = [];
        foreach ($allMovies as $m) {
            $stLbl = $m['status'] === 'now_showing' ? 'Đang chiếu' : 'Sắp chiếu';
            $movieLines[] = "- [{$stLbl}] {$m['title']} | Thể loại: {$m['genre_name']} | Thời lượng: {$m['duration']} phút | Tuổi: {$m['age_rating']} | Ngôn ngữ: {$m['subtitle_or_dub']} | Đạo diễn: {$m['director']} | Diễn viên: {$m['actors']} | Nội dung: " . mb_substr((string)$m['description'], 0, 180);
        }
        $stLines = [];
        foreach (array_slice($upcomingShowtimes, 0, 25) as $s) {
            $stLines[] = "- {$s['title']}: " . date('d/m', strtotime($s['d'])) . " lúc {$s['t']} ({$s['room_name']})";
        }
        $prodLines = array_map(fn($p) => "- {$p['Name']} ({$p['Category']}): " . number_format((float)$p['Price'], 0, ',', '.') . 'đ', $products);
        $vLines = array_map(fn($v) => "- Mã {$v['Code']}: giảm {$v['Discount_value']}% ({$v['title']}, HSD " . date('d/m/Y', strtotime($v['end_date'])) . ')', $vouchers);

        $systemContext = "Bạn là Trợ lý AI thân thiện, tự nhiên của rạp chiếu phim CineX Parkcity Hà Nội (Tầng 3 TTTM The LINC, 165 Lê Trọng Tấn, Q. Hà Đông, Hà Nội; gồm 3 phòng: Rạp 01, Rạp 02, Rạp 03).\n"
            . "Giá vé người lớn lấy từ suất chiếu, vé đôi bằng 2 lần giá người lớn + 10.000đ; giá thành viên và ưu đãi theo membership_cards. Kiểm tra giá chính xác tại sơ đồ ghế. Chỉ giữ ghế thật trong 5 phút khi chuyển đến thanh toán.\n"
            . "Trả lời ngắn gọn (tối đa 5-7 dòng), tự nhiên bằng tiếng Việt, chỉ dựa trên dữ liệu thật dưới đây, không bịa phim/suất chiếu:\n\n"
            . "PHIM:\n" . implode("\n", $movieLines) . "\n\n"
            . "SUẤT CHIẾU SẮP TỚI:\n" . implode("\n", $stLines) . "\n\n"
            . "BẮP NƯỚC:\n" . implode("\n", $prodLines) . "\n\n"
            . "MÃ GIẢM GIÁ:\n" . implode("\n", $vLines);

        $contents = [];
        foreach (array_slice($_SESSION['ai_chat_history'] ?? [], -6) as $h) {
            $contents[] = [
                'role'  => $h['role'] === 'user' ? 'user' : 'model',
                'parts' => [['text' => $h['text']]],
            ];
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

        $payload = json_encode([
            'system_instruction' => ['parts' => [['text' => $systemContext]]],
            'contents'           => $contents,
            'generationConfig'   => ['temperature' => 0.7, 'maxOutputTokens' => 450],
        ]);

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode(trim((string)GEMINI_API_KEY));
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && $res) {
            $decoded = json_decode($res, true);
            $text = trim((string)($decoded['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            if ($text !== '') {
                return $text;
            }
        }
        return null;
    }

    public function reset(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        unset($_SESSION['ai_chat_history'], $_SESSION['ai_last_movie_id']);
        echo json_encode(['ok' => true]);
        exit;
    }

    public function chat(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $rawInput = file_get_contents('php://input');
        $json = json_decode($rawInput ?: '', true);
        $message = trim((string)($json['message'] ?? ($_POST['message'] ?? '')));

        if ($message === '') {
            $this->respond(
                'Bạn cứ nhắn tự nhiên như đang hỏi nhân viên rạp nhé! Mình có thể tư vấn chọn phim theo gu, tra lịch chiếu, tính thử tiền vé + bắp nước hoặc săn mã giảm giá giúp bạn.',
                [],
                ['Tối nay nên xem phim gì?', 'Lịch chiếu hôm nay', 'Mã giảm giá', 'Đi 2 người hết bao nhiêu?']
            );
        }

        if (!isset($_SESSION['ai_chat_history']) || !is_array($_SESSION['ai_chat_history'])) {
            $_SESSION['ai_chat_history'] = [];
        }
        $_SESSION['ai_chat_history'][] = ['role' => 'user', 'text' => $message];

        $q = $this->normalize($message);
        $db = Database::getConnection();
        if (!$db) {
            $this->respond('Hiện hệ thống chưa kết nối được cơ sở dữ liệu, bạn thử lại sau giây lát nhé!');
        }

        // Nạp dữ liệu thật từ MySQL
        $allMovies = $db->query(
            "SELECT m.Movie_ID AS id, m.Title AS title, m.Description AS description, m.Poster AS image,
                    m.Duration AS duration, m.Age_rating AS age_rating, m.Status AS status,
                    m.Release_date AS release_date, m.Director AS director, m.Actors AS actors,
                    m.Producer AS producer, m.Subtitle_or_dub AS subtitle_or_dub,
                    COALESCE(GROUP_CONCAT(DISTINCT g.Name SEPARATOR ', '), 'Phim rạp') AS genre_name
             FROM movies m
             LEFT JOIN movie_genres mg ON m.Movie_ID = mg.Movie_ID
             LEFT JOIN genres g ON mg.Genre_ID = g.Genre_ID
             WHERE (m.End_date IS NULL OR m.End_date >= CURDATE())
             GROUP BY m.Movie_ID
             ORDER BY m.Status = 'now_showing' DESC, m.Movie_ID DESC"
        )->fetchAll();

        $upcomingShowtimes = $db->query(
            "SELECT m.Movie_ID AS id, m.Title AS title, m.Poster AS image, m.Duration AS duration,
                    m.Age_rating AS age_rating, m.Status AS status,
                    DATE(s.Start_time) AS d, TIME_FORMAT(s.Start_time, '%H:%i') AS t, r.Name AS room_name, s.Ticket_price AS adult_price
             FROM showtimes s
             INNER JOIN movies m ON s.Movie_ID = m.Movie_ID
             INNER JOIN rooms r ON s.Room_ID = r.Room_ID
             WHERE s.Start_time >= NOW() AND s.Status = 'scheduled' AND m.Status = 'now_showing' AND r.Status=1
               AND (m.End_date IS NULL OR m.End_date >= CURDATE())
             ORDER BY s.Start_time ASC LIMIT 40"
        )->fetchAll();

        $products = $db->query("SELECT Name, Price, Category, Description FROM products WHERE Status = 1 AND Stock>0 ORDER BY Category ASC, Price ASC LIMIT 15")->fetchAll();
        $vouchers = $db->query(
            "SELECT Code, COALESCE(Title, Code) AS title, Discount_type, Discount_value, DATE(End_date) AS end_date
             FROM vouchers WHERE Status = 1 AND Start_date <= NOW() AND End_date >= NOW()
               AND (Usage_limit IS NULL OR Used_count < Usage_limit)
             ORDER BY Discount_value DESC LIMIT 6"
        )->fetchAll();

        // Nhận diện phim nhắc tới trong câu hỏi HOẶC phim đang nói dở ở lượt trước
        $matchedMovie = null;
        foreach ($allMovies as $mv) {
            $normTitle = $this->normalize($mv['title']);
            $shortTitle = trim(preg_replace('/\s*\([^)]*\)/', '', $normTitle));
            $mainPart = trim(explode(':', $shortTitle)[0]);
            if (($shortTitle !== '' && mb_strlen($shortTitle) >= 3 && str_contains($q, $shortTitle))
                || ($mainPart !== '' && mb_strlen($mainPart) >= 4 && str_contains($q, $mainPart))
                || str_contains($q, $normTitle)) {
                $matchedMovie = $mv;
                $_SESSION['ai_last_movie_id'] = (int)$mv['id'];
                break;
            }
        }

        // Nhận diện yêu cầu xem danh sách "phim sắp chiếu" / "phim đang chiếu"
        $wantsComing = $this->containsAny($q, ['sap chieu', 'coming soon', 'sap ra mat', 'chua chieu']);
        $wantsNowShowing = !$wantsComing && $this->containsAny($q, ['dang chieu']);

        // Nếu có Gemini API Key -> trả lời bằng Gemini 2.5 Flash thật + vẫn đính kèm thẻ phim nếu khớp!
        $geminiText = $this->tryGeminiReply($message, $allMovies, $upcomingShowtimes, $products, $vouchers);
        if ($geminiText !== null) {
            $cards = $matchedMovie ? [$this->toMovieCard($matchedMovie)] : [];
            if (!$cards && $wantsComing) {
                $cards = array_map(fn($m) => $this->toMovieCard($m), array_slice($this->comingSoonList($allMovies), 0, 6));
            } elseif (!$cards && $wantsNowShowing) {
                $nowList = array_values(array_filter($allMovies, fn($m) => $m['status'] === 'now_showing'));
                $cards = array_map(fn($m) => $this->toMovieCard($m), array_slice($nowList, 0, 6));
            }
            $this->respond($geminiText, $cards, ['Phim đang chiếu', 'Phim sắp chiếu', 'Lịch chiếu hôm nay', 'Mã giảm giá', 'Combo bắp nước']);
        }

        // === BỘ NÃO HỘI THOẠI NỘI BỘ THÔNG MINH (KHÔNG CẦN API KEY) ===

        // Kiểm tra câu hỏi nối tiếp về bộ phim vừa hỏi ở lượt trước
        $contextMovie = $matchedMovie;
        $isFollowUpMovieQ = $this->containsAny($q, [
            'phim nay', 'phim do', 'no ', 'noi dung', 'tom tat', 'ke ve', 'co hay khong', 'co hay ko',
            'dao dien', 'dien vien', 'ai dong', 'bao nhieu phut', 'dai bao lau', 'thoi luong',
            'phu de', 'long tieng', 'do tuoi', 'may tuoi', 'tre em xem duoc', 'chieu may gio', 'lich chieu cua',
        ]);
        if ($contextMovie === null && $isFollowUpMovieQ && !empty($_SESSION['ai_last_movie_id'])) {
            foreach ($allMovies as $mv) {
                if ((int)$mv['id'] === (int)$_SESSION['ai_last_movie_id']) {
                    $contextMovie = $mv;
                    break;
                }
            }
        }

        // 1. Giao tiếp xã giao / tự giới thiệu
        if ($this->containsAny($q, ['cam on', 'thank', 'tks', 'ok nha', 'oke'])) {
            $this->respond(
                'Không có gì ạ! Chúc bạn có buổi xem phim thật vui tại **CineX Parkcity Hà Nội**. Nếu cần tra thêm suất chiếu hay mã giảm giá cứ nhắn mình ngay nhé!',
                [],
                ['Phim đang chiếu', 'Phim sắp chiếu', 'Mã giảm giá', 'Combo bắp nước']
            );
        }
        if ($this->containsAny($q, ['tam biet', 'bye', 'hen gap lai'])) {
            $this->respond('Tạm biệt bạn! Hẹn gặp bạn tại **CineX Parkcity Hà Nội** nhé.');
        }
        if ($this->containsAny($q, ['ban la ai', 'ban ten gi', 'lam duoc gi', 'giup duoc gi'])) {
            $this->respond(
                "Mình là **Trợ lý AI của CineX**! Bạn cứ hỏi mình tự nhiên như:\n• *\"Đi với người yêu tối nay nên xem phim gì?\"*\n• *\"Mẹ Mìn nội dung nói về gì, mấy giờ chiếu?\"*\n• *\"Đi 2 người mua ghế đôi + 1 combo hết bao nhiêu?\"*\n• *\"Đang có mã giảm giá nào không?\"*",
                [],
                ['Tối nay nên xem phim gì?', 'Đi 2 người hết bao nhiêu?', 'Mã giảm giá']
            );
        }

        // 2. Hỏi chi tiết / nối tiếp về 1 bộ phim cụ thể
        if ($contextMovie !== null) {
            $card = $this->toMovieCard($contextMovie);
            $age = strtoupper((string)($contextMovie['age_rating'] ?: 'P'));
            $ageExplain = [
                'P' => 'mọi lứa tuổi đều xem được',
                'K' => 'dành cho khán giả dưới 13 tuổi có người lớn đi cùng',
                'T13' => 'dành cho khán giả từ 13 tuổi trở lên',
                'T16' => 'dành cho khán giả từ 16 tuổi trở lên',
                'T18' => 'chỉ dành cho khán giả từ 18 tuổi trở lên',
            ][$age] ?? ('phân loại ' . $age);

            // Hỏi riêng về nội dung / review / đạo diễn / diễn viên / độ tuổi / phụ đề
            if ($this->containsAny($q, ['noi dung', 'tom tat', 'ke ve', 'co hay', 'review', 'sao vay'])) {
                $desc = trim((string)($contextMovie['description'] ?? ''));
                $descText = $desc !== '' ? $desc : 'Hiện rạp đang cập nhật tóm tắt chi tiết cho bộ phim này.';
                $reply = "Về **{$contextMovie['title']}** ({$contextMovie['genre_name']}, {$contextMovie['duration']} phút):\n"
                    . "{$descText}\n"
                    . "• Đạo diễn: **" . ($contextMovie['director'] ?: 'Đang cập nhật') . "** | Diễn viên: **" . ($contextMovie['actors'] ?: 'Đang cập nhật') . "**.\n"
                    . "Bạn muốn mình kiểm tra giờ chiếu của phim này không?";
                $this->respond($reply, [$card], ['Lịch chiếu ' . $contextMovie['title'], 'Phim này trẻ em xem được không?', 'Giá vé & Ghế đôi']);
            }

            if ($this->containsAny($q, ['dao dien', 'dien vien', 'ai dong'])) {
                $reply = "**{$contextMovie['title']}** do **" . ($contextMovie['director'] ?: 'Đang cập nhật') . "** đạo diễn, với sự tham gia của dàn diễn viên: **" . ($contextMovie['actors'] ?: 'Đang cập nhật') . "** (" . ($contextMovie['producer'] ?: 'Việt Nam / Quốc tế') . ").";
                $this->respond($reply, [$card], ['Nội dung phim này sao?', 'Lịch chiếu ' . $contextMovie['title']]);
            }

            if ($this->containsAny($q, ['do tuoi', 'may tuoi', 'tre em', 'bao nhieu tuoi', 'phu de', 'long tieng', 'bao nhieu phut', 'thoi luong'])) {
                $reply = "**{$contextMovie['title']}** có thời lượng **{$contextMovie['duration']} phút**, định dạng **" . ($contextMovie['subtitle_or_dub'] ?: 'Phụ Đề Việt') . "**, phân loại **{$age}** ({$ageExplain}).";
                $this->respond($reply, [$card], ['Lịch chiếu ' . $contextMovie['title'], 'Nội dung phim này sao?']);
            }

            // Mặc định khi nhắc tên phim: báo thông tin + lịch chiếu thật
            if ($contextMovie['status'] === 'coming_soon') {
                $rel = !empty($contextMovie['release_date']) ? date('d/m/Y', strtotime($contextMovie['release_date'])) : 'sắp công bố';
                $this->respond(
                    "**{$contextMovie['title']}** là phim **Sắp chiếu** (dự kiến khởi chiếu **{$rel}**, thể loại {$contextMovie['genre_name']}, {$ageExplain}), nên hiện rạp chưa mở lịch đặt vé. Bạn bấm vào thẻ dưới để xem trailer trước nhé!",
                    [$card],
                    ['Nội dung phim này sao?', 'Phim đang chiếu', 'Mã giảm giá']
                );
            }

            $movieSts = array_values(array_filter($upcomingShowtimes, fn($s) => (int)$s['id'] === (int)$contextMovie['id']));
            if (empty($movieSts)) {
                $reply = "**{$contextMovie['title']}** ({$contextMovie['genre_name']}, {$contextMovie['duration']} phút, {$age}) hiện đang chiếu nhưng tạm chưa có suất mới trong tuần này. Bạn xem thử các phim đang có suất khác nhé!";
            } else {
                $byDate = [];
                foreach ($movieSts as $s) {
                    $byDate[date('d/m', strtotime($s['d']))][] = $s['t'] . ' (' . $s['room_name'] . ')';
                }
                $lines = ["Mình gửi bạn lịch chiếu mới nhất của **{$contextMovie['title']}** ({$contextMovie['duration']} phút, {$age}):"];
                foreach (array_slice($byDate, 0, 4, true) as $dk => $slots) {
                    $lines[] = "• **{$dk}**: " . implode(', ', array_slice($slots, 0, 5));
                }
                $lines[] = "Bạn bấm vào thẻ phim bên dưới để chọn ghế ngay, hoặc hỏi mình thêm về nội dung phim nhé!";
                $reply = implode("\n", $lines);
            }
            $this->respond($reply, [$card], ['Nội dung phim này sao?', 'Đi 2 người hết bao nhiêu?', 'Combo bắp nước']);
        }

        // 3. Tính thử chi phí / ngân sách (VD: "2 vé hết bao nhiêu", "đi 2 người + 1 combo")
        if ($this->containsAny($q, ['het bao nhieu', 'tinh tien', 'tong tien', '2 nguoi', '2 ve', '3 ve', '4 ve', 'cap doi', 'nguoi yeu'])) {
            if ($this->containsAny($q, ['nguoi yeu', 'cap doi', 'hen ho']) && !$this->containsAny($q, ['bao nhieu', 'tien', 'gia'])) {
                $nowShowing = array_values(array_filter($allMovies, fn($m) => $m['status'] === 'now_showing'));
                $cards = array_map(fn($m) => $this->toMovieCard($m), array_slice($nowShowing, 0, 3));
                $this->respond(
                    "Đi xem phim cùng người yêu thì cực hợp chọn **Ghế đôi (2 người)** nếu phòng có loại ghế này kèm **1 Combo Bắp Nước** nhé!\nDưới đây là các phim đang chiếu hot nhất tại CineX Parkcity Hà Nội:",
                    $cards,
                    ['Đi 2 người hết bao nhiêu?', 'Combo bắp nước', 'Mã giảm giá']
                );
            }

            $qty = 2;
            if (preg_match('/(\d+)\s*(ve|nguoi|ban)/', $q, $qm)) {
                $qty = max(1, min(10, (int)$qm[1]));
            }
            if (!$upcomingShowtimes) $this->respond('Hiện chưa có suất mở bán. Bạn có thể xem lịch chiếu trên trang chi tiết phim.');
            $prices=array_map(fn($v)=>(int)$v['adult_price'],$upcomingShowtimes);
            $min=min($prices);$max=max($prices);
            $range=number_format($min*$qty,0,',','.').'đ – '.number_format($max*$qty,0,',','.').'đ';
            $lines=["Chi phí dự kiến cho **{$qty} người** theo các suất sắp chiếu (chưa giảm giá):","• Vé người lớn: **{$range}**.","• Vé đôi: 2 lần giá vé người lớn của suất + 10.000đ, nếu phòng có ghế đôi.","Giá chính xác được hiển thị khi chọn suất, hạng thành viên và bắp nước."];
            $this->respond(implode("\n", $lines), [], ['Mã giảm giá', 'Phim đang chiếu', 'Combo bắp nước']);
        }

        // 4. Khuyến mãi / Mã giảm giá
        if ($this->containsAny($q, ['khuyen mai', 'giam gia', 'voucher', 'uu dai', 'ma giam', 'promo', 'code'])) {
            if (empty($vouchers)) {
                $reply = "Hiện rạp chưa mở mã voucher công khai mới, nhưng nếu bạn đăng nhập thành viên CineX thì vẫn được tự động giảm theo hạng thành viên hiện hành đấy!";
            } else {
                $lines = ["Mình tìm thấy **" . count($vouchers) . " mã ưu đãi** đang dùng được ngay nè:"];
                foreach ($vouchers as $v) {
                    $val = $v['Discount_type'] === 'fixed'
                        ? (number_format((float)$v['Discount_value'], 0, ',', '.') . 'đ')
                        : ((int)$v['Discount_value'] . '%');
                    $lines[] = "• Mã `{$v['Code']}` — giảm **{$val}** ({$v['title']}, HSD " . date('d/m/Y', strtotime($v['end_date'])) . ")";
                }
                $lines[] = "Ở **Bước 2 Thanh toán**, bạn bấm vào hộp xanh *Chọn hoặc nhập mã giảm giá* rồi dán mã vào là được trừ tiền ngay!";
                $reply = implode("\n", $lines);
            }
            $this->respond($reply, [], ['Phim đang chiếu', 'Giá vé & Ghế đôi', 'Combo bắp nước']);
        }

        // 5. Bắp nước / Combo
        if ($this->containsAny($q, ['bap', 'nuoc', 'combo', 'do an', 'do uong', 'coke', 'fanta', 'pepsi', 'snack', 'popcorn'])) {
            if (empty($products)) {
                $reply = "Hiện thực đơn bắp nước đang được cập nhật, bạn có thể xem trực tiếp ở bước chọn ghế nhé!";
            } else {
                $lines = ["Menu **Bắp & Nước** thơm ngon tại **CineX Parkcity Hà Nội** gồm có:"];
                foreach ($products as $p) {
                    $lines[] = "• **{$p['Name']}** ({$p['Category']}): **" . number_format((float)$p['Price'], 0, ',', '.') . "đ**";
                }
                $lines[] = "Mẹo nhỏ: Mua **Combo** sẽ tiết kiệm hơn mua lẻ và đặt online kèm vé thì tới rạp chỉ việc lấy ngay không cần xếp hàng lâu!";
                $reply = implode("\n", $lines);
            }
            $this->respond($reply, [], ['Phim đang chiếu', 'Đi 2 người hết bao nhiêu?', 'Mã giảm giá']);
        }

        // 6. Giá vé / Ghế đôi / Hạng thành viên
        if ($this->containsAny($q, ['gia ve', 'bao nhieu', 'ghe doi', 'ghe thuong', 'thanh vien', 'hang', 'c-friend', 'c-vip', 'c-diamond'])) {
            $lines = [
                "Bảng giá vé tại **CineX Parkcity Hà Nội** rất mềm luôn:",
                "• Người lớn / HSSV-U22-GV / Người cao tuổi (Ghế đơn): theo suất chiếu",
                "• Giá vé Thành viên (Ghế đơn): theo hạng thành viên",
                "• Ghế đôi (2 người): 2 lần giá người lớn + 10.000đ",
                "",
                "**Ưu đãi hạng thành viên:** xem bảng Membership hiện hành, ưu đãi tự động theo tổng chi tiêu đã thanh toán.",
            ];
            if (!empty($_SESSION['user'])) {
                $u = $_SESSION['user'];
                $lines[] = "Tài khoản của bạn đang là hạng **{$u['tier_name']}** (được giảm **{$u['discount_percent']}% vé**).";
            }
            $this->respond(implode("\n", $lines), [], ['Đi 2 người hết bao nhiêu?', 'Phim đang chiếu', 'Mã giảm giá']);
        }

        // 7. Địa chỉ rạp / Quy định
        if ($this->containsAny($q, ['dia chi', 'o dau', 'rap nao', 'lien he', 'cach dat ve', 'huong dan', 'giu ghe', 'quy dinh'])) {
            $cinema = $db->query("SELECT Name, Address FROM cinemas WHERE Status = 1 ORDER BY Cinema_ID ASC LIMIT 1")->fetch();
            $cName = $cinema['Name'] ?? 'CineX Parkcity Hà Nội';
            $cAddr = $cinema['Address'] ?? 'Tầng 3, TTTM The LINC, Khu đô thị ParkCity Hanoi, 165 Lê Trọng Tấn, Q. Hà Đông, Hà Nội';
            $this->respond(
                "**{$cName}** tọa lạc tại:\n• {$cAddr}\n• Sơ đồ ghế và ghế đôi phụ thuộc vào phòng chiếu được chọn.\n• Khi đặt vé online, hệ thống giữ ghế trong **05:00 phút** và ghế đơn trên cùng hàng cần chọn **liền nhau** bạn nhé!",
                [],
                ['Phim đang chiếu', 'Lịch chiếu hôm nay', 'Giá vé & Ghế đôi']
            );
        }

        // 8. Lịch chiếu hôm nay / ngày mai / buổi tối
        if ($this->containsAny($q, ['lich chieu', 'suat chieu', 'may gio', 'hom nay', 'ngay mai', 'buoi toi', 'sau 18', 'sau 19', 'sau 20'])) {
            $onlyToday = str_contains($q, 'hom nay');
            $onlyTomorrow = str_contains($q, 'ngay mai');
            $eveningOnly = $this->containsAny($q, ['buoi toi', 'toi nay', 'sau 18', 'sau 19', 'sau 20']);

            $filteredSt = array_values(array_filter($upcomingShowtimes, function ($s) use ($onlyToday, $onlyTomorrow, $eveningOnly) {
                if ($onlyToday && $s['d'] !== date('Y-m-d')) return false;
                if ($onlyTomorrow && $s['d'] !== date('Y-m-d', strtotime('+1 day'))) return false;
                if ($eveningOnly && $s['t'] < '18:00') return false;
                return true;
            }));

            if (empty($filteredSt)) {
                $nowShowing = array_values(array_filter($allMovies, fn($m) => $m['status'] === 'now_showing'));
                $cards = array_map(fn($m) => $this->toMovieCard($m), array_slice($nowShowing, 0, 3));
                $this->respond(
                    $onlyToday
                        ? "Hôm nay hiện không còn suất chiếu nào sắp tới nữa rồi. Bạn xem lịch chiếu các ngày tiếp theo ở các phim đang chiếu bên dưới nhé!"
                        : "Khung giờ bạn tìm hiện chưa có suất chiếu phù hợp. Bạn chọn thử ngày khác ở danh sách phim bên dưới nhé!",
                    $cards,
                    ['Phim đang chiếu', 'Phim sắp chiếu', 'Mã giảm giá']
                );
            }

            $grouped = [];
            $cardIds = [];
            foreach ($filteredSt as $r) {
                $grouped[$r['title']][] = date('d/m', strtotime($r['d'])) . ' ' . $r['t'] . ' (' . $r['room_name'] . ')';
                $cardIds[(int)$r['id']] = true;
            }
            $cards = [];
            foreach ($allMovies as $m) {
                if (isset($cardIds[(int)$m['id']])) {
                    $cards[] = $this->toMovieCard($m);
                }
            }
            $lines = ["Mình kiểm tra giúp bạn các suất chiếu sắp tới tại **CineX Parkcity Hà Nội**:"];
            foreach ($grouped as $mTitle => $slots) {
                $lines[] = "• **{$mTitle}**: " . implode(', ', array_slice($slots, 0, 4));
            }
            $this->respond(implode("\n", $lines), array_slice($cards, 0, 3), ['Đi 2 người hết bao nhiêu?', 'Combo bắp nước', 'Mã giảm giá']);
        }

        // 9a. Phim đang chiếu
        if ($wantsNowShowing) {
            $nowList = array_values(array_filter($allMovies, fn($m) => $m['status'] === 'now_showing'));
            if (empty($nowList)) {
                $this->respond('Hiện rạp chưa có phim nào đang chiếu. Bạn xem thử các phim sắp chiếu nhé!', [], ['Phim sắp chiếu', 'Mã giảm giá']);
            }
            $_SESSION['ai_last_movie_id'] = (int)$nowList[0]['id'];
            $shown = array_slice($nowList, 0, 6);
            $cards = array_map(fn($m) => $this->toMovieCard($m), $shown);
            $more = count($nowList) > count($shown)
                ? "\nMình hiển thị " . count($shown) . " phim đầu tiên, bạn xem đầy đủ ở mục **Phim đang chiếu** trên trang chủ nhé."
                : '';
            $this->respond(
                "**CineX Parkcity Hà Nội** hiện đang chiếu **" . count($nowList) . " bộ phim**. Bấm vào phim để đặt vé, hoặc hỏi mình *\"Nội dung phim này sao?\"* nhé!" . $more,
                $cards,
                ['Nội dung phim này sao?', 'Phim sắp chiếu', 'Lịch chiếu hôm nay', 'Mã giảm giá']
            );
        }

        // 9b. Phim sắp chiếu
        if ($wantsComing) {
            $coming = $this->comingSoonList($allMovies);
            if (empty($coming)) {
                $this->respond('Hiện rạp chưa cập nhật thêm phim sắp chiếu mới. Bạn xem thử các phim đang chiếu hot nhé!', [], ['Phim đang chiếu', 'Lịch chiếu hôm nay']);
            }
            $_SESSION['ai_last_movie_id'] = (int)$coming[0]['id'];
            $shown = array_slice($coming, 0, 6);
            $cards = array_map(fn($m) => $this->toMovieCard($m), $shown);
            $more = count($coming) > count($shown)
                ? "\nMình hiển thị " . count($shown) . " phim khởi chiếu sớm nhất, bạn xem đầy đủ ở mục **Phim sắp chiếu** trên trang chủ nhé."
                : '';
            $this->respond(
                "Sắp tới tại **CineX** có **" . count($coming) . " bộ phim** rất đáng mong chờ (xếp theo ngày khởi chiếu). Bấm vào từng phim để xem chi tiết & trailer nhé!" . $more,
                $cards,
                ['Nội dung phim này sao?', 'Phim đang chiếu', 'Mã giảm giá']
            );
        }

        // 10. Gợi ý phim theo tâm trạng / thể loại / gia đình / lời chào
        if ($this->containsAny($q, ['xin chao', 'hello', 'chao ', 'hi ', 'alo']) && mb_strlen($q) <= 18) {
            $this->respond(
                "Chào bạn! Hôm nay bạn muốn đi xem phim một mình, cùng người yêu hay cả gia đình? Nhắn gu phim bạn thích để mình gợi ý đúng phim hay nhất tại **CineX Parkcity Hà Nội** nhé!",
                [],
                ['Tối nay nên xem phim gì?', 'Phim đang chiếu', 'Phim sắp chiếu', 'Phim kinh dị', 'Lịch chiếu hôm nay', 'Mã giảm giá']
            );
        }

        $genreMap = [
            'kinh di' => 'kinh di', 'ma' => 'kinh di', 'so' => 'kinh di', 'giat gan' => 'kinh di',
            'hanh dong' => 'hanh dong', 'danh nhau' => 'hanh dong', 'sieu anh hung' => 'hanh dong',
            'hai' => 'hai', 'vui' => 'hai', 'buon' => 'hai',
            'tinh cam' => 'tinh cam', 'lang man' => 'tinh cam',
            'hoat hinh' => 'hoat hinh', 'tre em' => 'hoat hinh', 'gia dinh' => 'gia dinh',
            'khoa hoc' => 'khoa hoc', 'vien tuong' => 'vien tuong',
            'tam ly' => 'tam ly', 'phieu luu' => 'phieu luu',
        ];
        $genreTarget = '';
        foreach ($genreMap as $kw => $gVal) {
            if (str_contains($q, $kw)) {
                $genreTarget = $gVal;
                break;
            }
        }

        $kidFriendly = $this->containsAny($q, ['tre em', 'con nho', 'gia dinh', 'moi lua tuoi']);
        $nowShowing = array_values(array_filter($allMovies, fn($m) => $m['status'] === 'now_showing'));
        $picked = $nowShowing;
        $intro = "Nếu bạn đang phân vân chưa biết xem gì, dưới đây là các phim **đang chiếu hot nhất** tại **CineX Parkcity Hà Nội**:";

        if ($genreTarget !== '') {
            $byGenre = array_values(array_filter($allMovies, fn($m) => str_contains($this->normalize($m['genre_name']), $genreTarget)));
            if (!empty($byGenre)) {
                $picked = $byGenre;
                $intro = "Đúng gu bạn thích luôn! Mình lọc ra các phim phù hợp nhất tại rạp hiện tại:";
            }
        } elseif ($kidFriendly) {
            $byAge = array_values(array_filter($allMovies, fn($m) => in_array(strtoupper((string)$m['age_rating']), ['P', 'K'], true)));
            if (!empty($byAge)) {
                $picked = $byAge;
                $intro = "Đi cùng gia đình / trẻ nhỏ thì các phim phân loại **P / K** dưới đây là lựa chọn cực kỳ an toàn và vui nhộn:";
            }
        }

        if (!empty($picked)) {
            $_SESSION['ai_last_movie_id'] = (int)$picked[0]['id'];
            $cards = array_map(fn($m) => $this->toMovieCard($m), array_slice($picked, 0, 4));
            $this->respond(
                $intro . "\nBạn có thể bấm trực tiếp vào phim để đặt vé, hoặc hỏi mình *\"Nội dung phim này sao?\"* để mình kể chi tiết hơn nhé!",
                $cards,
                ['Nội dung phim này sao?', 'Lịch chiếu hôm nay', 'Đi 2 người hết bao nhiêu?', 'Mã giảm giá']
            );
        }

        $this->respond(
            "Mình nghe rồi nè, nhưng để tư vấn chuẩn nhất bạn thử hỏi mình kiểu như: *\"Tối nay xem phim gì?\"*, *\"Đi 2 người hết bao nhiêu?\"*, *\"Có mã giảm giá nào không?\"* hoặc gõ thẳng tên bộ phim bạn quan tâm nhé!",
            [],
            ['Tối nay nên xem phim gì?', 'Lịch chiếu hôm nay', 'Mã giảm giá', 'Đi 2 người hết bao nhiêu?']
        );
    }
}
