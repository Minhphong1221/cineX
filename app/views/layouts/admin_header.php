<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'CineX Admin - Quản trị hệ thống') ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/public/images/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Josefin+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css?v=<?= @filemtime(ROOT_PATH . '/public/css/style.css') ?: time() ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/public/css/operations.css?v=<?= @filemtime(ROOT_PATH . '/public/css/operations.css') ?: time() ?>">
</head>
<body class="admin-body">
  <div class="admin-shell">
    <!-- SIDEBAR QUẢN TRỊ RIÊNG -->
    <aside class="admin-sidebar" id="adminSidebar">
      <div class="admin-brand">
        <img src="<?= BASE_URL ?>/public/images/logo.png" alt="CineX Admin" class="admin-brand-logo">
        <div>
          <strong>CINEX ADMIN</strong>
          <small>Hệ thống quản trị</small>
        </div>
      </div>

      <nav class="admin-nav">
        <?php if (($_SESSION['user']['role']??'')==='admin'): ?>
        <a href="<?= BASE_URL ?>/admin/index" class="admin-nav-item active">
          <i class="fa-solid fa-gauge-high"></i>
          <span>Tổng quan</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#revenue-panel" class="admin-nav-item">
          <i class="fa-solid fa-chart-line"></i>
          <span>Thu nhập &amp; Doanh thu</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#movies-panel" class="admin-nav-item">
          <i class="fa-solid fa-plus-circle"></i>
          <span>Thêm phim mới</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#movie-list-panel" class="admin-nav-item">
          <i class="fa-solid fa-clapperboard"></i>
          <span>Danh sách phim</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#users-panel" class="admin-nav-item">
          <i class="fa-solid fa-users-gear"></i>
          <span>Quản lý tài khoản</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#promotions-panel" class="admin-nav-item">
          <i class="fa-solid fa-tags"></i>
          <span>Quản lý khuyến mãi</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#products-panel" class="admin-nav-item">
          <i class="fa-solid fa-burger"></i>
          <span>Quản lý Bắp nước</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#membership-panel" class="admin-nav-item">
          <i class="fa-solid fa-id-card"></i>
          <span>Quản lý Vé thành viên</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/index#banners-panel" class="admin-nav-item">
          <i class="fa-solid fa-images"></i>
          <span>Quản lý Banner</span>
        </a>
        <a href="<?= BASE_URL ?>/operations/genres" class="admin-nav-item"><i class="fa-solid fa-list"></i><span>Thể loại phim</span></a>
        <a href="<?= BASE_URL ?>/operations/rooms" class="admin-nav-item"><i class="fa-solid fa-chair"></i><span>Phòng chiếu</span></a>
        <a href="<?= BASE_URL ?>/operations/showtimes" class="admin-nav-item"><i class="fa-solid fa-calendar"></i><span>Suất chiếu</span></a>
        <a href="<?= BASE_URL ?>/operations/staff" class="admin-nav-item"><i class="fa-solid fa-user-gear"></i><span>Phân quyền nhân viên</span></a>
        <a href="<?= BASE_URL ?>/operations/reviews" class="admin-nav-item"><i class="fa-solid fa-star"></i><span>Đánh giá phim</span></a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/operations/orders" class="admin-nav-item"><i class="fa-solid fa-receipt"></i><span>Quản lý đơn vé</span></a>
        <a href="<?= BASE_URL ?>/operations/checkin" class="admin-nav-item"><i class="fa-solid fa-qrcode"></i><span>Kiểm tra QR</span></a>
      </nav>

      <div class="admin-sidebar-foot">
        <a href="<?= BASE_URL ?>/home/index" class="admin-nav-item" target="_blank">
          <i class="fa-solid fa-arrow-up-right-from-square"></i>
          <span>Xem trang web</span>
        </a>
        <form method="POST" action="<?= BASE_URL ?>/auth/logout"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']??'') ?>"><button type="submit" class="admin-nav-item logout ops-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Đăng xuất</span></button></form>
      </div>
    </aside>

    <!-- NỘI DUNG CHÍNH ADMIN -->
    <div class="admin-main">
      <header class="admin-main-header">
        <div class="admin-header-left">
          <button type="button" class="admin-menu-btn" id="adminSidebarToggle" aria-label="Mở menu">
            <i class="fa-solid fa-bars"></i>
          </button>
          <div>
            <span class="admin-badge"><i class="fa-solid fa-shield-halved"></i> ADMIN PORTAL</span>
            <h1 class="admin-main-title"><?= htmlspecialchars($adminHeading ?? 'BẢNG ĐIỀU KHIỂN QUẢN TRỊ') ?></h1>
          </div>
        </div>

        <div class="admin-header-right">
          <a href="<?= BASE_URL ?>/home/index" class="btn-cinx-outline btn-sm" target="_blank">
            <i class="fa-solid fa-globe"></i> Trang chủ Web
          </a>
          <div class="admin-user-pill">
            <span class="user-avatar"><?= strtoupper(mb_substr($_SESSION['user']['full_name'] ?? 'A', 0, 1)) ?></span>
            <span><?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Admin') ?></span>
          </div>
        </div>
      </header>

      <?php if (!empty($flash)): ?>
        <div class="cinx-toast cinx-toast-<?= htmlspecialchars($flash['type']) ?>" id="flashToast">
          <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
          <span><?= htmlspecialchars($flash['message']) ?></span>
          <button type="button" onclick="this.parentElement.remove()">&times;</button>
        </div>
      <?php endif; ?>

      <div class="admin-content">
