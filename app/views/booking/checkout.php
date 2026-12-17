<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<?php
  $st = $pending['showtime'];
  $userInfo = $_SESSION['user'] ?? [];
  $tierDiscountPct = (int)($userInfo['discount_percent'] ?? 0);
  $subtotalAmt = (float)($pending['total_amount'] ?? 0);
  $initialDiscount = (int)$initialQuote['discount'];
  $initialGrand = (int)$initialQuote['total'];

  $ageCode = strtoupper(trim($st['age_rating'] ?? 'NR'));
  $ageDescMap = [
    'P'   => 'Phim dành cho khán giả mọi lứa tuổi',
    'K'   => 'Phim dành cho khán giả dưới 13 tuổi với điều kiện xem cùng cha, mẹ hoặc người giám hộ',
    'T13' => 'Phim dành cho khán giả từ đủ 13 tuổi trở lên (13+)',
    'T16' => 'Phim dành cho khán giả từ đủ 16 tuổi trở lên (16+)',
    'T18' => 'Phim dành cho khán giả từ đủ 18 tuổi trở lên (18+)',
  ];
  $ageDesc = $ageDescMap[$ageCode] ?? ('Phim phân loại độ tuổi ' . $ageCode);

  $weekdaysVi = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
  $showTs = strtotime($st['show_date']);
  $showTimeFormatted = substr($st['start_time'], 0, 5) . ' ' . $weekdaysVi[(int)date('w', $showTs)] . ' ' . date('d/m/Y', $showTs);

  // Tách số phòng gọn như mẫu (VD: "Rạp 01" -> "01")
  $roomDisplay = trim((string)($st['room_name'] ?? '01'));
  if (preg_match('/(\d+)/', $roomDisplay, $rmMatch)) {
    $roomDisplay = str_pad($rmMatch[1], 2, '0', STR_PAD_LEFT);
  }

  $totalTicketCount = 0;
  $ticketTypeNames = [];
  foreach (($pending['ticket_items'] ?? []) as $ti) {
    $totalTicketCount += (int)$ti['qty'];
    $cleanLbl = preg_replace('/\s*\([^)]*\)/', '', (string)$ti['label']);
    $ticketTypeNames[] = mb_convert_case(mb_strtolower(trim($cleanLbl), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
  }
  $ticketTypeNames = array_values(array_unique($ticketTypeNames));

  $hasCouple = false;
  $hasSingle = false;
  foreach (($pending['ticket_items'] ?? []) as $ti) {
    if ((int)$ti['qty'] <= 0) continue;
    if ($ti['key'] === 'couple') $hasCouple = true;
    else $hasSingle = true;
  }
  $seatTypeLabel = ($hasSingle && $hasCouple) ? 'Ghế Thường, Ghế Đôi' : ($hasCouple ? 'Ghế Đôi' : 'Ghế Thường');
?>

<section class="cinx-section checkout-page">
  <div class="cinx-container checkout-cinestar-wrap">
    <h1 class="checkout-main-title">TRANG THANH TOÁN</h1>

    <!-- 3 BƯỚC THANH TOÁN -->
    <div class="checkout-stepper" id="checkoutStepper">
      <div class="cs-step active" data-step="1">
        <span class="cs-step-num">1</span>
        <span class="cs-step-label">THÔNG TIN KHÁCH HÀNG</span>
      </div>
      <div class="cs-step-line"></div>
      <div class="cs-step" data-step="2">
        <span class="cs-step-num">2</span>
        <span class="cs-step-label">THANH TOÁN</span>
      </div>
      <div class="cs-step-line"></div>
      <div class="cs-step" data-step="3">
        <span class="cs-step-num">3</span>
        <span class="cs-step-label">THÔNG TIN VÉ PHIM</span>
      </div>
    </div>

    <form action="<?= BASE_URL ?>/booking/confirm" method="POST" class="checkout-grid" id="checkoutForm">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

      <!-- CỘT TRÁI: BƯỚC 1 (THÔNG TIN KHÁCH HÀNG) -> BƯỚC 2 (THANH TOÁN) -->
      <div class="checkout-left">
        <!-- BƯỚC 1 -->
        <div class="checkout-step-panel" id="checkoutStep1">
          <div class="ck-field">
            <label for="cName">Họ và tên <span class="req-star">*</span></label>
            <input type="text" id="cName" name="customer_name" class="ck-white-input"
                   value="<?= htmlspecialchars($userInfo['full_name'] ?? '') ?>" placeholder="Họ và tên" required>
          </div>

          <div class="ck-field">
            <label for="cPhone">Số điện thoại <span class="req-star">*</span></label>
            <input type="tel" id="cPhone" name="customer_phone" class="ck-white-input"
                   value="<?= htmlspecialchars($userInfo['phone'] ?? '') ?>" placeholder="Số điện thoại" required>
          </div>

          <div class="ck-field">
            <label for="cEmail">Email <span class="req-star">*</span></label>
            <input type="email" id="cEmail" name="customer_email" class="ck-white-input"
                   value="<?= htmlspecialchars($userInfo['email'] ?? '') ?>" placeholder="Email" required>
          </div>

          <div class="ck-checks">
            <label class="ck-check-row">
              <input type="checkbox" id="ckAgeConfirm" name="age_confirm" value="1" required>
              <span>Đảm bảo mua vé đúng số tuổi quy định.</span>
            </label>
            <label class="ck-check-row">
              <input type="checkbox" id="ckTermsConfirm" name="terms_confirm" value="1" required>
              <span>Đồng ý với <a href="<?= BASE_URL ?>/home/index#promotions" target="_blank" class="ck-terms-link">điều khoản của CineX.</a></span>
            </label>
          </div>

          <div id="ckStep1Error" class="field-error-msg" style="margin-bottom:12px; display:none;"></div>

          <button type="button" class="btn-cinx-yellow ck-next-btn" id="ckContinueBtn">
            TIẾP TỤC
          </button>
        </div>

        <!-- BƯỚC 2: CHỌN PHƯƠNG THỨC THANH TOÁN & MÃ GIẢM GIÁ (CHUẨN CINESTAR) -->
        <div class="checkout-step-panel" id="checkoutStep2" style="display:none;">
          <div class="ck-pay-list" id="ckPayList">
            <label class="ck-pay-card">
              <input type="radio" name="payment_method" value="MoMo" class="ck-pay-radio">
              <span class="ck-pay-icon ck-icon-momo">mo<br>mo</span>
              <span class="ck-pay-text">Thanh toán qua MoMo (giả lập)</span>
            </label>

          </div>

          <div class="ck-step2-divider"></div>

          <div class="ck-promo-banner" id="ckPromoToggle" role="button" tabindex="0">
            <span class="ck-promo-icon"><i class="fa-solid fa-percent"></i></span>
            <div class="ck-promo-copy">
              <strong>Chọn hoặc nhập mã giảm giá</strong>
              <small id="ckPromoSub">
                <?= $tierDiscountPct > 0
                  ? ('Bạn đang có ưu đãi thành viên ' . htmlspecialchars($userInfo['tier_name'] ?? 'C-Friend') . ' (-' . $tierDiscountPct . '%)')
                  : 'Bạn đang có mã giảm giá' ?>
              </small>
            </div>
          </div>

          <div class="ck-promo-drawer" id="ckPromoDrawer" style="display:none;">
            <div style="display:flex; gap:10px;">
              <input type="text" id="promoCodeInput" class="ck-white-input" placeholder="Nhập mã ưu đãi (VD: PROMO1)" style="height:44px;">
              <button type="button" class="btn-cinx-yellow btn-sm" id="applyPromoBtn" style="white-space:nowrap; padding:0 20px;">ÁP DỤNG</button>
            </div>
            <?php if (!empty($availableVouchers)): ?>
              <div style="margin-top:10px; display:flex; flex-wrap:wrap; gap:8px;">
                <?php foreach ($availableVouchers as $av): ?>
                  <button type="button" class="ai-chip ck-voucher-pick" data-code="<?= htmlspecialchars($av['code']) ?>"
                          onclick="document.getElementById('promoCodeInput').value=this.dataset.code; document.getElementById('applyPromoBtn').click();">
                    <?= htmlspecialchars($av['code']) ?> (<?= $av['discount_type'] === 'fixed' ? number_format((float)$av['discount_value'],0,',','.').'đ' : (int)$av['discount_value'].'%' ?>)
                  </button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <p id="promoFeedback" style="font-size:0.82rem; margin-top:8px; color:var(--text-muted);"></p>
          </div>

          <input type="hidden" name="promo_code" id="appliedPromo" value="">
          <input type="hidden" name="quoted_amount" id="quotedAmount" value="<?= (int)$initialGrand ?>">
          <input type="hidden" name="payment_confirmed" id="paymentConfirmed" value="0">
          <div id="momoDemo" class="momo-demo" hidden>
            <span class="momo-demo-label">MoMo • THỬ NGHIỆM</span>
            <p>Số tiền thanh toán</p><strong id="momoAmount"><?= number_format($initialGrand,0,',','.') ?>đ</strong>
            <div id="momoQR" class="local-qr" aria-label="QR mô phỏng"></div>
            <p>Mã đơn: <strong><?= htmlspecialchars($pending['booking_code']) ?></strong></p>
            <small>QR mô phỏng có số tiền và mã đơn. Không quét để chuyển tiền thật.</small>
          </div>
          <div class="ck-step2-actions">
            <button type="button" class="btn-cinx-yellow ck-back-btn" id="ckBackBtn">
              QUAY LẠI
            </button>
            <button type="submit" class="ck-submit-btn" id="ckPaySubmitBtn" disabled>
              ĐÃ THANH TOÁN
            </button>
          </div>
        </div>
      </div>

      <!-- CỘT PHẢI: THẺ XANH THÔNG TIN VÉ CHUẨN CINESTAR -->
      <div class="checkout-right">
        <div class="checkout-blue-card">
          <div class="cb-top-row">
            <h2 class="cb-movie-title"><?= htmlspecialchars($st['movie_title']) ?> (<?= htmlspecialchars($ageCode) ?>)</h2>
            <div class="cb-timer-wrap">
              <span class="cb-timer-label">THỜI GIAN GIỮ VÉ:</span>
              <span class="cb-timer-badge" id="checkoutTimer" data-seconds="<?= (int)$remainingSeconds ?>">05:00</span>
            </div>
          </div>

          <p class="cb-age-note"><?= htmlspecialchars($ageDesc) ?></p>

          <div class="cb-cinema-block">
            <div class="cb-cinema-name"><?= htmlspecialchars($st['cinema_name']) ?></div>
            <div class="cb-cinema-addr"><?= htmlspecialchars($st['cinema_address'] ?? '') ?></div>
          </div>

          <div class="cb-info-block">
            <div class="cb-label">Thời gian</div>
            <div class="cb-value"><?= htmlspecialchars($showTimeFormatted) ?></div>
          </div>

          <div class="cb-meta-grid-3">
            <div>
              <div class="cb-label">Phòng chiếu</div>
              <div class="cb-value"><?= htmlspecialchars($roomDisplay) ?></div>
            </div>
            <div>
              <div class="cb-label">Số vé</div>
              <div class="cb-value"><?= (int)$totalTicketCount ?></div>
            </div>
            <div>
              <div class="cb-label">Loại vé</div>
              <div class="cb-value"><?= htmlspecialchars(implode(', ', $ticketTypeNames) ?: 'Người Lớn') ?></div>
            </div>
          </div>

          <div class="cb-meta-grid-2">
            <div>
              <div class="cb-label">Loại ghế</div>
              <div class="cb-value"><?= htmlspecialchars($seatTypeLabel) ?></div>
            </div>
            <div>
              <div class="cb-label">Số ghế</div>
              <div class="cb-value"><?= htmlspecialchars(implode(', ', $pending['seats'])) ?></div>
            </div>
          </div>

          <div class="cb-info-block">
            <div class="cb-label">Bắp nước</div>
            <?php if (!empty($pending['food_items'])): ?>
              <?php foreach ($pending['food_items'] as $fi): ?>
                <div class="cb-food-row">
                  <span><?= (int)$fi['qty'] ?>x <?= htmlspecialchars($fi['name']) ?></span>
                  <span><?= number_format((float)$fi['total'], 0, ',', ',') ?>VNĐ</span>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="cb-value" style="font-weight:500; opacity:0.85;">—</div>
            <?php endif; ?>
          </div>

          <span id="csSubtotal" data-amount="<?= $subtotalAmt ?>" style="display:none;"><?= number_format($subtotalAmt, 0, ',', '.') ?>đ</span>
          <?php if ($initialDiscount > 0): ?>
            <div class="cb-discount-row">
              <span>Giảm giá ưu đãi</span>
              <strong id="csDiscount" data-tier-pct="<?= $tierDiscountPct ?>">-<?= number_format($initialDiscount, 0, ',', ',') ?>VND</strong>
            </div>
          <?php else: ?>
            <div class="cb-discount-row" id="csDiscountWrap" style="display:none;">
              <span>Giảm giá ưu đãi</span>
              <strong id="csDiscount" data-tier-pct="0">0VND</strong>
            </div>
          <?php endif; ?>

          <div class="cb-dashed-divider"></div>

          <div class="cb-total-row">
            <span class="cb-total-label">SỐ TIỀN CẦN THANH TOÁN</span>
            <strong class="cb-total-amount" id="csGrandTotal"><?= number_format($initialGrand, 0, ',', ',') ?>VND</strong>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>

<script src="<?= BASE_URL ?>/public/js/vendor/qrcode.min.js"></script>
<script>
  window.CINEX_CHECKOUT_CONFIG = <?= json_encode(['applyPromoUrl'=>BASE_URL.'/booking/applyPromo','orderCode'=>$pending['booking_code'],'expiresAt'=>$pending['expires_at']],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

  document.addEventListener('DOMContentLoaded', function () {
    var step1 = document.getElementById('checkoutStep1');
    var step2 = document.getElementById('checkoutStep2');
    var contBtn = document.getElementById('ckContinueBtn');
    var backBtn = document.getElementById('ckBackBtn');
    var errBox = document.getElementById('ckStep1Error');
    var steps = document.querySelectorAll('#checkoutStepper .cs-step');

    function setActiveStep(num) {
      steps.forEach(function (el) {
        el.classList.toggle('active', Number(el.dataset.step) <= num);
      });
    }

    if (contBtn && step1 && step2) {
      contBtn.addEventListener('click', function () {
        var name = (document.getElementById('cName').value || '').trim();
        var phone = (document.getElementById('cPhone').value || '').trim();
        var email = (document.getElementById('cEmail').value || '').trim();
        var ageOk = document.getElementById('ckAgeConfirm').checked;
        var termsOk = document.getElementById('ckTermsConfirm').checked;
        var msg = '';

        if (name.length < 2) {
          msg = 'Vui lòng nhập họ và tên hợp lệ (tối thiểu 2 ký tự).';
        } else if (!/^0[0-9]{8,10}$/.test(phone)) {
          msg = 'Số điện thoại phải bắt đầu bằng số 0 và gồm 9-11 chữ số.';
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
          msg = 'Vui lòng nhập địa chỉ email hợp lệ.';
        } else if (!ageOk) {
          msg = 'Vui lòng xác nhận đảm bảo mua vé đúng độ tuổi quy định.';
        } else if (!termsOk) {
          msg = 'Vui lòng đồng ý với điều khoản của CineX.';
        }

        if (msg) {
          errBox.textContent = msg;
          errBox.style.display = 'block';
          return;
        }
        errBox.style.display = 'none';
        step1.style.display = 'none';
        step2.style.display = 'block';
        setActiveStep(2);
      });
    }

    if (backBtn && step1 && step2) {
      backBtn.addEventListener('click', function () {
        step2.style.display = 'none';
        step1.style.display = 'block';
        setActiveStep(1);
      });
    }

    // Chọn phương thức thanh toán -> sáng viền vàng & mở khóa nút THANH TOÁN
    var payCards = document.querySelectorAll('.ck-pay-card');
    var paySubmitBtn = document.getElementById('ckPaySubmitBtn');
    payCards.forEach(function (card) {
      var radio = card.querySelector('.ck-pay-radio');
      if (!radio) return;
      radio.addEventListener('change', function () {
        payCards.forEach(function (c) { c.classList.remove('selected'); });
        if (radio.checked) {
          card.classList.add('selected');
          document.getElementById("momoDemo").hidden = false; window.renderMomoQR?.();
        }
      });
    });

    // Mở/đóng ô nhập mã giảm giá khi bấm vào hộp xanh
    var promoToggle = document.getElementById('ckPromoToggle');
    var promoDrawer = document.getElementById('ckPromoDrawer');
    if (promoToggle && promoDrawer) {
      promoToggle.addEventListener('click', function () {
        var isHidden = promoDrawer.style.display === 'none';
        promoDrawer.style.display = isHidden ? 'block' : 'none';
        if (isHidden) {
          var inp = document.getElementById('promoCodeInput');
          if (inp) inp.focus();
        }
      });
    }
  });
</script>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
