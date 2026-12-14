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
            <img src="https://cinestar.com.vn/assets/images/ic-ticket.svg" alt="" class="btn-cta-icon"> ĐẶT VÉ NGAY
          </a>
          <a href="<?= BASE_URL ?>/home/index#promotions" class="btn-cinx-purple btn-sm">
            <img src="https://cinestar.com.vn/assets/images/ic-cor.svg" alt="" class="btn-cta-icon"> ĐẶT BẮP NƯỚC
          </a>
        </div>
      </div>

      <div class="header-right">
        <form action="<?= BASE_URL ?>/home/index" method="GET" class="header-search">
          <input type="text" name="q" value="<?= htmlspecialchars($keyword ?? '') ?>" placeholder="Tìm phim, rạp" autocomplete="off">
          <button type="submit" aria-label="Tìm kiếm"><i class="fa-solid fa-magnifying-glass"></i></button>
        </form>

        <?php if (!empty($_SESSION['user'])): ?>
          <?php $isAdminUser = (($_SESSION['user']['role'] ?? '') === 'admin'); ?>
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
              <?php else: ?>
                <div class="dropdown-header">
                  <span class="badge-tier"><?= htmlspecialchars($_SESSION['user']['tier_name'] ?? 'C-Friend') ?></span>
                  <span class="badge-role"><?= htmlspecialchars(strtoupper($_SESSION['user']['role'])) ?></span>
                </div>
                <a href="<?= BASE_URL ?>/auth/profile"><i class="fa-regular fa-user"></i> Thông tin cá nhân</a>
                <a href="<?= BASE_URL ?>/auth/profile#tickets"><i class="fa-solid fa-ticket"></i> Lịch sử đặt vé</a>
              <?php endif; ?>
              <div class="dropdown-divider"></div>
              <a href="<?= BASE_URL ?>/auth/logout" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Đăng xuất</a>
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

        <div class="lang-switcher" id="langSwitcher">
          <button type="button" class="lang-btn" id="langBtn" aria-label="Chọn ngôn ngữ">
            <span class="lang-flag" aria-hidden="true">★</span>
            <span class="lang-code">VN</span>
            <i class="fa-solid fa-caret-down"></i>
          </button>
          <div class="lang-dropdown" id="langDropdown">
            <button type="button" class="lang-option active" data-lang="VN">
              <span class="lang-flag">★</span> Tiếng Việt (VN)
            </button>
            <button type="button" class="lang-option" data-lang="EN">
              <span class="lang-flag lang-flag-en">EN</span> English (EN)
            </button>
          </div>
        </div>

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
          <li><a href="<?= BASE_URL ?>/home/index#membership">Tổ chức sự kiện</a></li>
          <li><a href="<?= BASE_URL ?>/home/index#coming-soon">Dịch vụ giải trí khác</a></li>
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
