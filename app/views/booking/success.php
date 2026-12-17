<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<?php
  // Cùng một mẫu vé cho trang đặt thành công và chức năng xem lại vé.
  $st = $ticket['showtime'];
  $qrData = 'CINEX|TICKET|' . $ticket['booking_code'];
  $seats = $ticket['seats'] ?? [];
  $individualTickets = $ticket['individual_tickets'] ?? [];
  $people = array_sum(array_column($individualTickets,'capacity'));
  $usedCount = (int)($ticket['used_count'] ?? 0);
  $escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  $money = static fn($value) => number_format((float)$value, 0, ',', '.') . 'đ';
  $hasBreakdown = isset($ticket['total_amount'], $ticket['discount_amount']);
  $customerName = trim((string)($ticket['customer_name'] ?? ''));
?>

<section class="cinx-section ticket-print-section">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/ticket.css?v=<?= @filemtime(ROOT_PATH . '/public/css/ticket.css') ?: time() ?>">
  <div class="cinx-container cx-ticket-container">
    <article class="cx-ticket" aria-label="Vé điện tử CineX">
      <header class="cx-ticket-brand">
        <img src="<?= BASE_URL ?>/public/images/logo.png" alt="CineX Cinema" class="cx-ticket-logo" loading="eager">
        <div class="cx-ticket-brand-label">VÉ ĐIỆN TỬ<span>CINEX CINEMA</span></div>
      </header>

      <div class="cx-ticket-heading">
        <span class="cx-ticket-status"><span aria-hidden="true">✓</span> <?= $usedCount ? $usedCount.'/'.count($seats).' vé đã sử dụng' : 'Đã xác nhận' ?></span>
        <h1>ĐẶT VÉ THÀNH CÔNG!</h1>
        <p>Cảm ơn bạn đã lựa chọn CineX.</p>
      </div>

      <div class="cx-ticket-body">
        <div class="cx-ticket-pass">
          <div id="ticketQR" class="cx-ticket-qr" data-code="<?= $escape($qrData) ?>" aria-label="Mã QR chung của đơn đặt vé"></div>
          <p class="cx-ticket-caption">Mã đặt vé</p>
          <p class="cx-ticket-code"><?= $escape($ticket['booking_code']) ?></p>
          <p class="cx-ticket-scan">QR chung của đơn · kiểm tra các vé còn lại</p>
        </div>
        <div class="cx-ticket-info">
          <div class="cx-ticket-movie">
            <h2><?= $escape($st['movie_title']) ?></h2>
            <?php if (!empty($st['age_rating'])): ?>
              <span class="cx-ticket-rating"><?= $escape($st['age_rating']) ?></span>
            <?php endif; ?>
          </div>
          <dl class="cx-ticket-details">
            <div class="cx-ticket-wide"><dt>Rạp chiếu</dt><dd><?= $escape($st['cinema_name']) ?></dd></div>
            <div><dt>Phòng chiếu</dt><dd><?= $escape($st['room_name']) ?></dd></div>
            <div><dt>Suất chiếu</dt><dd><time datetime="<?= $escape($st['show_date'] . 'T' . substr($st['start_time'], 0, 5)) ?>"><?= $escape(substr($st['start_time'], 0, 5)) ?> · <?= $escape(date('d/m/Y', strtotime($st['show_date']))) ?></time></dd></div>
            <div class="cx-ticket-wide"><dt>Ghế đã đặt (<?= count($seats) ?> vị trí · <?= $people ?> người)</dt><dd class="cx-ticket-seats"><?php foreach ($seats as $seat): ?><span><?= $escape($seat) ?></span><?php endforeach; ?></dd></div>
            <?php if ($customerName !== ''): ?>
              <div class="cx-ticket-wide"><dt>Người đặt vé</dt><dd><?= $escape($customerName) ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($ticket['food_items'])): ?>
              <div class="cx-ticket-wide"><dt>Bắp nước</dt><dd><?= $escape(implode(', ', array_map(static fn($f) => $f['qty'] . 'x ' . $f['name'], $ticket['food_items']))) ?></dd></div>
            <?php endif; ?>
          </dl>
        </div>
      </div>

      <div class="cx-ticket-payment">
        <div class="cx-ticket-payment-meta">
          <h3>THANH TOÁN</h3>
          <p><span class="cx-ticket-method"><?= $escape($ticket['payment_method']) ?></span> · Giả lập</p>
          <?php if ($hasBreakdown): ?>
            <dl class="cx-ticket-breakdown">
              <div><dt>Tạm tính</dt><dd><?= $money($ticket['total_amount']) ?></dd></div>
              <div><dt>Giảm giá</dt><dd>−<?= $money($ticket['discount_amount']) ?></dd></div>
            </dl>
          <?php endif; ?>
        </div>
        <div class="cx-ticket-total">
          <span>Tổng thanh toán</span>
          <strong><?= $money($ticket['final_amount']) ?></strong>
        </div>
      </div>

      <footer class="cx-ticket-notes">
        <h3>LƯU Ý KHI ĐẾN RẠP</h3>
        <ul>
          <li>Nên có mặt trước giờ chiếu 15 phút để làm thủ tục.</li>
          <li>Lưu vé hoặc mã QR, kiểm tra đúng rạp, phòng và suất chiếu.</li>
          <li>Vui lòng tuân thủ phân loại độ tuổi của phim.</li>
        </ul>
        <p class="cx-ticket-demo">Vé phục vụ dự án CineX; giao dịch mô phỏng, không phát sinh tiền thật.</p>
      </footer>
    </article>


    <div class="eticket-foot">
      <button type="button" class="btn-cinx-yellow" id="printTicket"><i class="fa-solid fa-print"></i> IN / LƯU PDF ĐƠN</button>
      <?php if ($individualTickets): ?><button type="button" class="btn-cinx-outline" id="toggleIndividual" aria-expanded="false" aria-controls="individualTickets">XEM VÉ RIÊNG LẺ (<?= count($individualTickets) ?>)</button><?php endif; ?>
      <a href="<?= BASE_URL ?>/home/index" class="btn-cinx-yellow">VỀ TRANG CHỦ</a>
      <?php if (!empty($_SESSION['user'])): ?>
        <a href="<?= BASE_URL ?>/auth/profile#tickets" class="btn-cinx-outline">XEM LỊCH SỬ VÉ</a>
      <?php endif; ?>
    </div>
    <?php if ($individualTickets): ?>
      <section class="cx-individual-section" id="individualTickets" hidden aria-label="Các vé riêng lẻ">
        <div class="cx-individual-heading">
          <div><h2>VÉ RIÊNG LẺ (<?= count($individualTickets) ?>)</h2><p>Mỗi vị trí ghế có một QR riêng. Ghế đôi dành cho 2 người và được xác nhận cùng lúc.</p></div>
          <button type="button" class="btn-cinx-yellow" id="printAllIndividual">IN TẤT CẢ VÉ RIÊNG</button>
        </div>
        <div class="cx-individual-grid">
          <?php foreach ($individualTickets as $i=>$seatTicket):
            $status = $seatTicket['status'] ?? 'missing';
            $statusText = ['valid'=>'Chưa sử dụng','used'=>'Đã sử dụng','void'=>'Vô hiệu'][$status] ?? 'Chưa có mã vé';
          ?>
            <article class="cx-individual-card" id="individual-<?= (int)$i ?>">
              <div class="cx-individual-brand"><img src="<?= BASE_URL ?>/public/images/logo.png" alt="CineX" loading="eager"><span>VÉ XEM PHIM</span></div>
              <div class="cx-individual-content">
                <div class="cx-individual-top"><strong class="cx-individual-seat"><?= $escape($seatTicket['seat']) ?></strong><span class="cx-individual-badge <?= $status==='valid'?'is-valid':'is-inactive' ?>"><?= $escape($statusText) ?></span></div>
                <p class="cx-individual-capacity"><?= $seatTicket['capacity']===2?'Ghế đôi · 2 người':'Ghế đơn · 1 người' ?></p>
                <h3><?= $escape($st['movie_title']) ?> <?= !empty($st['age_rating'])?'('.$escape($st['age_rating']).')':'' ?></h3>
                <p><?= $escape($st['cinema_name']) ?> · <?= $escape($st['room_name']) ?></p>
                <p><strong><?= $escape(substr($st['start_time'],0,5)) ?> · <?= $escape(date('d/m/Y',strtotime($st['show_date']))) ?></strong></p>
                <?php if (!empty($seatTicket['code']) && in_array($status,['valid','used'],true)): ?>
                  <div class="cx-individual-qr cx-ticket-qr" data-code="<?= $escape('CINEX|SEAT|'.$seatTicket['code']) ?>" aria-label="QR riêng ghế <?= $escape($seatTicket['seat']) ?>"></div>
                  <p class="cx-ticket-caption">Mã vé riêng</p>
                  <p class="cx-ticket-code"><?= $escape($seatTicket['code']) ?></p>
                <?php else: ?><p>Liên hệ nhân viên rạp để kiểm tra vé.</p><?php endif; ?>
                <p class="cx-individual-foot">Đơn: <?= $escape($ticket['booking_code']) ?><br>Vé CineX · Thanh toán mô phỏng</p>
                <button class="cx-print-single" type="button" data-print-ticket="individual-<?= (int)$i ?>">IN / LƯU PDF VÉ NÀY</button>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
</section>

<script src="<?= BASE_URL ?>/public/js/vendor/qrcode.min.js"></script>
<script src="<?= BASE_URL ?>/public/js/ticket.js?v=<?= @filemtime(ROOT_PATH.'/public/js/ticket.js') ?: time() ?>"></script>
<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
