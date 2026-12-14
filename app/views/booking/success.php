<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<?php
  $st = $ticket['showtime'];
  $qrData = urlencode($ticket['booking_code'] . ' | ' . $st['movie_title'] . ' | ' . implode(',', $ticket['seats']));
?>

<section class="cinx-section">
  <div class="cinx-container" style="max-width: 720px;">
    <div class="eticket-card">
      <div class="eticket-head">
        <i class="fa-solid fa-circle-check"></i>
        <h1>ĐẶT VÉ THÀNH CÔNG!</h1>
        <p>Vui lòng đưa mã QR bên dưới cho nhân viên soát vé hoặc quét tại Kiosk rạp CineX.</p>
      </div>

      <div class="eticket-body">
        <div class="eticket-qr">
          <img src="https://api.qrserver.com/v1/create-qr-code/?size=170x170&data=<?= $qrData ?>" alt="QR Vé">
          <span class="eticket-code"><?= htmlspecialchars($ticket['booking_code']) ?></span>
        </div>

        <div class="eticket-info">
          <h2><?= htmlspecialchars($st['movie_title']) ?> (<?= htmlspecialchars($st['age_rating'] ?? 'P') ?>)</h2>
          <p><strong>Rạp:</strong> <?= htmlspecialchars($st['cinema_name']) ?></p>
          <p><strong>Phòng / Suất:</strong> <?= htmlspecialchars($st['room_name']) ?> &bull; <?= substr($st['start_time'], 0, 5) ?> (<?= date('d/m/Y', strtotime($st['show_date'])) ?>)</p>
          <p><strong>Ghế:</strong> <span style="color:var(--cinx-yellow); font-weight:800;"><?= htmlspecialchars(implode(', ', $ticket['seats'])) ?></span></p>
          <?php if (!empty($ticket['food_items'])): ?>
            <p><strong>Bắp nước:</strong>
              <?= htmlspecialchars(implode(', ', array_map(fn($f) => $f['qty'] . 'x ' . $f['name'], $ticket['food_items']))) ?>
            </p>
          <?php endif; ?>
          <p><strong>Thanh toán:</strong> <?= htmlspecialchars($ticket['payment_method']) ?> &bull; <strong style="color:var(--cinx-yellow);"><?= number_format((float)$ticket['final_amount'], 0, ',', '.') ?>đ</strong></p>
        </div>
      </div>

      <div class="eticket-foot">
        <a href="<?= BASE_URL ?>/home/index" class="btn-cinx-yellow">VỀ TRANG CHỦ</a>
        <?php if (!empty($_SESSION['user'])): ?>
          <a href="<?= BASE_URL ?>/auth/profile#tickets" class="btn-cinx-outline">XEM LỊCH SỬ VÉ</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
