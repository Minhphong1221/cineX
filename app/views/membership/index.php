<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<section class="membership-page-hero">
  <div class="cinx-container">
    <div class="mp-hero-inner">
      <span class="mp-kicker">C'MEMBER &bull; CINEX PARKCITY HÀ NỘI</span>
      <h1 class="mp-hero-title">ĐĂNG KÝ THÀNH VIÊN</h1>
      <p class="mp-hero-desc">
        Trở thành thành viên <strong>CineX</strong> để tận hưởng đặc quyền giá vé ưu đãi chỉ từ <strong>45.000đ</strong>,
        giảm giá bắp nước lên đến <strong>15%</strong>, tích điểm đổi quà và nhận vé miễn phí tuần sinh nhật!
      </p>
      <div class="mp-hero-actions">
        <?php if (!empty($_SESSION['user'])): ?>
          <a href="<?= BASE_URL ?>/auth/profile" class="btn-cinx-yellow">
            <i class="fa-solid fa-id-card"></i> XEM HẠNG THÀNH VIÊN CỦA TÔI
          </a>
        <?php else: ?>
          <a href="<?= BASE_URL ?>/auth/register" class="btn-cinx-yellow">
            <i class="fa-solid fa-user-plus"></i> ĐĂNG KÝ THÀNH VIÊN NGAY
          </a>
          <a href="<?= BASE_URL ?>/auth/login" class="btn-cinx-outline">ĐĂNG NHẬP</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="cinx-section membership-showcase-sec">
  <div class="cinx-container">
    <div class="section-header" style="margin-bottom: 42px;">
      <h2 class="section-title">CHƯƠNG TRÌNH THÀNH VIÊN</h2>
    </div>

    <?php if (empty($cards)): ?>
      <div class="no-schedule-box">
        <i class="fa-solid fa-id-card"></i>
        <span>CHƯƠNG TRÌNH THÀNH VIÊN ĐANG ĐƯỢC CẬP NHẬT</span>
      </div>
    <?php else: ?>
      <div class="mp-cards-stack">
        <?php foreach ($cards as $idx => $card): ?>
          <?php
            $isVip = str_contains(strtoupper($card['tier_code'] ?? ''), 'VIP') || $idx % 2 === 1;
            $benefits = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($card['benefits'] ?? '')))));
            $isReverse = ($idx % 2 === 1);
          ?>
          <article class="mp-tier-row <?= $isReverse ? 'is-reverse' : '' ?>">
            <!-- ẢNH THẺ / MOCKUP THẺ THÀNH VIÊN -->
            <div class="mp-tier-visual">
              <?php if (!empty($card['card_image'])): ?>
                <?php
                  $cImg = str_starts_with($card['card_image'], 'http')
                    ? $card['card_image']
                    : BASE_URL . $card['card_image'];
                ?>
                <img src="<?= htmlspecialchars($cImg) ?>" alt="<?= htmlspecialchars($card['name']) ?>" class="mp-card-photo">
              <?php else: ?>
                <div class="mp-card-mockup <?= $isVip ? 'is-vip' : 'is-friend' ?>">
                  <div class="mp-cm-top">
                    <span class="mp-cm-brand">CINEX CINEMA</span>
                    <span class="mp-cm-badge"><?= htmlspecialchars($card['tier_code']) ?></span>
                  </div>
                  <div class="mp-cm-chip"></div>
                  <div class="mp-cm-name"><?= htmlspecialchars($card['name']) ?></div>
                  <div class="mp-cm-bottom">
                    <span>VÉ THÀNH VIÊN: <strong><?= number_format((float)$card['ticket_price'], 0, ',', '.') ?>đ</strong></span>
                    <span>BẮP NƯỚC <strong>-<?= (int)$card['food_discount'] ?>%</strong></span>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <!-- THÔNG TIN QUYỀN LỢI -->
            <div class="mp-tier-content">
              <h3 class="mp-tier-title"><?= htmlspecialchars($card['name']) ?></h3>
              <?php if (!empty($card['subtitle'])): ?>
                <p class="mp-tier-sub"><?= htmlspecialchars($card['subtitle']) ?></p>
              <?php endif; ?>

              <div class="mp-tier-pills">
                <span class="mp-pill"><i class="fa-solid fa-ticket"></i> Vé thành viên: <strong><?= number_format((float)$card['ticket_price'], 0, ',', '.') ?> VNĐ</strong></span>
                <span class="mp-pill"><i class="fa-solid fa-cup-straw"></i> Giảm bắp nước: <strong><?= (int)$card['food_discount'] ?>%</strong></span>
                <?php if ((int)$card['min_points'] > 0): ?>
                  <span class="mp-pill"><i class="fa-solid fa-star"></i> Mốc nâng hạng: <strong><?= number_format((int)$card['min_points'], 0, ',', '.') ?> điểm</strong></span>
                <?php endif; ?>
              </div>

              <?php if (!empty($card['condition_text'])): ?>
                <div class="mp-block">
                  <h4>Cách thức đăng ký / Điều kiện</h4>
                  <p><?= nl2br(htmlspecialchars($card['condition_text'])) ?></p>
                </div>
              <?php endif; ?>

              <?php if (!empty($benefits)): ?>
                <div class="mp-block">
                  <h4>Quyền lợi thành viên</h4>
                  <ul class="mp-benefit-list">
                    <?php foreach ($benefits as $b): ?>
                      <li><i class="fa-solid fa-star"></i> <span><?= htmlspecialchars($b) ?></span></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <div style="margin-top: 22px;">
                <a href="<?= !empty($_SESSION['user']) ? (BASE_URL . '/auth/profile') : (BASE_URL . '/auth/register') ?>" class="btn-cinx-yellow">
                  <?= !empty($_SESSION['user']) ? 'XEM THẺ CỦA TÔI' : 'ĐĂNG KÝ NGAY' ?>
                </a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- HƯỚNG DẪN & QUY ĐỊNH THÀNH VIÊN -->
    <div class="mp-guide-grid">
      <div class="mp-guide-card">
        <i class="fa-solid fa-ticket-simple"></i>
        <h4>Đặt vé thành viên siêu hời</h4>
        <p>Chọn loại vé <strong>GIÁ VÉ THÀNH VIÊN (45.000đ)</strong> trực tiếp tại Bước 2 khi đặt vé phim online hoặc xuất trình tài khoản tại quầy.</p>
      </div>
      <div class="mp-guide-card">
        <i class="fa-solid fa-gift"></i>
        <h4>Quà tặng tuần sinh nhật</h4>
        <p>Tự động nhận vé xem phim 2D miễn phí và combo bắp nước hấp dẫn trong tuần sinh nhật (tính từ Thứ Hai đến Chủ Nhật).</p>
      </div>
      <div class="mp-guide-card">
        <i class="fa-solid fa-crown"></i>
        <h4>Tích điểm nâng hạng tự động</h4>
        <p>Mọi giao dịch đặt vé &amp; bắp nước đều được cộng dồn tự động để nâng hạng từ <strong>C'Friend</strong> lên <strong>C'VIP</strong>.</p>
      </div>
    </div>
  </div>
</section>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
