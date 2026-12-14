<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<section class="auth-page auth-cinestar-bg">
  <div class="cinx-container">
    <div class="auth-shell">
      <div class="auth-tabs">
        <a href="<?= BASE_URL ?>/auth/login" class="auth-tab">ĐĂNG NHẬP</a>
        <a href="<?= BASE_URL ?>/auth/register" class="auth-tab active">ĐĂNG KÝ</a>
      </div>

      <div class="auth-card-white">
        <?php if (!empty($errors)): ?>
          <div class="alert-box alert-box-light">
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/auth/register" method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

          <div class="form-group">
            <label for="full_name">Họ và tên <span class="req">*</span></label>
            <input type="text" id="full_name" name="full_name" class="form-control form-control-light"
                   value="<?= htmlspecialchars($old['full_name'] ?? '') ?>" placeholder="Họ và tên" required>
          </div>

          <div class="form-group">
            <label for="birth_date">Ngày sinh <span class="req">*</span></label>
            <input type="date" id="birth_date" name="birth_date" class="form-control form-control-light"
                   value="<?= htmlspecialchars($old['birth_date'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="phone">Số điện thoại <span class="req">*</span></label>
            <input type="tel" id="phone" name="phone" class="form-control form-control-light"
                   value="<?= htmlspecialchars($old['phone'] ?? '') ?>" placeholder="Số điện thoại" required>
          </div>

          <div class="form-group">
            <label for="username">Tên đăng nhập <span class="req">*</span></label>
            <input type="text" id="username" name="username" class="form-control form-control-light"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" placeholder="Tên đăng nhập" required>
          </div>

          <div class="form-group">
            <label for="email">Email <span class="req">*</span></label>
            <input type="email" id="email" name="email" class="form-control form-control-light"
                   value="<?= htmlspecialchars($old['email'] ?? '') ?>" placeholder="Điền email" required>
          </div>

          <div class="form-group">
            <label for="regPassword">Mật khẩu <span class="req">*</span></label>
            <div class="input-wrap">
              <input type="password" id="regPassword" name="password" class="form-control form-control-light"
                     placeholder="Mật khẩu" required minlength="6">
              <button type="button" class="toggle-pass toggle-pass-light" onclick="togglePassword('regPassword', this)" aria-label="Hiện mật khẩu">
                <i class="fa-regular fa-eye-slash"></i>
              </button>
            </div>
          </div>

          <div class="form-group">
            <label for="regConfirm">Xác thực mật khẩu <span class="req">*</span></label>
            <div class="input-wrap">
              <input type="password" id="regConfirm" name="confirm_password" class="form-control form-control-light"
                     placeholder="Xác thực mật khẩu" required minlength="6">
              <button type="button" class="toggle-pass toggle-pass-light" onclick="togglePassword('regConfirm', this)" aria-label="Hiện mật khẩu">
                <i class="fa-regular fa-eye-slash"></i>
              </button>
            </div>
          </div>

          <details class="auth-policy">
            <summary><i class="fa-solid fa-chevron-right"></i> Chính sách bảo mật</summary>
            <p>CineX cam kết bảo mật thông tin cá nhân của hội viên, chỉ sử dụng cho mục đích đặt vé, tích điểm và chăm sóc khách hàng.</p>
          </details>

          <div class="auth-options-row" style="margin-bottom: 18px;">
            <label class="auth-remember auth-terms">
              <input type="checkbox" name="agree_terms" value="1" required>
              <span>Khách hàng đã đồng ý các điều khoản, điều kiện của thành viên CineX</span>
            </label>
          </div>

          <button type="submit" class="btn-cinx-yellow btn-full auth-submit-btn">ĐĂNG KÝ</button>

          <div class="auth-bottom-switch">
            Bạn đã có tài khoản? <a href="<?= BASE_URL ?>/auth/login">Đăng nhập</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
