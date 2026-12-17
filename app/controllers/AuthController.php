<?php
/**
 * AuthController - Đăng ký, Đăng nhập, Đăng xuất, Hồ sơ cá nhân & Bảo mật (MVC)
 */
class AuthController extends Controller
{
    public function login(): void
    {
        if ($this->isLoggedIn()) {
            $this->redirect('home/index');
        }

        $errors = [];
        $email = '';
        $redirectTo = trim((string)($_POST['redirect'] ?? ($_GET['redirect'] ?? ($_SESSION['redirect_after_login'] ?? ''))));
        if ($redirectTo !== '' && (!preg_match('/^[a-zA-Z0-9_\/-]+$/', $redirectTo) || str_starts_with($redirectTo, 'auth/'))) {
            $redirectTo = '';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Phiên làm việc không hợp lệ (CSRF). Vui lòng thử lại.';
            } else {
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';

                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Vui lòng nhập email hợp lệ.';
                }
                if ($password === '') {
                    $errors[] = 'Vui lòng nhập mật khẩu.';
                }

                if (empty($errors)) {
                    $userModel = $this->model('User');
                    if (!$userModel->isConnected()) {
                        $errors[] = 'Không thể kết nối cơ sở dữ liệu CineX. Hãy import file database/cinex.sql vào MySQL trước.';
                    } else {
                        $user = $userModel->findByEmail($email);
                        if (!$user || !password_verify($password, $user['password'])) {
                            $errors[] = 'Email hoặc mật khẩu không chính xác.';
                        } elseif (($user['status'] ?? 'active') !== 'active') {
                            $errors[] = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['user'] = [
                                'id'               => (int)$user['id'],
                                'full_name'        => $user['full_name'],
                                'email'            => $user['email'],
                                'phone'            => $user['phone'],
                                'role'             => $user['role'],
                                'session_version' => (int)$user['session_version'],
                                'tier_name'        => $user['tier_name'] ?? 'C-Friend',
                                'discount_percent' => (int)($user['discount_percent'] ?? 0),
                                'total_spending'   => (float)($user['total_spending'] ?? 0),
                            ];

                            unset($_SESSION['redirect_after_login']);
                            $this->setFlash('success', 'Đăng nhập thành công! Chào mừng ' . $user['full_name'] . ' quay lại CineX.');
                            if ($redirectTo !== '') {
                                $this->redirect($redirectTo);
                            }
                            if ($user['role'] === 'staff') { $this->redirect('operations/orders'); }
                            if ($user['role'] === 'admin') {
                                $this->redirect('admin/index');
                            }
                            $this->redirect('home/index');
                        }
                    }
                }
            }
        }

        $this->view('auth/login', [
            'pageTitle'  => 'Đăng nhập - CineX Cinema',
            'errors'     => $errors,
            'email'      => $email,
            'redirectTo' => $redirectTo,
            'csrfToken'  => $this->csrfToken(),
            'flash'      => $this->getFlash(),
        ]);
    }

    public function register(): void
    {
        if ($this->isLoggedIn()) {
            $this->redirect('home/index');
        }

        $errors = [];
        $old = [
            'full_name'  => '',
            'email'      => '',
            'phone'      => '',
            'birth_date' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Phiên làm việc không hợp lệ (CSRF). Vui lòng thử lại.';
            } else {
                $old['full_name']  = trim($_POST['full_name'] ?? '');
                $old['email']      = trim($_POST['email'] ?? '');
                $old['phone']      = trim($_POST['phone'] ?? '');
                $old['birth_date'] = trim($_POST['birth_date'] ?? '');
                $password          = $_POST['password'] ?? '';
                $confirm           = $_POST['confirm_password'] ?? '';

                if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) {
                    $errors[] = 'Họ và tên phải từ 2 đến 100 ký tự.';
                }
                if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
                    $errors[] = 'Địa chỉ email không hợp lệ.';
                }
                if ($old['phone'] === '' || !preg_match('/^0[0-9]{8,10}$/', $old['phone'])) {
                    $errors[] = 'Số điện thoại phải bắt đầu bằng số 0 và gồm 9-11 chữ số.';
                }
                if ($old['birth_date'] !== '') {
                    $bTs = strtotime($old['birth_date']);
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['birth_date']) || !$bTs || date('Y-m-d',$bTs)!==$old['birth_date'] || $bTs > time() || $bTs < strtotime('1920-01-01')) {
                        $errors[] = 'Ngày sinh không hợp lệ.';
                    }
                }
                if (strlen($password) < 6 || strlen($password) > 72) {
                    $errors[] = 'Mật khẩu phải từ 6 đến 72 ký tự.';
                }
                if ($password !== $confirm) {
                    $errors[] = 'Mật khẩu xác nhận không khớp.';
                }

                if (empty($errors)) {
                    $userModel = $this->model('User');
                    if (!$userModel->isConnected()) {
                        $errors[] = 'Chưa kết nối được database CineX. Vui lòng import database/cinex.sql vào phpMyAdmin/MySQL.';
                    } elseif ($userModel->findByEmail($old['email'])) {
                        $errors[] = 'Email này đã được đăng ký tài khoản.';
                    } else {
                        $newId = $userModel->create([
                            'full_name'       => $old['full_name'],
                            'email'           => $old['email'],
                            'password'        => $password,
                            'phone'           => $old['phone'],
                            'birth_date'      => $old['birth_date'],
                            'favorite_cinema' => !empty($_POST['favorite_cinema']) ? (int)$_POST['favorite_cinema'] : null,
                        ]);

                        if ($newId) {
                            $this->setFlash('success', 'Đăng ký thành viên C-Friend thành công! Hãy đăng nhập ngay.');
                            $this->redirect('auth/login');
                        } else {
                            $errors[] = 'Có lỗi xảy ra khi tạo tài khoản. Vui lòng thử lại.';
                        }
                    }
                }
            }
        }

        $cinemaModel = $this->model('Cinema');

        $this->view('auth/register', [
            'pageTitle' => 'Đăng ký thành viên C-Friend - CineX Cinema',
            'errors'    => $errors,
            'old'       => $old,
            'cinemas'   => $cinemaModel->getAll(),
            'csrfToken' => $this->csrfToken(),
            'flash'     => $this->getFlash(),
        ]);
    }

    public function profile(): void
    {
        $this->requireLogin();
        $userModel = $this->model('User');
        $user = $userModel->findById($_SESSION['user']['id']) ?? $_SESSION['user'];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Yêu cầu không hợp lệ (CSRF).';
            } else {
                $action = $_POST['action'] ?? 'update_profile';

                if ($action === 'update_profile') {
                    $fullName = trim($_POST['full_name'] ?? '');
                    $phone = trim($_POST['phone'] ?? '');
                    $birthDate = trim($_POST['birth_date'] ?? '');

                    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
                        $errors[] = 'Họ và tên phải từ 2 đến 100 ký tự.';
                    }
                    if ($phone !== '' && !preg_match('/^0[0-9]{8,10}$/', $phone)) {
                        $errors[] = 'Số điện thoại phải bắt đầu bằng số 0 và gồm 9-11 chữ số.';
                    }
                    if ($birthDate !== '') {
                        $bTs = strtotime($birthDate);
                        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate) || !$bTs || date('Y-m-d',$bTs)!==$birthDate || $bTs > time() || $bTs < strtotime('1920-01-01')) {
                            $errors[] = 'Ngày sinh không hợp lệ.';
                        }
                    }
                    if (empty($errors)) {
                        $ok = $userModel->updateProfile($_SESSION['user']['id'], [
                            'full_name'  => $fullName,
                            'phone'      => $phone,
                            'birth_date' => $birthDate,
                        ]);
                        if ($ok) {
                            $_SESSION['user']['full_name'] = $fullName;
                            $_SESSION['user']['phone'] = $phone;
                            $this->setFlash('success', 'Cập nhật thông tin cá nhân thành công.');
                            $this->redirect('auth/profile');
                        } else {
                            $errors[] = 'Không thể cập nhật thông tin.';
                        }
                    }
                } elseif ($action === 'change_password') {
                    $current = $_POST['current_password'] ?? '';
                    $newPass = $_POST['new_password'] ?? '';
                    $confirm = $_POST['confirm_password'] ?? '';

                    if ($current === '' || !password_verify($current, $user['password'])) {
                        $errors[] = 'Mật khẩu hiện tại không đúng.';
                    } elseif (strlen($newPass) < 6 || strlen($newPass) > 72) {
                        $errors[] = 'Mật khẩu mới phải từ 6 đến 72 ký tự.';
                    } elseif ($newPass === $current) {
                        $errors[] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
                    } elseif ($newPass !== $confirm) {
                        $errors[] = 'Xác nhận mật khẩu mới không khớp.';
                    } else {
                        $userModel->updatePassword($_SESSION['user']['id'], $newPass);
                        $_SESSION['user']['session_version']=(int)$_SESSION['user']['session_version']+1;
                        $this->setFlash('success', 'Đổi mật khẩu thành công!');
                        $this->redirect('auth/profile');
                    }
                }
            }
        }

        $db = Database::getConnection();
        $tiers = $db ? Pricing::tiers($db) : [];
        $bookings = [];
        if ($db) {
            $bStmt = $db->prepare(
                "SELECT b.Booking_ID AS id, b.Booking_code AS booking_code, b.Created_at AS booking_date,
                        b.Total_amount AS final_amount, b.Subtotal AS total_amount, b.Status AS status,
                        c.Name AS cinema_name, m.Title AS movie_title,
                        DATE(s.Start_time) AS show_date, TIME(s.Start_time) AS start_time,
                        GROUP_CONCAT(st.Seat_number ORDER BY st.Seat_number SEPARATOR ', ') AS booked_seats
                 FROM bookings b
                 INNER JOIN showtimes s ON b.Showtime_ID = s.Showtime_ID
                 INNER JOIN movies m ON s.Movie_ID = m.Movie_ID
                 INNER JOIN rooms r ON s.Room_ID = r.Room_ID
                 INNER JOIN cinemas c ON r.Cinema_ID = c.Cinema_ID
                 LEFT JOIN booking_details bd ON b.Booking_ID = bd.Booking_ID
                 LEFT JOIN seats st ON bd.Seat_ID = st.Seat_ID
                 WHERE b.User_ID = ?
                 GROUP BY b.Booking_ID
                 ORDER BY b.Created_at DESC, b.Booking_ID DESC
                 LIMIT 20"
            );
            $bStmt->execute([(int)$_SESSION['user']['id']]);
            $bookings = $bStmt->fetchAll();
        }
        $cinemaModel = $this->model('Cinema');

        $this->view('auth/profile', [
            'pageTitle' => 'Tài khoản của tôi - CineX Cinema',
            'user'      => $user,
            'tiers'     => $tiers,
            'bookings'  => $bookings,
            'cinemas'   => $cinemaModel->getAll(),
            'errors'    => $errors,
            'csrfToken' => $this->csrfToken(),
            'flash'     => $this->getFlash(),
        ]);
    }

    public function logout(): void
    {
        if($_SERVER['REQUEST_METHOD']!=='POST' || !$this->verifyCsrf($_POST['csrf_token']??null)) {http_response_code(403);echo 'Yêu cầu không hợp lệ.';return;}
        SessionGuard::clear(Database::getConnection());
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        session_start();
        $this->setFlash('success', 'Bạn đã đăng xuất khỏi hệ thống CineX.');
        $this->redirect('home/index');
    }
}
