<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<?php if (!$dbConnected): ?>
  <div class="cinx-container" style="margin-top: 16px;">
    <div class="alert-box" style="background: rgba(243, 234, 40, 0.12); border-color: rgba(243, 234, 40, 0.4); color: #fef08a;">
      <i class="fa-solid fa-database"></i>
      <strong>Chế độ xem trước giao diện:</strong> Chưa kết nối được MySQL database <code>CineX</code>. Hãy import file <code>database/cinex.sql</code> vào phpMyAdmin để kích hoạt đầy đủ Đăng ký / Đăng nhập.
    </div>
  </div>
<?php endif; ?>

<!-- 1. HERO BANNER SLIDER (Cinestar Style) -->
<section class="hero-section">
  <div class="cinx-container">
    <div class="hero-outer">
      <div class="hero-slider">
        <?php
          $heroSlides = $banners ?? [];
          foreach ($heroSlides as $idx => $slide):
            $imgRaw = $slide['image'] ?? '';
            $imgSrc = assetUrl($imgRaw);
            $linkHref = !empty($slide['link_url']) ? $slide['link_url'] : '#promotions';
        ?>
          <a href="<?= htmlspecialchars($linkHref) ?>" class="hero-slide <?= $idx === 0 ? 'active' : '' ?>">
            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($slide['title'] ?? '') ?>" class="hero-slide-img">
          </a>
        <?php endforeach; ?>
      </div>

      <button type="button" class="hero-arrow prev" id="heroPrev" aria-label="Slide trước">
        <i class="fa-solid fa-chevron-left"></i>
      </button>
      <button type="button" class="hero-arrow next" id="heroNext" aria-label="Slide tiếp">
        <i class="fa-solid fa-chevron-right"></i>
      </button>

      <div class="hero-dots">
        <?php foreach ($heroSlides as $idx => $_): ?>
          <button type="button" class="hero-dot <?= $idx === 0 ? 'active' : '' ?>" aria-label="Slide <?= $idx + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- 2. QUICK BOOKING BAR (Đặt vé nhanh nền trắng chuẩn Cinestar) -->
