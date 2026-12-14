/**
 * CineX Universal Client-Side Form Validator
 * Áp dụng cho toàn bộ form trên Web khách hàng & Trang quản trị Admin.
 */
document.addEventListener('DOMContentLoaded', function () {
  var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var phoneRe = /^0[0-9]{8,10}$/;
  var codeRe = /^[A-Za-z0-9_-]{3,50}$/;
  var timeRe = /^([01]?\d|2[0-3]):([0-5]\d)$/;
  var imgExtRe = /\.(jpg|jpeg|png|webp|gif)$/i;

  function clearFieldError(el) {
    el.classList.remove('is-invalid');
    var next = el.parentElement && el.parentElement.querySelector('.field-error-msg');
    if (next) next.remove();
  }

  function showFieldError(el, msg) {
    clearFieldError(el);
    el.classList.add('is-invalid');
    var span = document.createElement('div');
    span.className = 'field-error-msg';
    span.textContent = msg;
    el.insertAdjacentElement('afterend', span);
  }

  function validateField(el, form) {
    if (!el || el.disabled || el.type === 'hidden' || el.type === 'submit' || el.type === 'button' || el.type === 'checkbox' || el.type === 'radio') {
      return true;
    }
    // Bỏ qua field đang ẩn
    if (el.offsetParent === null) {
      clearFieldError(el);
      return true;
    }

    var name = (el.getAttribute('name') || '').toLowerCase();
    var val = (el.value || '').trim();
    clearFieldError(el);

    // 1. Required check (kể cả khoảng trắng)
    if (el.hasAttribute('required') && el.type !== 'file' && val === '') {
      showFieldError(el, 'Trường này không được để trống.');
      return false;
    }
    if (el.hasAttribute('required') && el.type === 'file' && (!el.files || el.files.length === 0)) {
      showFieldError(el, 'Vui lòng chọn file tải lên.');
      return false;
    }

    if (val === '' && el.type !== 'file') {
      return true;
    }

    // 2. Email
    if (el.type === 'email' || name === 'email' || name === 'customer_email') {
      if (!emailRe.test(val) || val.length > 100) {
        showFieldError(el, 'Địa chỉ email không hợp lệ.');
        return false;
      }
    }

    // 3. Số điện thoại VN
    if (name === 'phone' || name === 'customer_phone') {
      if (!phoneRe.test(val)) {
        showFieldError(el, 'Số điện thoại phải bắt đầu bằng số 0 và gồm 9-11 chữ số.');
        return false;
      }
    }

    // 4. Họ tên
    if (name === 'full_name' || name === 'customer_name') {
      if (val.length < 2 || val.length > 100) {
        showFieldError(el, 'Họ và tên phải từ 2 đến 100 ký tự.');
        return false;
      }
    }

    // 5. Mật khẩu & xác nhận mật khẩu
    if (name === 'password' || name === 'new_password') {
      var isLogin = form.action && form.action.indexOf('/auth/login') !== -1;
      if (!isLogin && (val.length < 6 || val.length > 72)) {
        showFieldError(el, 'Mật khẩu phải từ 6 đến 72 ký tự.');
        return false;
      }
    }
    if (name === 'confirm_password') {
      var passEl = form.querySelector('input[name="password"], input[name="new_password"]');
      if (passEl && passEl.value !== el.value) {
        showFieldError(el, 'Mật khẩu xác nhận không khớp.');
        return false;
      }
    }

    // 6. Ngày sinh
    if (name === 'birth_date') {
      var today = new Date().toISOString().slice(0, 10);
      if (val > today || val < '1920-01-01') {
        showFieldError(el, 'Ngày sinh không hợp lệ.');
        return false;
      }
    }

    // 7. Thời lượng phim
    if (name === 'duration') {
      var dur = Number(val);
      if (isNaN(dur) || dur < 30 || dur > 400) {
        showFieldError(el, 'Thời lượng phim phải từ 30 đến 400 phút.');
        return false;
      }
    }

    // 8. Giá sản phẩm & tồn kho & phần trăm giảm giá
    if (name === 'price') {
      var pr = Number(val);
      if (isNaN(pr) || pr < 1000 || pr > 50000000) {
        showFieldError(el, 'Giá bán phải từ 1.000đ đến 50.000.000đ.');
        return false;
      }
    }
    if (name === 'stock') {
      var st = Number(val);
      if (isNaN(st) || st < 0 || st > 100000) {
        showFieldError(el, 'Tồn kho phải từ 0 đến 100.000.');
        return false;
      }
    }
    if (name === 'discount_percent') {
      var dp = Number(val);
      if (isNaN(dp) || dp < 1 || dp > 100) {
        showFieldError(el, 'Mức giảm giá phải từ 1% đến 100%.');
        return false;
      }
    }

    // 9. Mã khuyến mãi
    if (name === 'code') {
      if (!codeRe.test(val)) {
        showFieldError(el, 'Mã chỉ gồm chữ không dấu, số, dấu gạch ngang/dưới (3-50 ký tự).');
        return false;
      }
    }

    // 10. URL Trailer
    if (el.type === 'url' || name === 'trailer') {
      try {
        var u = new URL(val);
        if (u.protocol !== 'http:' && u.protocol !== 'https:') throw new Error();
      } catch (e) {
        showFieldError(el, 'URL không hợp lệ (phải bắt đầu bằng http:// hoặc https://).');
        return false;
      }
    }

    // 11. Khung giờ tự nhập theo phòng (HH:MM, HH:MM)
    if (name.indexOf('room_custom_times[') === 0) {
      var parts = val.split(/[,;\s]+/).filter(Boolean);
      for (var i = 0; i < parts.length; i++) {
        if (!timeRe.test(parts[i])) {
          showFieldError(el, 'Giờ chiếu "' + parts[i] + '" không đúng định dạng HH:MM (VD: 10:15, 19:30).');
          return false;
        }
      }
    }

    // 12. File ảnh upload
    if (el.type === 'file' && el.files && el.files.length > 0) {
      var f = el.files[0];
      var maxMb = name === 'banner_file' ? 6 : 5;
      if (!imgExtRe.test(f.name)) {
        showFieldError(el, 'Chỉ chấp nhận file ảnh JPG, PNG, WEBP hoặc GIF.');
        return false;
      }
      if (f.size > maxMb * 1024 * 1024) {
        showFieldError(el, 'Dung lượng ảnh không được vượt quá ' + maxMb + 'MB.');
        return false;
      }
    }

    return true;
  }

  document.querySelectorAll('form[method="POST"], form[method="post"]').forEach(function (form) {
    if (form.id === 'bookingFlowForm') return; // BookingFlow có logic ghế riêng

    form.setAttribute('novalidate', 'novalidate');

    form.querySelectorAll('input, select, textarea').forEach(function (el) {
      el.addEventListener('input', function () {
        if (el.classList.contains('is-invalid')) {
          validateField(el, form);
        }
      });
      el.addEventListener('change', function () {
        if (el.classList.contains('is-invalid') || el.type === 'file') {
          validateField(el, form);
        }
      });
    });

    form.addEventListener('submit', function (e) {
      var firstInvalid = null;

      form.querySelectorAll('input, select, textarea').forEach(function (el) {
        if (!validateField(el, form) && !firstInvalid) {
          firstInvalid = el;
        }
      });

      // Kiểm tra khoảng ngày: end_date >= release_date hoặc end_date >= start_date
      var startEl = form.querySelector('input[name="release_date"], input[name="start_date"]');
      var endEl = form.querySelector('input[name="end_date"]');
      if (startEl && endEl && startEl.value && endEl.value && endEl.value < startEl.value) {
        showFieldError(endEl, 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.');
        if (!firstInvalid) firstInvalid = endEl;
      }

      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstInvalid.focus();
      }
    });
  });
});
