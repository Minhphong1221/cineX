<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'CineX Cinema - Hệ Thống Rạp Chiếu Phim') ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/public/images/logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Josefin+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css?v=<?= @filemtime(ROOT_PATH . '/public/css/style.css') ?: time() ?>">
</head>
<body>
  <!-- TOP HEADER (Cinestar Style) -->
  <header class="cinx-header">
    <div class="cinx-container header-inner">
      <div class="header-left">
        <a href="<?= BASE_URL ?>/home/index" class="cinx-logo">
          <img src="<?= BASE_URL ?>/public/images/logo.png" alt="CineX Cinema" class="cinx-logo-img">
        </a>

        <div class="header-cta-group">
          <a href="<?= BASE_URL ?>/home/index#now-showing" class="btn-cinx-yellow btn-sm">
            <i class="fa-solid fa-ticket"></i> ĐẶT VÉ NGAY
          </a>
        </div>
      </div>

      <div class="header-right">
        <form action="<?= BASE_URL ?>/home/index" method="GET" class="header-search">
          <input type="text" name="q" value="<?= htmlspecialchars($keyword ?? '') ?>" placeholder="Tìm kiếm phim" autocomplete="off">
          <button type="submit" aria-label="Tìm kiếm"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>

        <?php if (!empty($_SESSION['user'])): ?>
          <?php $isAdminUser = (($_SESSION['user']['role'] ?? '') === 'admin'); $isStaffUser = (($_SESSION['user']['role'] ?? '') === 'staff'); ?>
          <div class="user-menu">
            <button type="button" class="user-trigger" id="userMenuBtn">
              <span class="user-avatar"><?= strtoupper(mb_substr($_SESSION['user']['full_name'], 0, 1)) ?></span>
              <span class="user-info-mini">
                <strong><?= htmlspecialchars($_SESSION['user']['full_name']) ?></strong>
                <small><?= $isAdminUser ? 'ADMIN' : htmlspecialchars($_SESSION['user']['tier_name'] ?? 'C-Friend') ?></small>
              </span>
              <i class="fa-solid fa-chevron-down"></i>
            </button>
            <div class="user-dropdown" id="userDropdown">
              <?php if ($isAdminUser): ?>
                <a href="<?= BASE_URL ?>/admin/index">
                  <i class="fa-solid fa-gauge-high"></i> Chuyển sang trang Admin
                </a>
              <?php elseif ($isStaffUser): ?>
                <a href="<?= BASE_URL ?>/operations/orders"><i class="fa-solid fa-ticket"></i> Quản lý vé tại rạp</a>
              <?php else: ?>
                <div class="dropdown-header">
                  <span class="badge-tier"><?= htmlspecialchars($_SESSION['user']['tier_name'] ?? 'C-Friend') ?></span>
                  <span class="badge-role"><?= htmlspecialchars(strtoupper($_SESSION['user']['role'])) ?></span>
                </div>
                <a href="<?= BASE_URL ?>/auth/profile"><i class="fa-regular fa-user"></i> Thông tin cá nhân</a>
                <a href="<?= BASE_URL ?>/auth/profile#tickets"><i class="fa-solid fa-ticket"></i> Lịch sử đặt vé</a>
              <?php endif; ?>
              <div class="dropdown-divider"></div>
              <form method="POST" action="<?= BASE_URL ?>/auth/logout"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']??'') ?>"><button type="submit" class="logout-link" style="width:100%;text-align:left;border:0;background:transparent;color:inherit;padding:12px 16px;cursor:pointer;font:inherit"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</button></form>
            </div>
          </div>
        <?php else: ?>
          <div class="auth-nav">
            <a href="<?= BASE_URL ?>/auth/login" class="auth-link">
              <i class="fa-regular fa-circle-user"></i>
              <span>Đăng nhập</span>
            </a>
          </div>
        <?php endif; ?>

        <button class="mobile-toggle" id="mobileToggle" aria-label="Menu">
          <i class="fa-solid fa-bars"></i>
        </button>
      </div>
    </div>

    <!-- SUB NAVBAR (2 cụm Trái / Phải chuẩn Cinestar) -->
    <nav class="cinx-subnav" id="mainNav">
      <div class="cinx-container subnav-inner">
        <ul class="nav-links nav-left">
          <li>
            <a href="<?= BASE_URL ?>/home/index#now-showing">
              <i class="fa-regular fa-calendar-days"></i> Lịch chiếu
            </a>
          </li>
        </ul>

        <ul class="nav-links nav-right">
          <li><a href="<?= BASE_URL ?>/promotion/index">Khuyến mãi</a></li>
          <li><a href="<?= BASE_URL ?>/membership/index">Membership</a></li>
          <li><a href="<?= BASE_URL ?>/home/index#coming-soon">Phim sắp chiếu</a></li>
          <li><a href="<?= BASE_URL ?>/home/index#footer">Giới thiệu</a></li>
        </ul>
      </div>
    </nav>
  </header>

  <?php if (!empty($flash)): ?>
    <div class="cinx-toast cinx-toast-<?= htmlspecialchars($flash['type']) ?>" id="flashToast">
      <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
      <span><?= htmlspecialchars($flash['message']) ?></span>
      <button type="button" onclick="this.parentElement.remove()">&times;</button>
    </div>
  <?php endif; ?>

  <main class="cinx-main">