<section class="quick-booking-wrap" id="quick-booking">
  <div class="cinx-container">
    <form action="<?= BASE_URL ?>/home/index" method="GET" class="quick-booking-bar" id="quickBookingForm">
      <div class="qb-label">ĐẶT VÉ NHANH</div>

      <select class="qb-select" name="movie" id="qbMovie">
        <option value="">1. Chọn Phim</option>
        <?php foreach ($nowShowing as $m): ?>
          <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['title']) ?></option>
        <?php endforeach; ?>
      </select>

      <select class="qb-select" name="date" id="qbDate">
        <option value="">2. Chọn Ngày</option>
      </select>
      <select class="qb-select" name="showtime" id="qbShowtime">
        <option value="">3. Chọn Suất</option>
      </select>
      <script type="application/json" id="quickShowtimes"><?= json_encode($quickShowtimes ?? [],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?></script>
      <button type="button" class="btn-cinx-purple qb-submit" id="qbSubmitBtn" data-detail-base="<?= BASE_URL ?>/movie/detail/">ĐẶT NGAY</button>
    </form>
  </div>
</section>

<section class="cinx-container movie-filter-bar" aria-label="Lọc phim">
  <form class="movie-filter-panel" method="GET" action="<?= BASE_URL ?>/home/index#search-results">
    <label class="movie-filter-field">
      <span class="movie-filter-label">Tìm kiếm</span>
      <span class="movie-filter-control movie-filter-search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" name="q" placeholder="Tìm kiếm phim" value="<?= htmlspecialchars($keyword??'') ?>" autocomplete="off">
      </span>
    </label>
    <label class="movie-filter-field">
      <span class="movie-filter-label">Thể loại</span>
      <span class="movie-filter-control movie-filter-select">
        <select name="genre">
          <option value="">Tất cả thể loại</option>
          <?php foreach($genres as $g): ?>
            <option value="<?= (int)$g['id'] ?>" <?= ((int)$selectedGenre===(int)$g['id'])?'selected':'' ?>><?= htmlspecialchars($g['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </span>
    </label>
    <label class="movie-filter-field">
      <span class="movie-filter-label">Định dạng phim</span>
      <span class="movie-filter-control movie-filter-select">
        <select name="format">
          <option value="">Tất cả định dạng</option>
          <?php foreach($formats as $fmt): ?>
            <option value="<?= htmlspecialchars($fmt) ?>" <?= $selectedFormat===$fmt?'selected':'' ?>><?= htmlspecialchars($fmt) ?></option>
          <?php endforeach; ?>
        </select>
      </span>
    </label>
    <label class="movie-filter-field">
      <span class="movie-filter-label">Sắp xếp</span>
      <span class="movie-filter-control movie-filter-select">
        <select name="sort">
          <?php foreach([''=>'Sắp xếp mặc định','az'=>'Tên phim A–Z','za'=>'Tên phim Z–A','price_asc'=>'Giá tăng dần','price_desc'=>'Giá giảm dần','rating'=>'Đánh giá cao nhất'] as $key=>$label): ?>
            <option value="<?= htmlspecialchars($key) ?>" <?= $selectedSort===$key?'selected':'' ?>><?= htmlspecialchars($label) ?></option>
          <?php endforeach; ?>
        </select>
      </span>
    </label>
    <button type="submit" class="btn-cinx-yellow movie-filter-submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> LỌC PHIM</button>
  </form>
</section>
<?php if ($isFiltering): ?>
  <!-- KẾT QUẢ TÌM KIẾM -->
  <section class="cinx-section" id="search-results">
    <div class="cinx-container">
      <div class="section-header">
        <h2 class="section-title">KẾT QUẢ TÌM KIẾM (<?= count($searchResults) ?>)</h2>
        <a href="<?= BASE_URL ?>/home/index" class="btn-cinx-outline btn-sm">XÓA BỘ LỌC</a>
      </div>
      <?php if (empty($searchResults)): ?>
        <p style="color: var(--text-muted);">Không tìm thấy bộ phim nào phù hợp với bộ lọc của bạn.</p>
      <?php else: ?>
        <div class="movie-grid">
          <?php foreach ($searchResults as $movie): ?>
            <?php include __DIR__ . '/_movie_card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<!-- 4. PHIM ĐANG CHIẾU -->
<section class="cinx-section" id="now-showing">
  <div class="cinx-container">
    <div class="section-header">
      <h2 class="section-title">PHIM ĐANG CHIẾU</h2>
    </div>

    <div class="movie-carousel" data-carousel="now-showing">
      <button type="button" class="carousel-arrow prev" aria-label="Trang trước">
        <i class="fa-solid fa-chevron-left"></i>
      </button>

      <div class="movie-grid">
        <?php foreach ($nowShowing as $movie): ?>
          <?php include __DIR__ . '/_movie_card.php'; ?>
        <?php endforeach; ?>
      </div>

      <button type="button" class="carousel-arrow next" aria-label="Trang tiếp">
        <i class="fa-solid fa-chevron-right"></i>
      </button>

      <div class="carousel-dots"></div>
      <div class="carousel-more-wrap">
        <button type="button" class="btn-see-more">XEM THÊM</button>
      </div>
    </div>
  </div>
</section>

<section class="cinx-section" id="top-movies"><div class="cinx-container">
<div class="section-header"><h2 class="section-title">TOP 10 PHIM BÁN CHẠY</h2></div>
<?php if(empty($topMovies)): ?><div class="no-schedule-box">Chưa có phim bán vé thành công. Bảng xếp hạng sẽ tự động cập nhật sau khi có đơn.</div>
<?php else: ?><div class="top-movies-grid"><?php foreach($topMovies as $i=>$top): ?>
<a class="top-movie" href="<?= BASE_URL ?>/movie/detail/<?= (int)$top['id'] ?>"><img src="<?= htmlspecialchars(assetUrl($top['image'])) ?>" alt="<?= htmlspecialchars($top['title']) ?>" loading="lazy">
<span class="top-rank"><?= $i+1 ?></span><div><h3><?= htmlspecialchars($top['title']) ?></h3><p><?= (int)$top['sold'] ?> vé đã bán</p><strong><?= number_format((float)$top['revenue'],0,',','.') ?>đ doanh thu vé trước giảm giá</strong></div></a>
<?php endforeach; ?></div><?php endif; ?></div></section>
<!-- 5. PHIM SẮP CHIẾU -->
<section class="cinx-section" id="coming-soon">
  <div class="cinx-container">
    <div class="section-header">
      <h2 class="section-title">PHIM SẮP CHIẾU</h2>
    </div>

    <div class="movie-carousel" data-carousel="coming-soon">
      <button type="button" class="carousel-arrow prev" aria-label="Trang trước">
        <i class="fa-solid fa-chevron-left"></i>
      </button>

      <div class="movie-grid">
        <?php foreach ($comingSoon as $movie): ?>
          <?php include __DIR__ . '/_movie_card.php'; ?>
        <?php endforeach; ?>
      </div>

      <button type="button" class="carousel-arrow next" aria-label="Trang tiếp">
        <i class="fa-solid fa-chevron-right"></i>
      </button>

      <div class="carousel-dots"></div>
      <div class="carousel-more-wrap">
        <button type="button" class="btn-see-more">XEM THÊM</button>
      </div>
    </div>
  </div>
</section>

<!-- 6. KHUYẾN MÃI & ƯU ĐÃI (Carousel 3 banner Cinestar Style) -->
<section class="cinx-section" id="promotions">
  <div class="cinx-container">
    <div class="section-header section-header-left">
      <h2 class="section-title">KHUYẾN MÃI</h2>
    </div>

    <div class="promo-carousel" id="promoCarousel">
      <button type="button" class="carousel-arrow prev" id="promoPrev" aria-label="Khuyến mãi trước">
        <i class="fa-solid fa-chevron-left"></i>
      </button>

      <div class="promo-home-grid">
        <?php foreach ($promotions as $promo): ?>
          <a href="<?= BASE_URL ?>/promotion/index" class="promo-banner-card">
            <?php if (!empty($promo['image'])): ?>
              <img src="<?= htmlspecialchars(assetUrl($promo['image'])) ?>" alt="<?= htmlspecialchars($promo['title']) ?>" loading="lazy">
            <?php else: ?>
              <div class="promo-banner-fallback">
                <span class="promo-code">MÃ: <?= htmlspecialchars($promo['code'] ?? 'CINEX') ?></span>
                <h3><?= htmlspecialchars($promo['title']) ?></h3>
                <p><?= htmlspecialchars($promo['description'] ?? '') ?></p>
              </div>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>

      <button type="button" class="carousel-arrow next" id="promoNext" aria-label="Khuyến mãi tiếp">
        <i class="fa-solid fa-chevron-right"></i>
      </button>

      <div class="carousel-dots" id="promoDots"></div>
      <div class="carousel-more-wrap">
        <a href="<?= BASE_URL ?>/promotion/index" class="btn-cinx-yellow promo-all-btn">TẤT CẢ ƯU ĐÃI</a>
      </div>
    </div>
  </div>
</section>

<!-- 7. CHƯƠNG TRÌNH THÀNH VIÊN C'FRIEND / C'VIP -->
<section class="cinx-section" id="membership">
  <div class="cinx-container">
    <div class="section-header">
      <h2 class="section-title">CHƯƠNG TRÌNH THÀNH VIÊN</h2>
    </div>
    <div class="home-member-grid">
      <div class="home-member-card">
        <a href="<?= BASE_URL ?>/membership/index" class="hm-img-wrap">
          <img src="<?= BASE_URL ?>/public/images/membership/cfriend.jpg" alt="Thành viên C'Friend" loading="lazy">
        </a>
        <div class="hm-body">
          <h3>THÀNH VIÊN C'FRIEND</h3>
          <p>Thẻ C'Friend mang đến nhiều ưu đãi hấp dẫn: giá vé thành viên 45.000đ, giảm 10% bắp nước và quà sinh nhật miễn phí.</p>
          <a href="<?= BASE_URL ?>/membership/index" class="btn-cinx-yellow btn-sm">TÌM HIỂU NGAY</a>
        </div>
      </div>

      <div class="home-member-card">
        <a href="<?= BASE_URL ?>/membership/index" class="hm-img-wrap">
          <img src="<?= BASE_URL ?>/public/images/membership/cvip.jpg" alt="Thành viên C'VIP" loading="lazy">
        </a>
        <div class="hm-body">
          <h3>THÀNH VIÊN C'VIP</h3>
          <p>Thẻ VIP CineX dành riêng cho bạn những đặc quyền thượng lưu: giảm 15% bắp nước, 02 vé + 01 combo sinh nhật &amp; vé dự lễ ra mắt phim.</p>
          <a href="<?= BASE_URL ?>/membership/index" class="btn-cinx-yellow btn-sm">TÌM HIỂU NGAY</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- POPUP SỰ KIỆN KHI VÀO WEB -->
<div class="cinx-modal promo-popup-modal open" id="welcomePopup" aria-modal="true" role="dialog">
  <div class="modal-backdrop" id="welcomePopupBackdrop"></div>
  <div class="promo-popup-box">
    <button type="button" class="promo-popup-close" id="welcomePopupClose" aria-label="Đóng thông báo">&times;</button>
    <a href="#promotions" onclick="closeWelcomePopup()">
      <img src="<?= BASE_URL ?>/public/images/popup-event.jpg" alt="Sự kiện Hành trình 12 năm CineX Quốc Thanh" class="promo-popup-img">
    </a>
  </div>
</div>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
