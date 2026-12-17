<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<section class="auth-page auth-cinestar-bg">
  <div class="cinx-container auth-layout">
    <div class="auth-shell">
      <div class="auth-tabs">
        <a href="<?= BASE_URL ?>/auth/login" class="auth-tab active">ĐĂNG NHẬP</a>
        <a href="<?= BASE_URL ?>/auth/register" class="auth-tab">ĐĂNG KÝ</a>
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

        <form action="<?= BASE_URL ?>/auth/login" method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <?php if (!empty($redirectTo)): ?>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectTo) ?>">
          <?php endif; ?>

          <div class="form-group">
            <label for="loginEmail">Email <span class="req">*</span></label>
            <input type="email" id="loginEmail" name="email" class="form-control form-control-light"
                   value="<?= htmlspecialchars($email ?? '') ?>" placeholder="vd: khach@cinx.vn" required>
          </div>

          <div class="form-group">
            <label for="loginPassword">Mật khẩu <span class="req">*</span></label>
            <div class="input-wrap">
              <input type="password" id="loginPassword" name="password" class="form-control form-control-light"
                     placeholder="Nhập mật khẩu" required>
              <button type="button" class="toggle-pass toggle-pass-light" onclick="togglePassword('loginPassword', this)" aria-label="Hiện mật khẩu">
                <i class="fa-regular fa-eye-slash"></i>
              </button>
            </div>
          </div>

          <div class="auth-options-row">
            <label class="auth-remember">
              <input type="checkbox" name="remember" value="1">
              <span>Lưu mật khẩu đăng nhập</span>
            </label>
          </div>

          <div class="auth-forgot-row">
            <a href="#" onclick="alert('Vui lòng liên hệ hotline 1900 0085 để cấp lại mật khẩu.'); return false;" class="auth-forgot-link">Quên mật khẩu?</a>
          </div>

          <button type="submit" class="btn-cinx-yellow btn-full auth-submit-btn">ĐĂNG NHẬP</button>
        </form>
      </div>
    </div>
    <?php require ROOT_PATH . '/app/views/auth/_banner.php'; ?>
  </div>
</section>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
