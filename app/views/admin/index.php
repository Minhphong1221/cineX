<?php
  $adminHeading = 'BẢNG ĐIỀU KHIỂN CINEX ADMIN';
  require_once ROOT_PATH . '/app/views/layouts/admin_header.php';
?>

    <!-- 4 KPI CARDS -->
    <div class="admin-stats-grid">
      <div class="admin-stat-card">
        <div class="stat-icon yellow"><i class="fa-solid fa-coins"></i></div>
        <div>
          <span class="stat-label">Tổng doanh thu</span>
          <strong class="stat-value"><?= number_format((float)$revenueSummary['total_revenue'], 0, ',', '.') ?>đ</strong>
        </div>
      </div>
      <div class="admin-stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-calendar-day"></i></div>
        <div>
          <span class="stat-label">Thu nhập hôm nay</span>
          <strong class="stat-value"><?= number_format((float)$revenueSummary['today_revenue'], 0, ',', '.') ?>đ</strong>
        </div>
      </div>
      <div class="admin-stat-card">
        <div class="stat-icon purple"><i class="fa-solid fa-film"></i></div>
        <div>
          <span class="stat-label">Phim (Đang / Sắp chiếu)</span>
          <strong class="stat-value"><?= (int)$stats['now_showing'] ?> / <?= (int)$stats['coming_soon'] ?></strong>
        </div>
      </div>
      <div class="admin-stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div>
          <span class="stat-label">Tài khoản thành viên</span>
          <strong class="stat-value"><?= (int)$stats['users'] ?></strong>
        </div>
      </div>
    </div>

    <!-- BÁO CÁO DOANH THU & XUẤT FILE -->
    <div class="admin-panel" id="revenue-panel">
      <div class="admin-panel-head admin-head-flex">
        <h2><i class="fa-solid fa-chart-line"></i> BÁO CÁO THU NHẬP &amp; DOANH THU</h2>
        <div class="revenue-toolbar">
          <form action="<?= BASE_URL ?>/admin/index" method="GET" class="revenue-filter-form">
            <input type="date" name="from" value="<?= htmlspecialchars($fromDate) ?>" class="filter-select" title="Từ ngày">
            <input type="date" name="to" value="<?= htmlspecialchars($toDate) ?>" class="filter-select" title="Đến ngày">
            <button type="submit" class="btn-cinx-outline btn-sm"><i class="fa-solid fa-filter"></i> Lọc</button>
            <?php if ($fromDate !== '' || $toDate !== ''): ?>
              <a href="<?= BASE_URL ?>/admin/index#revenue-panel" class="btn-table">Xóa lọc</a>
            <?php endif; ?>
          </form>
          <a href="<?= BASE_URL ?>/admin/exportRevenue?from=<?= urlencode($fromDate) ?>&amp;to=<?= urlencode($toDate) ?>"
             class="btn-cinx-yellow btn-sm">
            <i class="fa-solid fa-file-excel"></i> Xuất file Doanh thu (CSV)
          </a>
        </div>
      </div>

      <div class="revenue-mini-row">
        <div class="revenue-mini-box">
          <span>Doanh thu tháng này</span>
          <strong><?= number_format((float)$revenueSummary['month_revenue'], 0, ',', '.') ?>đ</strong>
        </div>
        <div class="revenue-mini-box">
          <span>Tổng số đơn đặt vé</span>
          <strong><?= (int)$revenueSummary['total_bookings'] ?> đơn</strong>
        </div>
        <div class="revenue-mini-box">
          <span>Tổng tiền đã giảm giá</span>
          <strong><?= number_format((float)$revenueSummary['total_discount'], 0, ',', '.') ?>đ</strong>
        </div>
      </div>

      <div class="admin-two-col" style="margin-bottom: 22px;">
        <div>
          <h3 class="admin-subhead">Doanh thu theo Cụm rạp</h3>
          <?php if (empty($revenueByCinema)): ?>
            <p class="admin-empty">Chưa có dữ liệu doanh thu theo rạp.</p>
          <?php else: ?>
            <ul class="admin-simple-list">
              <?php foreach ($revenueByCinema as $rc): ?>
                <li class="rev-row">
                  <div>
                    <strong><?= htmlspecialchars($rc['cinema_name']) ?></strong>
                    <span><?= (int)$rc['orders_count'] ?> đơn vé</span>
                  </div>
                  <strong class="rev-money"><?= number_format((float)$rc['revenue'], 0, ',', '.') ?>đ</strong>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <div>
          <h3 class="admin-subhead">Doanh thu theo Phim</h3>
          <?php if (empty($revenueByMovie)): ?>
            <p class="admin-empty">Chưa có dữ liệu doanh thu theo phim.</p>
          <?php else: ?>
            <ul class="admin-simple-list">
              <?php foreach ($revenueByMovie as $rm): ?>
                <li class="rev-row">
                  <div>
                    <strong><?= htmlspecialchars($rm['movie_title']) ?></strong>
                    <span><?= (int)$rm['orders_count'] ?> đơn vé</span>
                  </div>
                  <strong class="rev-money"><?= number_format((float)$rm['revenue'], 0, ',', '.') ?>đ</strong>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>

      <h3 class="admin-subhead">Giao dịch đặt vé gần đây</h3>
      <?php if (empty($recentBookings)): ?>
        <p class="admin-empty">Chưa có đơn đặt vé nào trong khoảng thời gian đã chọn.</p>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Mã đơn</th>
                <th>Ngày đặt</th>
                <th>Khách hàng</th>
                <th>Phim &amp; Rạp</th>
                <th>Ghế</th>
                <th>Thành tiền</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentBookings as $b): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($b['booking_code'] ?: ('CX-' . $b['id'])) ?></strong></td>
                  <td><?= date('d/m/Y H:i', strtotime($b['booking_date'])) ?></td>
                  <td><?= htmlspecialchars($b['customer_name'] ?: 'Khách vãng lai') ?></td>
                  <td>
                    <strong><?= htmlspecialchars($b['movie_title'] ?: 'Vé xem phim') ?></strong>
                    <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($b['cinema_name'] ?: '') ?></div>
                  </td>
                  <td><?= htmlspecialchars($b['booked_seats'] ?: '-') ?></td>
                  <td><strong style="color:var(--cinx-yellow);"><?= number_format((float)($b['final_amount'] ?? $b['total_amount'] ?? 0), 0, ',', '.') ?>đ</strong></td>
                  <td><span class="status-pill active"><?= htmlspecialchars($b['status'] ?: 'confirmed') ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- THÊM PHIM MỚI -->
    <div class="admin-panel" id="movies-panel">
      <div class="admin-panel-head">
        <h2><i class="fa-solid fa-plus-circle"></i> THÊM PHIM MỚI</h2>
      </div>
      <form action="<?= BASE_URL ?>/admin/addMovie" method="POST" enctype="multipart/form-data" class="admin-form-grid">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- PHẦN 1: NỘI DUNG HIỂN THỊ PHIM RA TRANG CHỦ -->
        <div class="admin-form-divider span-4">
          <span><i class="fa-solid fa-film"></i> PHẦN 1: THÔNG TIN &amp; NỘI DUNG HIỂN THỊ TRANG CHỦ</span>
        </div>

        <div class="form-group">
          <label for="mTitle">Tên phim *</label>
          <input type="text" id="mTitle" name="title" class="form-control" placeholder="VD: Lật Mặt 8" required>
        </div>

        <div class="form-group">
          <label for="mGenreName">Thể loại *</label>
          <input type="text" id="mGenreName" name="genre_name" list="genreSuggestions" class="form-control"
                 placeholder="Nhập hoặc chọn thể loại..." autocomplete="off" required>
          <datalist id="genreSuggestions">
            <?php foreach ($genres as $g): ?>
              <option value="<?= htmlspecialchars($g['name']) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>

        <div class="form-group">
          <label for="mDuration">Thời lượng (phút) *</label>
          <input type="number" id="mDuration" name="duration" class="form-control" value="120" min="30" required>
        </div>

        <div class="form-group">
          <label for="mFormat">Định dạng</label>
          <select id="mFormat" name="format" class="form-control">
            <?php foreach(MovieFormats::SUPPORTED as $fmt): ?><option value="<?= htmlspecialchars($fmt) ?>"><?= htmlspecialchars($fmt) ?></option><?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="mSubtitle">Phụ đề / Lồng tiếng</label>
          <input type="text" id="mSubtitle" name="subtitle_or_dub" list="subtitleSuggestions" class="form-control"
                 value="Phụ Đề Việt" placeholder="Nhập hoặc chọn..." autocomplete="off">
          <datalist id="subtitleSuggestions">
            <option value="Phụ Đề Việt">
            <option value="Lồng Tiếng">
            <option value="Lồng Tiếng / Phụ Đề">
            <option value="Phụ Đề Anh">
            <option value="Thuyết Minh">
          </datalist>
        </div>

        <div class="form-group">
          <label for="mAge">Độ tuổi</label>
          <input type="text" id="mAge" name="age_rating" list="ageRatingSuggestions" class="form-control"
                 value="P" placeholder="VD: P, K, T13, T16, T18..." maxlength="10" autocomplete="off">
          <datalist id="ageRatingSuggestions">
            <option value="P">P (Mọi lứa tuổi)</option>
            <option value="K">K (Dưới 13 tuổi có người giám hộ)</option>
            <option value="T13">T13</option>
            <option value="T16">T16</option>
            <option value="T18">T18</option>
          </datalist>
        </div>

        <div class="form-group">
          <label for="mProducer">Quốc gia / Hãng phim</label>
          <input type="text" id="mProducer" name="producer" class="form-control" placeholder="VD: Việt Nam, Mỹ, Pixar...">
        </div>

        <div class="form-group">
          <label for="mDirector">Đạo diễn (Mô tả)</label>
          <input type="text" id="mDirector" name="director" class="form-control" placeholder="VD: Trấn Thành, Lý Hải...">
        </div>

        <div class="form-group span-2">
          <label for="mCast">Diễn viên (Mô tả)</label>
          <input type="text" id="mCast" name="cast" class="form-control" placeholder="VD: Phương Anh Đào, Tuấn Trần...">
        </div>

        <div class="form-group span-2">
          <label for="mImageFile">Chọn ảnh Poster (JPG, PNG, WEBP)</label>
          <input type="file" id="mImageFile" name="poster_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
        </div>

        <div class="form-group span-4">
          <label for="mTrailer">URL Trailer YouTube</label>
          <input type="url" id="mTrailer" name="trailer" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
        </div>

        <div class="form-group span-4">
          <label for="mDesc">Nội dung phim</label>
          <textarea id="mDesc" name="description" rows="4" class="form-control" placeholder="Nhập nội dung chi tiết của phim..."></textarea>
        </div>

        <!-- PHẦN 2: LỊCH CHIẾU, NGÀY HẾT HẠN & PHÒNG RẠP -->
        <div class="admin-form-divider span-4" style="margin-top: 8px;">
          <span><i class="fa-regular fa-calendar-clock"></i> PHẦN 2: LỊCH CHIẾU, NGÀY HẾT HẠN &amp; PHÒNG RẠP</span>
        </div>

        <div class="form-group">
          <label for="mStatus">Trạng thái hiển thị</label>
          <select id="mStatus" name="status" class="form-control">
            <option value="now_showing">Đang chiếu</option>
            <option value="coming_soon">Sắp chiếu</option>
          </select>
        </div>

        <div class="form-group">
          <label for="mDate">Ngày bắt đầu chiếu *</label>
          <input type="date" id="mDate" name="release_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="form-group span-2">
          <label for="mEndDate">Ngày kết thúc / Hết hạn *</label>
          <input type="date" id="mEndDate" name="end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
          <small style="color:var(--text-muted); font-size:0.74rem;">Qua ngày này phim tự động ẩn khỏi trang chủ</small>
        </div>

        <div class="form-group span-4">
          <?php
            $thisMon = strtotime('monday this week');
            $weekOptions = [
              ['label' => 'Tuần này', 'mon' => $thisMon],
              ['label' => 'Tuần sau', 'mon' => strtotime('+7 days', $thisMon)],
              ['label' => 'Tuần tới (+2)', 'mon' => strtotime('+14 days', $thisMon)],
              ['label' => 'Tuần tới (+3)', 'mon' => strtotime('+21 days', $thisMon)],
            ];
          ?>
          <div class="cinema-check-header" style="flex-wrap:wrap; gap:10px;">
            <label style="margin-bottom:0;">
              Chọn lịch chiếu theo tuần
              <small style="color:var(--text-muted); font-weight:400;">(Áp dụng cho cả phim Đang chiếu &amp; Sắp chiếu — độc lập với ngày hết hạn)</small>
            </label>
            <div style="display:flex; align-items:center; gap:12px;">
              <select name="schedule_week" class="form-control" style="width:auto; padding:6px 10px; font-size:0.84rem;">
                <?php foreach ($weekOptions as $wo): ?>
                  <option value="<?= date('Y-m-d', $wo['mon']) ?>"><?= $wo['label'] ?> (<?= date('d/m', $wo['mon']) ?> - <?= date('d/m', strtotime('+6 days', $wo['mon'])) ?>)</option>
                <?php endforeach; ?>
                <option value="">Chỉ dùng các ngày chọn riêng bên dưới</option>
              </select>
              <label class="cinema-select-all">
                <input type="checkbox" checked onclick="document.querySelectorAll('input[name=\'show_weekdays[]\']').forEach(cb => cb.checked = this.checked);">
                <span>Cả tuần</span>
              </label>
            </div>
          </div>
          <div class="cinema-check-grid">
            <?php
              $weekdayOptions = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ Nhật'];
              foreach ($weekdayOptions as $wNum => $wName):
            ?>
              <label class="cinema-check-item">
                <input type="checkbox" name="show_weekdays[]" value="<?= $wNum ?>" checked>
                <span><?= $wName ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-group span-4">
          <label for="addSpecificDatePicker">
            Chọn thêm ngày chiếu cụ thể bất kỳ
            <small style="color:var(--text-muted); font-weight:400;">(Dùng để mở suất chiếu sớm / đặt vé trước dù chưa đến ngày khởi chiếu)</small>
          </label>
          <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <input type="date" id="addSpecificDatePicker" name="specific_date_picker" class="form-control" style="max-width:210px;" min="<?= date('Y-m-d') ?>">
            <button type="button" class="btn-cinx-outline btn-sm" onclick="addSpecificDateChip('addSpecificDatePicker','addSpecificDatesInput','addSpecificDatesChips')">
              <i class="fa-solid fa-plus"></i> Thêm ngày chiếu
            </button>
          </div>
          <input type="hidden" name="specific_dates" id="addSpecificDatesInput" value="">
          <div id="addSpecificDatesChips" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:10px;"></div>
        </div>

        <script>
          function renderSpecificDateChips(inputId, chipsId) {
            var inp = document.getElementById(inputId);
            var box = document.getElementById(chipsId);
            if (!inp || !box) return;
            var list = inp.value ? inp.value.split(',').filter(Boolean) : [];
            box.innerHTML = '';
            list.forEach(function(d) {
              var parts = d.split('-');
              var label = parts.length === 3 ? (parts[2] + '/' + parts[1] + '/' + parts[0]) : d;
              var chip = document.createElement('span');
              chip.className = 'badge-tier';
              chip.style.cssText = 'display:inline-flex; align-items:center; gap:6px; padding:5px 10px;';
              chip.innerHTML = label + ' <button type="button" style="background:none;border:none;color:#fca5a5;cursor:pointer;font-weight:700;" aria-label="Xóa">&times;</button>';
              chip.querySelector('button').onclick = function() {
                inp.value = list.filter(function(x){ return x !== d; }).join(',');
                renderSpecificDateChips(inputId, chipsId);
              };
              box.appendChild(chip);
            });
          }
          function addSpecificDateChip(pickerId, inputId, chipsId) {
            var picker = document.getElementById(pickerId);
            var inp = document.getElementById(inputId);
            if (!picker || !inp || !picker.value) return;
            var list = inp.value ? inp.value.split(',').filter(Boolean) : [];
            if (list.indexOf(picker.value) === -1) {
              list.push(picker.value);
              list.sort();
              inp.value = list.join(',');
            }
            picker.value = '';
            renderSpecificDateChips(inputId, chipsId);
          }
        </script>

        <div class="form-group span-4">
          <div class="cinema-check-header">
            <label style="margin-bottom:0;">
              Chọn phòng chiếu &amp; Khung giờ riêng cho từng phòng
              <small style="color:var(--text-muted); font-weight:400;">(Mỗi rạp chọn giờ chiếu khác nhau; hệ thống tự chặn nếu trùng giờ với phim khác trong cùng phòng)</small>
            </label>
            <label class="cinema-select-all">
              <input type="checkbox" onclick="document.querySelectorAll('.add-room-cb').forEach(function(cb){ cb.checked = this.checked; toggleRoomTimeBox(cb); }.bind(this));">
              <span>Chọn tất cả phòng</span>
            </label>
          </div>
          <?php
            $defaultTimes = ['09:30', '10:15', '12:30', '14:55', '17:00', '18:30', '20:00', '21:15', '22:30'];
            $staggeredDefaults = [
              0 => ['10:15', '14:55', '18:30'],
              1 => ['12:30', '17:00', '21:15'],
              2 => ['09:30', '14:55', '20:00'],
            ];
          ?>
          <div class="room-schedule-list">
            <?php foreach (($rooms ?? []) as $rIdx => $rm): ?>
              <?php
                $rid = (int)$rm['id'];
                $isChecked = ($rIdx === 0);
                $roomDefaultSlots = $staggeredDefaults[$rIdx] ?? ['10:15', '18:30'];
              ?>
              <div class="room-schedule-card">
                <label class="room-schedule-head">
                  <input type="checkbox" class="add-room-cb" name="room_ids[]" value="<?= $rid ?>" <?= $isChecked ? 'checked' : '' ?> onchange="toggleRoomTimeBox(this)">
                  <strong><?= htmlspecialchars($rm['name']) ?></strong>
                  <span style="color:var(--text-muted); font-size:0.8rem;">(<?= (int)$rm['total_seats'] ?> ghế)</span>
                </label>
                <div class="room-schedule-body" style="<?= $isChecked ? '' : 'display:none;' ?>">
                  <div class="cinema-check-grid">
                    <?php foreach ($defaultTimes as $tm): ?>
                      <label class="cinema-check-item">
                        <input type="checkbox" name="room_times[<?= $rid ?>][]" value="<?= $tm ?>" <?= in_array($tm, $roomDefaultSlots, true) ? 'checked' : '' ?>>
                        <span><?= $tm ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                  <div style="margin-top:8px;">
                    <input type="text" name="room_custom_times[<?= $rid ?>]" class="form-control" style="max-width:340px; font-size:0.84rem;" placeholder="Thêm giờ tự nhập riêng cho <?= htmlspecialchars($rm['name']) ?> (VD: 11:00, 16:15)">
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <script>
            function toggleRoomTimeBox(cb) {
              var card = cb.closest('.room-schedule-card');
              var body = card ? card.querySelector('.room-schedule-body') : null;
              if (body) body.style.display = cb.checked ? '' : 'none';
            }
          </script>
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-floppy-disk"></i> LƯU PHIM MỚI</button>
        </div>
      </form>
    </div>

    <!-- DANH SÁCH PHIM -->
    <div class="admin-panel" id="movie-list-panel">
      <div class="admin-panel-head">
        <h2><i class="fa-solid fa-clapperboard"></i> DANH SÁCH PHIM (<?= count($movies) ?>)</h2>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Poster</th>
              <th>Tên phim</th>
              <th>Thể loại</th>
              <th>Định dạng / Tuổi</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($movies as $m): ?>
              <tr>
                <td>#<?= (int)$m['id'] ?></td>
                <td><img src="<?= htmlspecialchars(assetUrl($m['image'] ?? '')) ?>" alt="" class="admin-thumb"></td>
                <td><strong><?= htmlspecialchars($m['title']) ?></strong></td>
                <td><?= htmlspecialchars($m['genre_name'] ?? 'Phim rạp') ?></td>
                <td><?= htmlspecialchars($m['format'] ?? '2D') ?> &bull; <span class="badge-age"><?= htmlspecialchars($m['age_rating'] ?? 'P') ?></span></td>
                <td>
                  <?php $isExpired = !empty($m['end_date']) && $m['end_date'] < date('Y-m-d'); ?>
                  <?php if ($isExpired): ?>
                    <span class="status-pill banned">Hết hạn (<?= date('d/m/Y', strtotime($m['end_date'])) ?>)</span>
                  <?php elseif (($m['status'] ?? '') === 'now_showing'): ?>
                    <span class="status-pill active">Đang chiếu</span>
                  <?php else: ?>
                    <span class="status-pill upcoming">Sắp chiếu</span>
                  <?php endif; ?>
                  <?php if (!$isExpired && !empty($m['end_date'])): ?>
                    <div style="font-size:0.72rem; color:var(--text-muted); margin-top:3px;">Hạn: <?= date('d/m/Y', strtotime($m['end_date'])) ?></div>
                  <?php endif; ?>
                </td>
                <td class="admin-actions-cell">
                  <a href="<?= BASE_URL ?>/admin/editMovie/<?= (int)$m['id'] ?>" class="btn-table" title="Chỉnh sửa thông tin phim">
                    <i class="fa-solid fa-pen-to-square"></i> Sửa
                  </a>
                  <form method="POST" action="<?= BASE_URL ?>/admin/deleteMovie/<?= (int)$m['id'] ?>" class="inline-admin-form" onsubmit="return confirm('Xóa phim này?');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table danger" title="Xóa phim">
                    <i class="fa-solid fa-trash"></i>
                  </button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- DANH SÁCH NGƯỜI DÙNG -->
    <div class="admin-panel" id="users-panel">
      <div class="admin-panel-head">
        <h2><i class="fa-solid fa-users-gear"></i> QUẢN LÝ TÀI KHOẢN (<?= count($users) ?>)</h2>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Họ tên</th>
              <th>Email</th>
              <th>SĐT</th>
              <th>Hạng</th>
              <th>Quyền</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>#<?= (int)$u['id'] ?></td>
                <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><?= htmlspecialchars($u['phone'] ?: '-') ?></td>
                <td><span class="badge-tier"><?= htmlspecialchars($u['tier_name'] ?? 'C-Friend') ?></span></td>
                <td><span class="badge-role"><?= htmlspecialchars(strtoupper($u['role'])) ?></span></td>
                <td>
                  <span class="status-pill <?= ($u['status'] ?? 'active') === 'active' ? 'active' : 'banned' ?>">
                    <?= ($u['status'] ?? 'active') === 'active' ? 'Hoạt động' : 'Đã khóa' ?>
                  </span>
                </td>
                <td>
                  <?php if ((int)$u['id'] !== (int)($_SESSION['user']['id'] ?? 0)): ?>
                    <form method="POST" action="<?= BASE_URL ?>/admin/toggleUserStatus/<?= (int)$u['id'] ?>" class="inline-admin-form" ><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table">
                      <?= ($u['status'] ?? 'active') === 'active' ? 'Khóa' : 'Mở khóa' ?>
                    </button></form>
                  <?php else: ?>
                    <span style="color: var(--text-muted); font-size: 0.78rem;">Đang đăng nhập</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- QUẢN LÝ KHUYẾN MÃI -->
    <div class="admin-panel" id="promotions-panel">
      <div class="admin-panel-head admin-head-flex">
        <h2><i class="fa-solid fa-tags"></i> QUẢN LÝ KHUYẾN MÃI (<?= count($promotions) ?>)</h2>
        <a href="<?= BASE_URL ?>/promotion/index" class="btn-cinx-outline btn-sm" target="_blank">
          <i class="fa-solid fa-eye"></i> Xem trang Khuyến mãi
        </a>
      </div>

      <form action="<?= BASE_URL ?>/admin/addPromotion" method="POST" enctype="multipart/form-data" class="admin-form-grid" style="margin-bottom: 24px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
          <label for="pCode">Mã khuyến mãi</label>
          <div style="display:flex; gap:6px;">
            <input type="text" id="pCode" name="code" class="form-control" placeholder="Để trống hoặc bấm Tạo mã">
            <button type="button" class="btn-cinx-outline btn-sm" style="white-space:nowrap; padding:0 12px;"
                    onclick="const chars='ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; let r='CINEX'; for(let i=0;i<5;i++) r+=chars[Math.floor(Math.random()*chars.length)]; document.getElementById('pCode').value=r;"
                    title="Tạo mã ngẫu nhiên">
              <i class="fa-solid fa-shuffle"></i> Tạo mã
            </button>
          </div>
        </div>

        <div class="form-group span-2">
          <label for="pTitle">Tiêu đề chương trình *</label>
          <input type="text" id="pTitle" name="title" class="form-control" placeholder="VD: C'SCHOOL | ƯU ĐÃI GIÁ VÉ TỪ 45K..." required>
        </div>

        <div class="form-group">
          <label for="pDiscount">Loại giảm và giá trị</label><select name="discount_type" class="form-control"><option value="percent">Phần trăm (%)</option><option value="fixed" >Số tiền (VNĐ)</option></select><input type="number" id="pDiscount" name="discount_percent" class="form-control" min="0" step="1" value="20" required>
