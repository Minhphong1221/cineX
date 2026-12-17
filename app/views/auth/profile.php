<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<?php
  $currentTierId = (int)($user['tier_id'] ?? 1);
  $currentTierName = $user['tier_name'] ?? 'C-Friend';
  $currentDiscount = (int)($user['discount_percent'] ?? 5);
  $spending = (float)($user['total_spending'] ?? 0);

  $nextTier = null;
  foreach ($tiers as $t) {
    if ((float)$t['spending_min'] > $spending) {
      $nextTier = $t;
      break;
    }
  }
  $progressPct = 100;
  $needMore = 0;
  if ($nextTier) {
    $targetMin = (float)$nextTier['spending_min'];
    $progressPct = $targetMin > 0 ? min(100, round(($spending / $targetMin) * 100)) : 100;
    $needMore = max(0, $targetMin - $spending);
  }
?>

<section class="auth-page">
  <div class="auth-card wide" style="max-width: 960px;">
    <div class="auth-header">
      <h1>HỒ SƠ THÀNH VIÊN CINEX</h1>
      <p>Quản lý hạng thẻ thành viên, ưu đãi cá nhân và lịch sử đặt vé</p>
    </div>

    <!-- THẺ HẠNG THÀNH VIÊN HIỆN TẠI & TIẾN ĐỘ -->
    <div class="member-tier-card">
      <div class="member-tier-top">
        <div>
          <span class="member-tier-label">HẠNG THẺ HIỆN TẠI</span>
          <h2 class="member-tier-name">
            <i class="fa-solid fa-crown"></i> <?= htmlspecialchars($currentTierName) ?>
          </h2>
          <p class="member-tier-perk">Đặc quyền: <strong>Giảm <?= $currentDiscount ?>%</strong> vé; giảm <strong><?= (int)($user['food_discount']??0) ?>%</strong> bắp nước</p>
        </div>
        <div class="member-spending-box">
          <span>Tổng chi tiêu tích lũy</span>
          <strong><?= number_format($spending, 0, ',', '.') ?>đ</strong>
        </div>
      </div>

      <div class="tier-progress-wrap">
        <div class="tier-progress-bar">
          <div class="tier-progress-fill" style="width: <?= $progressPct ?>%;"></div>
        </div>
        <div class="tier-progress-text">
          <?php if ($nextTier): ?>
            <span>Tiến độ lên hạng <strong><?= htmlspecialchars($nextTier['name']) ?></strong>: <?= $progressPct ?>%</span>
            <span>Cần chi tiêu thêm <strong><?= number_format($needMore, 0, ',', '.') ?>đ</strong></span>
          <?php else: ?>
            <span>Chúc mừng! Bạn đã đạt hạng thành viên cao nhất <strong><?= htmlspecialchars($currentTierName) ?></strong></span>
            <span>100%</span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- DANH SÁCH CÁC HẠNG THÀNH VIÊN -->
    <div class="tiers-section">
      <h3 class="profile-subhead"><i class="fa-solid fa-award"></i> Cấp bậc &amp; Quyền lợi Thành viên</h3>
      <div class="tiers-showcase-grid">
        <?php foreach ($tiers as $t): ?>
          <?php $isCurrent = ((int)$t['id'] === $currentTierId) || (strcasecmp($t['name'], $currentTierName) === 0); ?>
          <div class="tier-box <?= $isCurrent ? 'current' : '' ?>">
            <?php if ($isCurrent): ?>
              <span class="tier-current-tag">Hạng hiện tại</span>
            <?php endif; ?>
            <div class="tier-box-head">
              <strong><?= htmlspecialchars($t['name']) ?></strong>
              <span class="tier-discount-pill">Giảm <?= (int)$t['discount_percent'] ?>%</span>
            </div>
            <div class="tier-range">
              <?php if (!empty($t['spending_max'])): ?>
                <?= number_format((float)$t['spending_min'], 0, ',', '.') ?>đ – <?= number_format((float)$t['spending_max'], 0, ',', '.') ?>đ
              <?php else: ?>
                Từ <?= number_format((float)$t['spending_min'], 0, ',', '.') ?>đ trở lên
              <?php endif; ?>
            </div>
            <p class="tier-desc"><?= htmlspecialchars($t['description'] ?? '') ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert-box">
        <ul>
          <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="form-row-2" style="gap: 28px; align-items: start; margin-top: 28px;">
      <!-- Cập nhật thông tin cá nhân -->
      <form action="<?= BASE_URL ?>/auth/profile" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="action" value="update_profile">

        <h3 class="profile-subhead">Thông tin cá nhân</h3>

        <div class="form-group">
          <label>Email</label>
          <input type="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled>
        </div>
        <div class="form-group">
          <label for="p_name">Họ và tên</label>
          <input type="text" id="p_name" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="p_phone">Số điện thoại</label>
          <input type="tel" id="p_phone" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="p_birth">Ngày sinh</label>
          <input type="date" id="p_birth" name="birth_date" class="form-control" value="<?= htmlspecialchars($user['birth_date'] ?? '') ?>">
        </div>
        <button type="submit" class="btn-cinx-yellow btn-full">LƯU THAY ĐỔI</button>
      </form>

      <!-- Đổi mật khẩu -->
      <form action="<?= BASE_URL ?>/auth/profile" method="POST">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="action" value="change_password">

        <h3 class="profile-subhead">Đổi mật khẩu</h3>

        <div class="form-group">
          <label for="cur_pass">Mật khẩu hiện tại</label>
          <input type="password" id="cur_pass" name="current_password" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="new_pass">Mật khẩu mới</label>
          <input type="password" id="new_pass" name="new_password" class="form-control" required minlength="6">
        </div>
        <div class="form-group">
          <label for="cf_pass">Xác nhận mật khẩu mới</label>
          <input type="password" id="cf_pass" name="confirm_password" class="form-control" required minlength="6">
        </div>
        <button type="submit" class="btn-cinx-purple btn-full">CẬP NHẬT MẬT KHẨU</button>
      </form>
    </div>

    <!-- LỊCH SỬ ĐẶT VÉ -->
    <div id="tickets" style="margin-top: 34px; padding-top: 26px; border-top: 1px solid var(--border-subtle);">
      <h3 class="profile-subhead"><i class="fa-solid fa-ticket"></i> Lịch sử đặt vé của tôi</h3>
      <?php if (empty($bookings)): ?>
        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; background:rgba(15,23,42,0.55); padding:16px 18px; border-radius:10px; border:1px solid var(--border-subtle);">
          <span style="color:var(--text-muted); font-size:0.9rem;">Bạn chưa có giao dịch đặt vé nào.</span>
          <a href="<?= BASE_URL ?>/home/index#now-showing" class="btn-cinx-yellow btn-sm">ĐẶT VÉ NGAY</a>
        </div>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Mã vé</th>
                <th>Phim &amp; Rạp</th>
                <th>Ghế</th>
                <th>Ngày đặt</th>
                <th>Tổng tiền</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $bk): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($bk['booking_code'] ?: ('CX-' . $bk['id'])) ?></strong><?php if($bk['status']==='confirmed'): ?><br><a href="<?= BASE_URL ?>/booking/ticket/<?= (int)$bk['id'] ?>" class="btn-cinx-outline btn-sm">Xem / In vé</a><?php endif; ?></td>
                  <td>
                    <strong><?= htmlspecialchars($bk['movie_title'] ?: 'Vé xem phim') ?></strong>
                    <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($bk['cinema_name'] ?: '') ?></div>
                  </td>
                  <td><?= htmlspecialchars($bk['booked_seats'] ?: '-') ?></td>
                  <td><?= date('d/m/Y H:i', strtotime($bk['booking_date'])) ?></td>
                  <td><strong style="color:var(--cinx-yellow);"><?= number_format((float)($bk['final_amount'] ?? $bk['total_amount'] ?? 0), 0, ',', '.') ?>đ</strong></td>
                  <td><span class="status-pill active"><?= htmlspecialchars($bk['status'] ?: 'confirmed') ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