<label>Đơn tối thiểu (VNĐ)</label><input class="form-control" type="number" name="min_order" min="0" value="0">
<label>Giảm tối đa (để trống nếu không giới hạn)</label><input class="form-control" type="number" name="max_discount" min="0" value="">
<label>Số lượt sử dụng</label><input class="form-control" type="number" name="usage_limit" min="1" value="1000">
        </div>

        <div class="form-group">
          <label for="pStart">Ngày bắt đầu</label>
          <input type="date" id="pStart" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
        </div>

        <div class="form-group">
          <label for="pEnd">Ngày kết thúc</label>
          <input type="date" id="pEnd" name="end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+60 days')) ?>">
        </div>

        <div class="form-group span-2">
          <label for="pImage">Ảnh banner khuyến mãi</label>
          <input type="file" id="pImage" name="promo_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
        </div>

        <div class="form-group span-4">
          <label for="pDesc">Mô tả ngắn</label>
          <input type="text" id="pDesc" name="description" class="form-control" placeholder="VD: Ưu đãi giá vé chỉ từ 45K dành cho Học sinh Sinh viên, U22 và Giáo viên cả tuần">
        </div>

        <div class="form-group span-2">
          <label for="pCond">Điều kiện (mỗi dòng là 1 gạch đầu dòng)</label>
          <textarea id="pCond" name="conditions" rows="4" class="form-control" placeholder="Giá vé ưu đãi 45.000đ/ vé 2D...&#10;Giá vé ưu đãi 49.000đ/ vé 2D..."></textarea>
        </div>

        <div class="form-group span-2">
          <label for="pNotes">Lưu ý (mỗi dòng là 1 gạch đầu dòng)</label>
          <textarea id="pNotes" name="notes" rows="4" class="form-control" placeholder="Khách hàng là HSSV mặc đồng phục hoặc xuất trình thẻ..."></textarea>
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-plus"></i> THÊM KHUYẾN MÃI</button>
        </div>
      </form>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Ảnh</th>
              <th>Mã</th>
              <th>Tiêu đề</th>
              <th>Giảm</th>
              <th>Thời gian</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($promotions as $p): ?>
              <tr>
                <td>
                  <?php if (!empty($p['image'])): ?>
                    <img src="<?= htmlspecialchars(assetUrl($p['image'])) ?>" alt="" class="admin-thumb" style="width:72px; height:44px;">
                  <?php else: ?>
                    <span style="color:var(--text-muted); font-size:0.75rem;">Chưa có</span>
                  <?php endif; ?>
                </td>
                <td><span class="promo-code"><?= htmlspecialchars($p['code']) ?></span></td>
                <td>
                  <strong><?= htmlspecialchars($p['title']) ?></strong>
                  <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($p['description'] ?? '') ?></div>
                </td>
                <td><?= number_format((float)($p['discount_percent'] ?? 0),0,',','.') ?><?= ($p['discount_type']??'percent')==='fixed'?'đ':'%' ?></td>
                <td style="font-size:0.78rem; color:var(--text-muted);">
                  <?= !empty($p['start_date']) ? date('d/m/Y', strtotime($p['start_date'])) : '-' ?>
                  &rarr;
                  <?= !empty($p['end_date']) ? date('d/m/Y', strtotime($p['end_date'])) : '-' ?>
                </td>
                <td class="admin-actions-cell">
                  <a href="<?= BASE_URL ?>/admin/editPromotion/<?= (int)$p['id'] ?>" class="btn-table" title="Chỉnh sửa khuyến mãi">
                    <i class="fa-solid fa-pen-to-square"></i> Sửa
                  </a>
                  <form method="POST" action="<?= BASE_URL ?>/admin/deletePromotion/<?= (int)$p['id'] ?>" class="inline-admin-form" onsubmit="return confirm('Xóa khuyến mãi này?');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table danger">
                    <i class="fa-solid fa-trash"></i>
                  </button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- QUẢN LÝ ĐỒ ĂN & ĐỒ UỐNG (COMBO / ĐỒ LẺ) -->
    <div class="admin-panel" id="products-panel">
      <div class="admin-panel-head admin-head-flex">
        <h2><i class="fa-solid fa-burger"></i> QUẢN LÝ ĐỒ ĂN &amp; ĐỒ UỐNG (<?= count($foodDrinks ?? []) ?>)</h2>
      </div>

      <form action="<?= BASE_URL ?>/admin/addProduct" method="POST" enctype="multipart/form-data" class="admin-form-grid" style="margin-bottom: 24px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group span-2">
          <label for="prName">Tên sản phẩm / Combo *</label>
          <input type="text" id="prName" name="name" class="form-control" placeholder="VD: COMBO NHÀ GẤU, BẮP 2 NGĂN 64OZ, COKE 32OZ..." required>
        </div>

        <div class="form-group">
          <label for="prType">Loại sản phẩm *</label>
          <select id="prType" name="product_type" class="form-control" onchange="toggleProductGroup('prType','prGroupWrap')">
            <option value="combo">Loại Combo (Bắp + Nước)</option>
            <option value="single">Loại Đơn (Đồ lẻ)</option>
          </select>
        </div>

        <div class="form-group" id="prGroupWrap" style="display:none;">
          <label for="prGroup">Mục đồ lẻ (Bắp / Nước) *</label>
          <select id="prGroup" name="single_group" class="form-control">
            <option value="BẮP RANG">Mục Bắp (Bắp rang)</option>
            <option value="NƯỚC NGỌT">Mục Nước (Nước ngọt / Đồ uống)</option>
            <option value="SNACKS - KẸO">Mục Khác (Snacks - Kẹo)</option>
          </select>
        </div>

        <div class="form-group">
          <label for="prPrice">Giá bán (VNĐ) *</label>
          <input type="number" id="prPrice" name="price" class="form-control" placeholder="VD: 134000" min="1000" step="1000" required>
        </div>

        <div class="form-group">
          <label for="prStock">Tồn kho</label>
          <input type="number" id="prStock" name="stock" class="form-control" value="100" min="0">
        </div>

        <div class="form-group span-2">
          <label for="prImage">Chọn ảnh sản phẩm (JPG, PNG, WEBP)</label>
          <input type="file" id="prImage" name="product_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
        </div>

        <div class="form-group span-4">
          <label for="prDesc">Mô tả thành phần</label>
          <input type="text" id="prDesc" name="description" class="form-control" placeholder="VD: 1 Bánh Que Snack Thái + 1 Coke 32oz + 1 Bắp 2 Ngăn 64OZ Phô Mai + Caramel">
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-plus"></i> THÊM SẢN PHẨM</button>
        </div>
      </form>

      <script>
        function toggleProductGroup(typeId, wrapId) {
          var t = document.getElementById(typeId);
          var w = document.getElementById(wrapId);
          if (t && w) {
            w.style.display = (t.value === 'single') ? '' : 'none';
          }
        }
      </script>

      <?php
        $productSections = [
          'COMBO BẮP NƯỚC' => ['title' => 'LOẠI COMBO — COMBO BẮP NƯỚC', 'icon' => 'fa-box-open', 'items' => []],
          'BẮP RANG'       => ['title' => 'LOẠI ĐƠN — MỤC BẮP RANG', 'icon' => 'fa-bowl-food', 'items' => []],
          'NƯỚC NGỌT'      => ['title' => 'LOẠI ĐƠN — MỤC NƯỚC UỐNG', 'icon' => 'fa-cup-straw', 'items' => []],
          'SNACKS - KẸO'   => ['title' => 'LOẠI ĐƠN — SNACKS & KHÁC', 'icon' => 'fa-cookie-bite', 'items' => []],
        ];
        foreach (($foodDrinks ?? []) as $fd) {
          $c = strtoupper(trim((string)($fd['category'] ?? 'COMBO BẮP NƯỚC')));
          if (str_contains($c, 'COMBO')) {
            $productSections['COMBO BẮP NƯỚC']['items'][] = $fd;
          } elseif (str_contains($c, 'BẮP') || $c === 'SNACK') {
            $productSections['BẮP RANG']['items'][] = $fd;
          } elseif (str_contains($c, 'NƯỚC') || $c === 'DRINK') {
            $productSections['NƯỚC NGỌT']['items'][] = $fd;
          } else {
            $productSections['SNACKS - KẸO']['items'][] = $fd;
          }
        }
      ?>

      <?php foreach ($productSections as $secKey => $sec): ?>
        <?php if ($secKey === 'SNACKS - KẸO' && empty($sec['items'])) continue; ?>
        <div class="admin-form-divider" style="margin: 18px 0 10px;">
          <span><i class="fa-solid <?= $sec['icon'] ?>"></i> <?= $sec['title'] ?> (<?= count($sec['items']) ?>)</span>
        </div>
        <div class="admin-table-wrap" style="margin-bottom: 14px;">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Ảnh</th>
                <th>Tên sản phẩm</th>
                <th>Loại / Mục</th>
                <th>Giá bán</th>
                <th>Tồn kho</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($sec['items'])): ?>
                <tr>
                  <td colspan="7" style="text-align:center; color:var(--text-muted); padding:16px;">Chưa có sản phẩm nào trong mục này.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($sec['items'] as $fd): ?>
                  <tr>
                    <td>
                      <?php if (!empty($fd['image'])): ?>
                        <img src="<?= htmlspecialchars(assetUrl($fd['image'])) ?>" alt="" class="admin-thumb" style="width:48px; height:48px; background:#fff; padding:2px;">
                      <?php else: ?>
                        <span style="color:var(--text-muted); font-size:0.75rem;">Chưa có</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <strong><?= htmlspecialchars($fd['name']) ?></strong>
                      <?php if (!empty($fd['description'])): ?>
                        <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($fd['description']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <span class="badge-tier"><?= $secKey === 'COMBO BẮP NƯỚC' ? 'COMBO' : 'ĐỒ LẺ' ?></span>
                      <div style="font-size:0.74rem; color:var(--text-muted); margin-top:3px;"><?= htmlspecialchars($fd['category'] ?? $secKey) ?></div>
                    </td>
                    <td><strong style="color:var(--cinx-yellow);"><?= number_format((float)$fd['price'], 0, ',', '.') ?>đ</strong></td>
                    <td><?= (int)($fd['stock'] ?? 0) ?></td>
                    <td>
                      <span class="status-pill <?= ((int)($fd['status'] ?? 1) === 1) ? 'active' : 'banned' ?>">
                        <?= ((int)($fd['status'] ?? 1) === 1) ? 'Đang bán' : 'Tạm ẩn' ?>
                      </span>
                    </td>
                    <td class="admin-actions-cell">
                      <a href="<?= BASE_URL ?>/admin/editProduct/<?= (int)$fd['id'] ?>" class="btn-table">
                        <i class="fa-solid fa-pen-to-square"></i> Sửa
                      </a>
                      <form method="POST" action="<?= BASE_URL ?>/admin/toggleProductStatus/<?= (int)$fd['id'] ?>" class="inline-admin-form" ><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table">
                        <?= ((int)($fd['status'] ?? 1) === 1) ? 'Ẩn' : 'Bán' ?>
                      </button></form>
                      <form method="POST" action="<?= BASE_URL ?>/admin/deleteProduct/<?= (int)$fd['id'] ?>" class="inline-admin-form" onsubmit="return confirm('Xóa sản phẩm này?');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table danger">
                        <i class="fa-solid fa-trash"></i>
                      </button></form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- QUẢN LÝ VÉ THÀNH VIÊN (MEMBERSHIP) -->
    <div class="admin-panel" id="membership-panel">
      <div class="admin-panel-head admin-head-flex">
        <h2><i class="fa-solid fa-id-card"></i> QUẢN LÝ VÉ THÀNH VIÊN (<?= count($membershipCards ?? []) ?>)</h2>
        <a href="<?= BASE_URL ?>/membership/index" class="btn-cinx-outline btn-sm" target="_blank">
          <i class="fa-solid fa-eye"></i> Xem trang Thành viên
        </a>
      </div>

      <form action="<?= BASE_URL ?>/admin/addMembership" method="POST" enctype="multipart/form-data" class="admin-form-grid" style="margin-bottom: 24px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
          <label for="mcCode">Mã hạng thẻ *</label>
          <input type="text" id="mcCode" name="tier_code" class="form-control" placeholder="VD: CFRIEND, CVIP, CDIAMOND" required>
        </div>

        <div class="form-group span-2">
          <label for="mcName">Tên hạng vé thành viên *</label>
          <input type="text" id="mcName" name="name" class="form-control" placeholder="VD: THÀNH VIÊN C'FRIEND" required>
        </div>

        <div class="form-group">
          <label for="mcPrice">Giá vé thành viên (VNĐ) *</label>
          <input type="number" id="mcPrice" name="ticket_price" class="form-control" value="45000" min="1000" step="1000" required>
        </div>

        <div class="form-group">
          <label for="mcFoodDisc">Giảm bắp nước (%)</label>
          <input type="number" id="mcFoodDisc" name="food_discount" class="form-control" value="10" min="0" max="100">
        </div>

        <div class="form-group">
          <label for="mcTickDisc">Ưu đãi giảm vé (%)</label>
          <input type="number" id="mcTickDisc" name="ticket_discount" class="form-control" value="5" min="0" max="100">
        </div>

        <div class="form-group">
          <label for="mcPoints">Chi tiêu tích lũy yêu cầu (đ)</label>
          <input type="number" id="mcPoints" name="min_spending" class="form-control" value="0" min="0">
        </div>

        <div class="form-group">
          <label for="mcOrder">Thứ tự hiển thị</label>
          <input type="number" id="mcOrder" name="sort_order" class="form-control" value="<?= count($membershipCards ?? []) + 1 ?>" min="1">
        </div>

        <div class="form-group span-2">
          <label for="mcSub">Mô tả ngắn</label>
          <input type="text" id="mcSub" name="subtitle" class="form-control" placeholder="VD: Dành cho thành viên mới CineX">
        </div>

        <div class="form-group span-2">
          <label for="mcImg">Ảnh thẻ thành viên (tùy chọn - JPG, PNG, WEBP)</label>
          <input type="file" id="mcImg" name="card_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
        </div>

        <div class="form-group span-2">
          <label for="mcCond">Cách thức đăng ký / Điều kiện nâng hạng</label>
          <textarea id="mcCond" name="condition_text" rows="3" class="form-control" placeholder="VD: Được cấp lần đầu khi mua 02 vé xem phim bất kỳ..."></textarea>
        </div>

        <div class="form-group span-2">
          <label for="mcBen">Quyền lợi thành viên (mỗi dòng 1 ý)</label>
          <textarea id="mcBen" name="benefits" rows="3" class="form-control" placeholder="Hưởng giá vé thành viên 45.000đ&#10;Giảm 10% bắp nước&#10;Tặng vé sinh nhật 2D"></textarea>
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-plus"></i> THÊM GÓI THÀNH VIÊN</button>
        </div>
      </form>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Ảnh thẻ</th>
              <th>Mã</th>
              <th>Tên hạng thành viên</th>
              <th>Giá vé TV</th>
              <th>Giảm bắp nước</th>
              <th>Chi tiêu tối thiểu</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (($membershipCards ?? []) as $mc): ?>
              <?php
                $mcImg = !empty($mc['card_image'])
                  ? (str_starts_with($mc['card_image'], 'http') ? $mc['card_image'] : BASE_URL . $mc['card_image'])
                  : '';
              ?>
              <tr>
                <td>
                  <?php if ($mcImg !== ''): ?>
                    <img src="<?= htmlspecialchars($mcImg) ?>" alt="" class="admin-thumb" style="width:96px; height:42px; object-fit:cover;">
                  <?php else: ?>
                    <span style="color:var(--text-muted); font-size:0.75rem;">Mặc định</span>
                  <?php endif; ?>
                </td>
                <td><span class="badge-tier"><?= htmlspecialchars($mc['tier_code']) ?></span></td>
                <td>
                  <strong><?= htmlspecialchars($mc['name']) ?></strong>
                  <?php if (!empty($mc['subtitle'])): ?>
                    <div style="font-size:0.76rem; color:var(--text-muted);"><?= htmlspecialchars($mc['subtitle']) ?></div>
                  <?php endif; ?>
                </td>
                <td><strong style="color:var(--cinx-yellow);"><?= number_format((float)$mc['ticket_price'], 0, ',', '.') ?>đ</strong></td>
                <td><strong>-<?= (int)$mc['food_discount'] ?>%</strong></td>
                <td><?= number_format((float)$mc['min_spending'], 0, ',', '.') ?>đ</td>
                <td>
                  <span class="status-pill <?= ((int)($mc['status'] ?? 1) === 1) ? 'active' : 'banned' ?>">
                    <?= ((int)($mc['status'] ?? 1) === 1) ? 'Đang áp dụng' : 'Tạm ẩn' ?>
                  </span>
                </td>
                <td class="admin-actions-cell">
                  <a href="<?= BASE_URL ?>/admin/editMembership/<?= (int)$mc['id'] ?>" class="btn-table">
                    <i class="fa-solid fa-pen-to-square"></i> Sửa
                  </a>
                  <form method="POST" action="<?= BASE_URL ?>/admin/toggleMembershipStatus/<?= (int)$mc['id'] ?>" class="inline-admin-form" ><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table">
                    <?= ((int)($mc['status'] ?? 1) === 1) ? 'Ẩn' : 'Hiện' ?>
                  </button></form>
                  <form method="POST" action="<?= BASE_URL ?>/admin/deleteMembership/<?= (int)$mc['id'] ?>" class="inline-admin-form" onsubmit="return confirm('Xóa gói vé thành viên này?');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table danger">
                    <i class="fa-solid fa-trash"></i>
                  </button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- QUẢN LÝ BANNER SLIDER -->
    <div class="admin-panel" id="banners-panel">
      <div class="admin-panel-head admin-head-flex">
        <h2><i class="fa-solid fa-images"></i> QUẢN LÝ BANNER TRANG CHỦ (<?= count($banners ?? []) ?>)</h2>
        <a href="<?= BASE_URL ?>/home/index" class="btn-cinx-outline btn-sm" target="_blank">
          <i class="fa-solid fa-eye"></i> Xem trên Trang chủ
        </a>
      </div>

      <form action="<?= BASE_URL ?>/admin/addBanner" method="POST" enctype="multipart/form-data" class="admin-form-grid" style="margin-bottom: 24px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group span-2">
          <label for="bFile">Chọn ảnh Banner ngang (tỉ lệ khuyên dùng 3:1 - JPG, PNG, WEBP) *</label>
          <input type="file" id="bFile" name="banner_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" required>
        </div>

        <div class="form-group">
          <label for="bLink">Liên kết khi bấm vào</label>
          <input type="text" id="bLink" name="link_url" class="form-control" value="#promotions" placeholder="#promotions hoặc #now-showing">
        </div>

        <div class="form-group">
          <label for="bOrder">Thứ tự hiển thị</label>
          <input type="number" id="bOrder" name="sort_order" class="form-control" value="1" min="1">
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end;">
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-upload"></i> THÊM BANNER</button>
        </div>
      </form>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Thứ tự</th>
              <th>Ảnh Banner</th>
              <th>Liên kết</th>
              <th>Trạng thái</th>
              <th>Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (($banners ?? []) as $bn): ?>
              <?php
                $bnImg = assetUrl($bn['image'] ?? '');
              ?>
              <tr>
                <td>#<?= (int)($bn['sort_order'] ?? 0) ?></td>
                <td><img src="<?= htmlspecialchars($bnImg) ?>" alt="" class="admin-thumb" style="width:140px; height:48px;"></td>
                <td style="font-size:0.8rem; color:var(--text-muted);"><?= htmlspecialchars($bn['link_url'] ?? '') ?></td>
                <td>
                  <span class="status-pill <?= ($bn['status'] ?? 'active') === 'active' ? 'active' : 'banned' ?>">
                    <?= ($bn['status'] ?? 'active') === 'active' ? 'Đang hiện' : 'Đang ẩn' ?>
                  </span>
                </td>
                <td class="admin-actions-cell">
                  <form method="POST" action="<?= BASE_URL ?>/admin/toggleBannerStatus/<?= (int)$bn['id'] ?>" class="inline-admin-form" ><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table">
                    <?= ($bn['status'] ?? 'active') === 'active' ? 'Ẩn' : 'Hiện' ?>
                  </button></form>
                  <form method="POST" action="<?= BASE_URL ?>/admin/deleteBanner/<?= (int)$bn['id'] ?>" class="inline-admin-form" onsubmit="return confirm('Xóa banner này?');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><button type="submit" class="btn-table danger">
                    <i class="fa-solid fa-trash"></i>
                  </button></form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

<?php require_once ROOT_PATH . '/app/views/layouts/admin_footer.php'; ?>
